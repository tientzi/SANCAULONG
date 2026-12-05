<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\DatSanException;
use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\DangKyThanhVien;
use App\Models\DonDatSan;
use App\Models\LichDatCoDinh;
use App\Models\NguoiDung;
use App\Models\San;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Lịch đặt cố định hàng tuần, đóng tiền THEO THÁNG (phương án C, đã chốt 2026-12-02).
 *
 *   Tạo lịch  -> đơn tháng đầu (GIU_CHO, loại khách CO_DINH) -> khách đóng tiền (cọc ≥ 50%) -> lịch HOAT_DONG
 *   7 ngày trước khi hết tháng -> tự tạo đơn tháng sau (GIU_CHO, hạn = hết ngày cuối tháng)
 *       đóng tiền  -> giữ tiếp tháng đó
 *       không đóng -> procedure giải phóng cho đơn HET_HAN, sân trả lại, lịch HET_HAN
 *   Dừng lịch -> hủy đơn tháng đang chờ đóng tiền, các tháng đã đóng giữ nguyên.
 *
 * Mọi buổi đều là chi_tiet_dat_san của đơn tháng nên chống trùng, thanh toán, hủy, hoàn tiền,
 * doanh thu dùng chung luồng đơn thường.
 */
class LichCoDinhService
{
    /** Tạo đơn tháng sau trước khi hết tháng bao nhiêu ngày (đã chốt). */
    public const SO_NGAY_GIA_HAN_TRUOC = 7;

    /** Thành viên của đúng cơ sở được giảm thêm 10% tiền sân mỗi tháng (đề xuất đã chốt). */
    public const TY_LE_GIAM_THANH_VIEN = 0.10;

    public function __construct(
        private DatSanService $datSan,
        private ThanhVienService $thanhVien,
        private HuyDonService $huyDon,
    ) {}

    /**
     * @param  array<int, int|string>  $cacThu  1 = Thứ Hai ... 7 = Chủ Nhật
     * @return array{lich: LichDatCoDinh, don: DonDatSan, boQua: array<int, string>}
     *
     * @throws DatSanException
     */
    public function tao(
        NguoiDung $khach,
        San $san,
        array $cacThu,
        string $gioBatDau,
        string $gioKetThuc,
        string $tuNgay,
        NguoiDung $nhanVien,
        string $kieuGiuCho = DatSanService::GIU_CHO_DEN_GIO_CHOI,
        ?string $maCodeKhuyenMai = null,
    ): array {
        $cacThu = collect($cacThu)->map(fn ($t) => (int) $t)->unique()->sort()->values()->all();
        if ($cacThu === [] || min($cacThu) < 1 || max($cacThu) > 7) {
            throw new DuLieuDatSanKhongHopLeException('Vui lòng chọn ít nhất một thứ trong tuần.');
        }

        $batDau = Carbon::createFromFormat('!Y-m-d', $tuNgay);
        if ($batDau->toDateString() < now()->toDateString() || $batDau->gt(now()->addDays(DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA))) {
            throw new DuLieuDatSanKhongHopLeException('Ngày bắt đầu phải từ hôm nay đến tối đa '.DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA.' ngày tới.');
        }

        $san->loadMissing('coSo');
        if (! $san->coSo || ! $nhanVien->coQuyenTrenCoSo($san->coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền tạo lịch cố định cho cơ sở này.');
        }

        if (! in_array($kieuGiuCho, [DatSanService::GIU_CHO_15_PHUT, DatSanService::GIU_CHO_DEN_GIO_CHOI], true)) {
            throw new DuLieuDatSanKhongHopLeException('Kiểu giữ chỗ không hợp lệ.');
        }

        $lich = new LichDatCoDinh([
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'ma_san' => $san->ma_san,
            'cac_thu' => implode(',', $cacThu),
            'gio_bat_dau' => substr($gioBatDau, 0, 5).':00',
            'gio_ket_thuc' => substr($gioKetThuc, 0, 5).':00',
            'tu_ngay' => $batDau->toDateString(),
            'trang_thai' => 'CHO_THANH_TOAN',
        ]);

        // Tháng đầu: từ ngày bắt đầu đến cuối tháng; nếu không còn buổi nào thì bắt đầu từ tháng sau.
        $ky = $batDau->copy()->startOfMonth();
        $ngays = $this->cacNgayTrongThang($lich, $ky);
        if ($ngays === []) {
            $ky->addMonthNoOverflow();
            $ngays = $this->cacNgayTrongThang($lich, $ky);
        }

        $lich->den_ngay = $ky->copy()->endOfMonth()->toDateString();
        $lich->ma_dang_ky_thanh_vien = $this->goiThanhVien($khach, $san, $ngays)?->ma_dang_ky;
        $lich->save();

        $hanGiuCho = $kieuGiuCho === DatSanService::GIU_CHO_15_PHUT || $ngays === []
            ? now()->addMinutes(DatSanService::SO_PHUT_GIU_CHO)
            : Carbon::parse($ngays[0].' '.$lich->gio_bat_dau)->addMinutes(DatSanService::SO_PHUT_AN_HAN_SAU_GIO_CHOI);

        try {
            $ketQua = $this->taoDonThang($lich, $san, $khach, $ky, $ngays, $hanGiuCho, $nhanVien, $maCodeKhuyenMai);
        } catch (DatSanException $e) {
            $lich->delete(); // chưa có đơn nào => bỏ luôn lịch vừa tạo

            throw $e;
        }

        $lich->update(['phi_co_dinh_da_chot' => $ketQua['don']->tong_thanh_toan]);

        return ['lich' => $lich->fresh(), 'don' => $ketQua['don'], 'boQua' => $ketQua['boQua']];
    }

    /**
     * Khách hàng tự đăng ký lịch cố định (VD: 05:00-07:00 suốt 30 ngày).
     * Quyền lợi: đồng giá ngày thường kể cả ngày lễ (sp_tinh_gia_chi_tiet_dat_san xử lý CO_DINH)
     * và giảm trực tiếp 10% tổng tiền sân cho toàn bộ hóa đơn lịch cố định.
     *
     * @param  array<int, int|string>  $cacThu  1 = Thứ Hai ... 7 = Chủ Nhật
     * @return array{lich: LichDatCoDinh, don: DonDatSan, boQua: array<int, string>}
     *
     * @throws DatSanException
     */
    public function khachTuDangKy(
        NguoiDung $khach,
        San $san,
        array $cacThu,
        string $gioBatDau,
        string $gioKetThuc,
        string $tuNgay,
        int $soNgay = 30,
    ): array {
        if (! $khach->isCustomer()) {
            throw new DuLieuDatSanKhongHopLeException('Chỉ tài khoản khách hàng mới có thể tự đăng ký lịch cố định.');
        }

        $cacThu = collect($cacThu)->map(fn ($t) => (int) $t)->unique()->sort()->values()->all();
        if ($cacThu === [] || min($cacThu) < 1 || max($cacThu) > 7) {
            throw new DuLieuDatSanKhongHopLeException('Vui lòng chọn ít nhất một thứ trong tuần.');
        }

        if ($soNgay < 7 || $soNgay > 31) {
            throw new DuLieuDatSanKhongHopLeException('Thời hạn gói lịch cố định từ 7 đến 31 ngày (mặc định 30 ngày).');
        }

        $batDau = Carbon::createFromFormat('!Y-m-d', $tuNgay);
        if (! $batDau || $batDau->toDateString() < now()->toDateString() || $batDau->gt(now()->addDays(DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA))) {
            throw new DuLieuDatSanKhongHopLeException('Ngày bắt đầu phải từ hôm nay đến tối đa '.DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA.' ngày tới.');
        }

        $ketThuc = $batDau->copy()->addDays($soNgay - 1);
        $gioBdChuan = substr($gioBatDau, 0, 5).':00';
        $gioKtChuan = substr($gioKetThuc, 0, 5).':00';

        $ngays = [];
        for ($d = $batDau->copy()->startOfDay(); $d->lte($ketThuc); $d->addDay()) {
            if (! in_array($d->dayOfWeekIso, $cacThu, true)) {
                continue;
            }
            if ($d->isToday() && Carbon::parse($d->toDateString().' '.$gioBdChuan)->lte(now())) {
                continue;
            }
            $ngays[] = $d->toDateString();
        }

        if ($ngays === []) {
            throw new DuLieuDatSanKhongHopLeException('Không có buổi chơi hợp lệ nào trong khoảng ngày và các thứ bạn đã chọn.');
        }

        $san->loadMissing('coSo');
        $phanTramGiam = $san->coSo?->phanTramGiamCoDinh() ?? (self::TY_LE_GIAM_THANH_VIEN * 100);
        $tyLeGiam = round($phanTramGiam / 100, 4);
        $nhanGiam = rtrim(rtrim(number_format($phanTramGiam, 2, '.', ''), '0'), '.');

        $lich = LichDatCoDinh::create([
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'ma_san' => $san->ma_san,
            'cac_thu' => implode(',', $cacThu),
            'gio_bat_dau' => $gioBdChuan,
            'gio_ket_thuc' => $gioKtChuan,
            'tu_ngay' => $batDau->toDateString(),
            'den_ngay' => $ketThuc->toDateString(),
            'trang_thai' => 'CHO_THANH_TOAN',
            'ghi_chu' => $phanTramGiam > 0
                ? "Gói cố định {$soNgay} ngày (đồng giá ngày thường + giảm {$nhanGiam}%)"
                : "Gói cố định {$soNgay} ngày (đồng giá ngày thường)",
        ]);

        $hanGiuCho = now()->addMinutes(DatSanService::SO_PHUT_GIU_CHO);

        try {
            $ketQua = $this->datSan->taoDonThangLichCoDinh(
                $khach,
                $san,
                $ngays,
                $gioBdChuan,
                $gioKtChuan,
                $lich->ma_lich_co_dinh,
                $batDau->copy()->startOfMonth(),
                $hanGiuCho,
                null,
                $tyLeGiam,
                null,
            );
        } catch (DatSanException $e) {
            $lich->delete();

            throw $e;
        }

        $lich->update(['phi_co_dinh_da_chot' => $ketQua['don']->tong_thanh_toan]);

        return [
            'lich' => $lich->fresh(),
            'don' => $ketQua['don'],
            'boQua' => $ketQua['boQua'],
        ];
    }

    /**
     * Tạo đơn tháng tiếp theo nếu đã tới lúc (≤ 7 ngày trước khi hết tháng đã đóng) và chưa có.
     * Hạn đóng tiền = hết ngày cuối của tháng hiện tại (= 00:00 ngày 1 tháng sau).
     *
     * @return array{don: DonDatSan, boQua: array<int, string>}|null
     */
    public function giaHanThangSau(LichDatCoDinh $lich): ?array
    {
        if ($lich->trang_thai !== 'HOAT_DONG') {
            return null;
        }

        $ky = $lich->den_ngay->copy()->addDay()->startOfMonth();
        if (now()->lt($ky->copy()->subDays(self::SO_NGAY_GIA_HAN_TRUOC)) || $lich->donThangs()->whereDate('ky_lich_co_dinh', $ky)->exists()) {
            return null;
        }

        $lich->loadMissing(['san.coSo', 'khachHang']);
        $ngays = $this->cacNgayTrongThang($lich, $ky);

        try {
            return $this->taoDonThang($lich, $lich->san, $lich->khachHang, $ky, $ngays, $ky->copy(), null, null);
        } catch (DatSanException $e) {
            // Không tạo được tháng sau (sân hết chỗ / ngừng hoạt động / chưa có giá CO_DINH...): dừng lịch, ghi lý do.
            Log::warning("Không gia hạn được lịch cố định #{$lich->ma_lich_co_dinh}: {$e->getMessage()}");
            $lich->update(['trang_thai' => 'HET_HAN', 'ghi_chu' => mb_substr('Không gia hạn được tháng '.$ky->format('m/Y').': '.$e->getMessage(), 0, 1000)]);

            return null;
        }
    }

    /**
     * Cập nhật trạng thái lịch theo đơn tháng mới nhất:
     *   đơn đã đóng tiền (DA_XAC_NHAN / DA_NHAN_SAN / HOAN_THANH) => HOAT_DONG, den_ngay = cuối tháng đó
     *   đơn HET_HAN / DA_HUY (không đóng tiền tháng mới)          => HET_HAN
     *   đơn đang GIU_CHO                                         => giữ nguyên
     */
    public function dongBoTrangThai(LichDatCoDinh $lich): LichDatCoDinh
    {
        if (in_array($lich->trang_thai, ['DA_HUY', 'HET_HAN'], true)) {
            return $lich;
        }

        $donMoiNhat = $lich->donThangs()->orderByDesc('ky_lich_co_dinh')->first();
        if (! $donMoiNhat) {
            return $lich;
        }

        if (in_array($donMoiNhat->trang_thai, ['DA_XAC_NHAN', 'DA_NHAN_SAN', 'HOAN_THANH'], true)) {
            $lich->update([
                'trang_thai' => 'HOAT_DONG',
                'den_ngay' => $donMoiNhat->ky_lich_co_dinh->copy()->endOfMonth()->toDateString(),
                'phi_co_dinh_da_chot' => $donMoiNhat->tong_thanh_toan,
            ]);
        } elseif (in_array($donMoiNhat->trang_thai, ['HET_HAN', 'DA_HUY'], true)) {
            $lich->update(['trang_thai' => 'HET_HAN']);
        }

        return $lich;
    }

    /**
     * Chạy mỗi phút cùng lệnh giải phóng giữ chỗ: đồng bộ trạng thái rồi tạo đơn tháng sau khi tới lúc.
     *
     * @return array{dongBo: int, giaHan: int}
     */
    public function chayDinhKy(): array
    {
        $soGiaHan = 0;
        $lichs = LichDatCoDinh::whereIn('trang_thai', ['CHO_THANH_TOAN', 'HOAT_DONG'])->get();

        foreach ($lichs as $lich) {
            $this->dongBoTrangThai($lich);
            if ($this->giaHanThangSau($lich)) {
                $soGiaHan++;
            }
        }

        return ['dongBo' => $lichs->count(), 'giaHan' => $soGiaHan];
    }

    /**
     * Dừng lịch: hủy các đơn tháng đang chờ đóng tiền (qua procedure hủy), các tháng đã đóng giữ nguyên.
     */
    public function dung(LichDatCoDinh $lich, NguoiDung $nguoi, string $lyDo): LichDatCoDinh
    {
        $lich->loadMissing('san.coSo');
        if (! $lich->san?->coSo || ! $nguoi->coQuyenTrenCoSo($lich->san->coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền dừng lịch của cơ sở này.');
        }

        if (in_array($lich->trang_thai, ['DA_HUY', 'HET_HAN'], true)) {
            throw new DuLieuDatSanKhongHopLeException('Lịch này đã dừng.');
        }

        foreach ($lich->donThangs()->where('trang_thai', 'GIU_CHO')->get() as $don) {
            $this->huyDon->huy($don, $nguoi, 'Dừng lịch cố định: '.$lyDo);
        }

        $lich->update(['trang_thai' => 'DA_HUY', 'ghi_chu' => mb_substr('Dừng lịch: '.$lyDo, 0, 1000)]);

        return $lich;
    }

    /**
     * Các ngày có buổi chơi trong tháng $ky: đúng thứ đã chọn, không trước ngày bắt đầu lịch,
     * không trong quá khứ (hôm nay thì giờ bắt đầu phải chưa qua).
     *
     * @return array<int, string> 'Y-m-d'
     */
    public function cacNgayTrongThang(LichDatCoDinh $lich, Carbon $ky): array
    {
        $cacThu = $lich->danhSachThu();
        $tu = Carbon::parse($lich->tu_ngay)->max($ky->copy()->startOfMonth())->max(now()->startOfDay());
        $den = $ky->copy()->endOfMonth();

        $ngays = [];
        for ($d = $tu->copy()->startOfDay(); $d->lte($den); $d->addDay()) {
            if (! in_array($d->dayOfWeekIso, $cacThu, true)) {
                continue;
            }
            if ($d->isToday() && Carbon::parse($d->toDateString().' '.$lich->gio_bat_dau)->lte(now())) {
                continue;
            }
            $ngays[] = $d->toDateString();
        }

        return $ngays;
    }

    /**
     * @param  array<int, string>  $ngays
     * @return array{don: DonDatSan, boQua: array<int, string>}
     */
    private function taoDonThang(LichDatCoDinh $lich, San $san, NguoiDung $khach, Carbon $ky, array $ngays, Carbon $hanGiuCho, ?NguoiDung $nhanVien, ?string $maCodeKhuyenMai): array
    {
        $san->loadMissing('coSo');
        $laThanhVien = $this->goiThanhVien($khach, $san, $ngays) !== null;
        $tyLeGiamCoSo = $san->coSo?->tyLeGiamCoDinh() ?? self::TY_LE_GIAM_THANH_VIEN;

        return $this->datSan->taoDonThangLichCoDinh(
            $khach,
            $san,
            $ngays,
            $lich->gio_bat_dau,
            $lich->gio_ket_thuc,
            $lich->ma_lich_co_dinh,
            $ky,
            $hanGiuCho,
            $nhanVien,
            $laThanhVien ? $tyLeGiamCoSo : 0.0,
            $maCodeKhuyenMai,
        );
    }

    /** Gói thành viên còn hiệu lực tại cơ sở của sân vào buổi đầu tiên của tháng. */
    private function goiThanhVien(NguoiDung $khach, San $san, array $ngays): ?DangKyThanhVien
    {
        if ($ngays === []) {
            return null;
        }

        return $this->thanhVien->goiHieuLuc($khach, (int) $san->ma_co_so, $ngays[0], $ngays[0]);
    }
}
