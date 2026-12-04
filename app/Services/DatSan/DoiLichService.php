<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\BangGiaKhongPhuException;
use App\Exceptions\DatSan\DoiLichKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\SanBiKhoaException;
use App\Exceptions\DatSan\SanDaBiDatException;
use App\Exceptions\DatSan\SanKhongSanSangException;
use App\Models\ChiTietDatSan;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\KhuyenMai;
use App\Models\LichSuDoiLich;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\San;
use App\Services\NhatKyService;
use App\Services\ThongBaoService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Đổi sân / đổi giờ (Reschedule) cho từng chi tiết đặt sân trong cùng một cơ sở.
 *
 * Quy tắc đã chốt:
 *   - Không giới hạn số lần đổi, bắt buộc CÙNG CƠ SỞ (cùng địa chỉ) và ĐÚNG KHUNG GIỜ hợp lệ
 *     (tròn 00/30 phút, trong giờ mở cửa, không trong quá khứ).
 *   - Khách tự đổi: nếu đơn đã trả tiền (hoặc đã xác nhận) thì phải trước giờ chơi cũ >= 4 tiếng.
 *   - Nhân viên/Chủ sân/Admin cơ sở: đổi được trước giờ chơi cho đơn GIU_CHO (còn hạn) / DA_XAC_NHAN.
 *   - Chống trùng qua ổ khóa lich_san_ngay (khóa cả ngày cũ & ngày mới theo thứ tự tăng dần).
 *   - Tính lại giá bằng stored procedure sp_tinh_gia_chi_tiet_dat_san.
 *   - Nếu đổi sang khung rẻ hơn mà đã trả dư => phần dư trở thành tiền phải hoàn (HoanTienService).
 */
class DoiLichService
{
    public const SO_GIO_KHACH_DOI_TRUOC_TOI_THIEU = 4;

    public function __construct(private KhuyenMaiService $khuyenMaiService) {}

    /**
     * Xem trước chênh lệch giá & khuyến mãi trước khi xác nhận đổi lịch (không ghi DB).
     *
     * @return array<string, mixed>
     */
    public function xemTruoc(
        DonDatSan $don,
        ChiTietDatSan $chiTiet,
        int $maSanMoi,
        string $ngayMoi,
        string $gioBatDauMoi,
        string $gioKetThucMoi,
        NguoiDung $nguoiThucHien,
    ): array {
        $ctx = $this->chuanBiVaKiemTra($don, $chiTiet, $maSanMoi, $ngayMoi, $gioBatDauMoi, $gioKetThucMoi, $nguoiThucHien);

        $this->kiemTraLichKhoa($ctx['sanMoi']->ma_san, $ctx['ngayMoi'], $ctx['gioBatDauMoi'], $ctx['gioKetThucMoi']);
        $this->kiemTraTrungGio($ctx['sanMoi']->ma_san, $ctx['ngayMoi'], $ctx['gioBatDauMoi'], $ctx['gioKetThucMoi'], (int) $chiTiet->ma_chi_tiet);

        $tienChiTietMoi = $this->tinhGiaDuKien($ctx['sanMoi'], $ctx['ngayMoi'], $ctx['gioBatDauMoi'], $ctx['gioKetThucMoi'], $don->loai_khach_ap_dung);
        $tienChiTietCu = round((float) $chiTiet->tien_san, 2);

        $tienSanCu = round((float) $don->tien_san, 2);
        $tienSanMoi = round(max($tienSanCu - $tienChiTietCu + $tienChiTietMoi, 0), 2);

        [$tienGiamMoi, $boKhuyenMai] = $this->tinhLaiGiamGia($don, $tienSanMoi);
        $tienGiamCu = round((float) $don->tien_giam, 2);

        $tongCu = round((float) $don->tong_thanh_toan, 2);
        $tongMoi = round(max($tienSanMoi - $tienGiamMoi, 0) + (float) $don->tien_dich_vu + (float) $don->tien_hang, 2);

        $daTraRong = round(max($don->soTienDaTra() - $don->soTienDaHoan(), 0), 2);
        $conPhaiThuMoi = round(max($tongMoi - $daTraRong, 0), 2);
        $tienTraDuMoi = round(max($daTraRong - $tongMoi, 0), 2);

        return [
            'sanCu' => $ctx['sanCu'],
            'sanMoi' => $ctx['sanMoi'],
            'ngayCu' => $ctx['ngayCu'],
            'ngayMoi' => $ctx['ngayMoi'],
            'gioBatDauCu' => substr($chiTiet->gio_bat_dau, 0, 5),
            'gioKetThucCu' => substr($chiTiet->gio_ket_thuc, 0, 5),
            'gioBatDauMoi' => substr($ctx['gioBatDauMoi'], 0, 5),
            'gioKetThucMoi' => substr($ctx['gioKetThucMoi'], 0, 5),
            'tienChiTietCu' => $tienChiTietCu,
            'tienChiTietMoi' => $tienChiTietMoi,
            'chenhLechChiTiet' => round($tienChiTietMoi - $tienChiTietCu, 2),
            'tienSanCu' => $tienSanCu,
            'tienSanMoi' => $tienSanMoi,
            'tienGiamCu' => $tienGiamCu,
            'tienGiamMoi' => $tienGiamMoi,
            'boKhuyenMai' => $boKhuyenMai,
            'tenKhuyenMai' => $don->khuyenMai?->ma_code,
            'tongCu' => $tongCu,
            'tongMoi' => $tongMoi,
            'chenhLechTong' => round($tongMoi - $tongCu, 2),
            'daTraRong' => $daTraRong,
            'conPhaiThuMoi' => $conPhaiThuMoi,
            'tienTraDuMoi' => $tienTraDuMoi,
        ];
    }

    /**
     * Thực hiện đổi sân / đổi giờ an toàn với ổ khóa lich_san_ngay và tính giá bằng stored procedure.
     *
     * @return array{don: DonDatSan, lichSu: LichSuDoiLich, boKhuyenMai: bool}
     */
    public function doiLich(
        DonDatSan $don,
        ChiTietDatSan $chiTiet,
        int $maSanMoi,
        string $ngayMoi,
        string $gioBatDauMoi,
        string $gioKetThucMoi,
        NguoiDung $nguoiThucHien,
        ?string $lyDo = null,
    ): array {
        $ctx = $this->chuanBiVaKiemTra($don, $chiTiet, $maSanMoi, $ngayMoi, $gioBatDauMoi, $gioKetThucMoi, $nguoiThucHien);
        $lyDo = $lyDo !== null ? trim($lyDo) : null;
        if ($lyDo === '') {
            $lyDo = null;
        }

        // Tạo sẵn ổ khóa ngoài transaction để tránh deadlock (giống DatSanService).
        $oKhoa = collect([
            ['ma_san' => (int) $ctx['sanCu']->ma_san, 'ngay' => $ctx['ngayCu']],
            ['ma_san' => (int) $ctx['sanMoi']->ma_san, 'ngay' => $ctx['ngayMoi']],
        ])
            ->unique(fn (array $k) => $k['ma_san'].'|'.$k['ngay'])
            ->sortBy([['ma_san', 'asc'], ['ngay', 'asc']])
            ->values();

        DB::table('lich_san_ngay')->insertOrIgnore($oKhoa->all());

        $maKmBiGo = null;

        $ketQua = DB::transaction(function () use ($don, $chiTiet, $ctx, $oKhoa, $nguoiThucHien, $lyDo, &$maKmBiGo) {
            foreach ($oKhoa as $k) {
                DB::table('lich_san_ngay')
                    ->where('ma_san', $k['ma_san'])
                    ->where('ngay', $k['ngay'])
                    ->lockForUpdate()
                    ->first();
            }

            /** @var DonDatSan $donKhoa */
            $donKhoa = DonDatSan::with('khuyenMai')->whereKey($don->getKey())->lockForUpdate()->firstOrFail();
            /** @var ChiTietDatSan $ctKhoa */
            $ctKhoa = ChiTietDatSan::whereKey($chiTiet->getKey())->lockForUpdate()->firstOrFail();

            $this->kiemTraTrangThaiVaQuyen($donKhoa, $ctKhoa, $ctx['coSo'], $nguoiThucHien);
            $this->kiemTraLichKhoa($ctx['sanMoi']->ma_san, $ctx['ngayMoi'], $ctx['gioBatDauMoi'], $ctx['gioKetThucMoi']);
            $this->kiemTraTrungGio($ctx['sanMoi']->ma_san, $ctx['ngayMoi'], $ctx['gioBatDauMoi'], $ctx['gioKetThucMoi'], (int) $ctKhoa->ma_chi_tiet);

            $sanCuId = (int) $ctKhoa->ma_san;
            $ngayCu = $ctKhoa->ngay_choi->toDateString();
            $gioBdCu = $ctKhoa->gio_bat_dau;
            $gioKtCu = $ctKhoa->gio_ket_thuc;
            $tienCu = round((float) $ctKhoa->tien_san, 2);
            $tongCu = round((float) $donKhoa->tong_thanh_toan, 2);

            $ctKhoa->update([
                'ma_san' => $ctx['sanMoi']->ma_san,
                'ngay_choi' => $ctx['ngayMoi'],
                'gio_bat_dau' => $ctx['gioBatDauMoi'],
                'gio_ket_thuc' => $ctx['gioKetThucMoi'],
            ]);

            try {
                DB::statement('CALL sp_tinh_gia_chi_tiet_dat_san(?)', [$ctKhoa->ma_chi_tiet]);
            } catch (QueryException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) === 1644) {
                    throw new BangGiaKhongPhuException(sprintf(
                        'Chưa có bảng giá cho khoảng %s–%s ngày %s, vui lòng liên hệ sân.',
                        substr($ctx['gioBatDauMoi'], 0, 5),
                        substr($ctx['gioKetThucMoi'], 0, 5),
                        Carbon::parse($ctx['ngayMoi'])->format('d/m/Y'),
                    ), 0, $e);
                }

                throw $e;
            }

            $ctKhoa->refresh();
            $tienMoi = round((float) $ctKhoa->tien_san, 2);

            $tienSanMoi = round((float) ChiTietDatSan::where('ma_don_dat', $donKhoa->ma_don_dat)
                ->whereNotIn('trang_thai', ['DA_HUY', 'HET_HAN'])
                ->sum('tien_san'), 2);

            [$tienGiamMoi, $boKhuyenMai] = $this->tinhLaiGiamGia($donKhoa, $tienSanMoi);
            $maKmMoi = $donKhoa->ma_khuyen_mai;
            if ($boKhuyenMai && $donKhoa->ma_khuyen_mai !== null) {
                $maKmBiGo = (int) $donKhoa->ma_khuyen_mai;
                $maKmMoi = null;
            }

            $tongMoi = round(max($tienSanMoi - $tienGiamMoi, 0) + (float) $donKhoa->tien_dich_vu + (float) $donKhoa->tien_hang, 2);

            $donKhoa->update([
                'tien_san' => $tienSanMoi,
                'tien_giam' => $tienGiamMoi,
                'ma_khuyen_mai' => $maKmMoi,
                'tong_thanh_toan' => $tongMoi,
            ]);

            $lichSu = LichSuDoiLich::create([
                'ma_don_dat' => $donKhoa->ma_don_dat,
                'ma_chi_tiet' => $ctKhoa->ma_chi_tiet,
                'ma_san_cu' => $sanCuId,
                'ngay_cu' => $ngayCu,
                'gio_bat_dau_cu' => $gioBdCu,
                'gio_ket_thuc_cu' => $gioKtCu,
                'tien_san_cu' => $tienCu,
                'ma_san_moi' => $ctx['sanMoi']->ma_san,
                'ngay_moi' => $ctx['ngayMoi'],
                'gio_bat_dau_moi' => $ctx['gioBatDauMoi'],
                'gio_ket_thuc_moi' => $ctx['gioKetThucMoi'],
                'tien_san_moi' => $tienMoi,
                'chenh_lech' => round($tongMoi - $tongCu, 2),
                'ly_do' => $lyDo ? mb_substr($lyDo, 0, 500) : null,
                'ma_nguoi_thuc_hien' => $nguoiThucHien->ma_nguoi_dung,
            ]);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::DON_DOI_LICH,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $donKhoa->ma_don_dat,
                moTa: sprintf(
                    'Đổi lịch đơn %s: %s (%s %s–%s) → %s (%s %s–%s). Chênh lệch: %s đ.',
                    $donKhoa->ma_don_code,
                    $ctx['sanCu']->ten_san,
                    Carbon::parse($ngayCu)->format('d/m/Y'),
                    substr($gioBdCu, 0, 5),
                    substr($gioKtCu, 0, 5),
                    $ctx['sanMoi']->ten_san,
                    Carbon::parse($ctx['ngayMoi'])->format('d/m/Y'),
                    substr($ctx['gioBatDauMoi'], 0, 5),
                    substr($ctx['gioKetThucMoi'], 0, 5),
                    number_format($tongMoi - $tongCu, 0, ',', '.'),
                ),
                nguoiThucHien: $nguoiThucHien,
                maCoSo: (int) $ctx['coSo']->ma_co_so,
                duLieuCu: ['ma_san' => $sanCuId, 'ngay' => $ngayCu, 'gio' => substr($gioBdCu, 0, 5).'-'.substr($gioKtCu, 0, 5), 'tong_thanh_toan' => $tongCu],
                duLieuMoi: ['ma_san' => $ctx['sanMoi']->ma_san, 'ngay' => $ctx['ngayMoi'], 'gio' => substr($ctx['gioBatDauMoi'], 0, 5).'-'.substr($ctx['gioKetThucMoi'], 0, 5), 'tong_thanh_toan' => $tongMoi, 'bo_khuyen_mai' => $boKhuyenMai],
            );

            return ['don' => $donKhoa, 'lichSu' => $lichSu, 'boKhuyenMai' => $boKhuyenMai];
        }, 3);

        if ($maKmBiGo !== null) {
            $this->khuyenMaiService->dongBoLuotDung($maKmBiGo);
        }

        $donMoi = $ketQua['don']->fresh(['khachHang', 'chiTietDatSans.san']);
        app(ThongBaoService::class)->gui(
            nguoiNhan: $donMoi?->khachHang,
            tieuDe: 'Đổi lịch đơn '.$don->ma_don_code,
            noiDung: sprintf(
                'Buổi chơi đã được chuyển sang %s ngày %s (%s–%s). Tổng đơn hiện tại: %s đ.',
                $ctx['sanMoi']->ten_san,
                Carbon::parse($ctx['ngayMoi'])->format('d/m/Y'),
                substr($ctx['gioBatDauMoi'], 0, 5),
                substr($ctx['gioKetThucMoi'], 0, 5),
                number_format((float) $donMoi->tong_thanh_toan, 0, ',', '.'),
            ),
            loai: 'DON_DOI_LICH',
            lienKet: route('don-cua-toi.show', $don, false),
        );

        return [
            'don' => $donMoi,
            'lichSu' => $ketQua['lichSu'],
            'boKhuyenMai' => $ketQua['boKhuyenMai'],
        ];
    }

    /** Kiểm tra xem một chi tiết có đang đủ điều kiện đổi lịch cho người dùng hiện tại không (dùng ở UI). */
    public function coTheDoi(DonDatSan $don, ChiTietDatSan $chiTiet, NguoiDung $nguoi): bool
    {
        try {
            $coSo = $chiTiet->san?->coSo ?? $don->coSo();
            if (! $coSo) {
                return false;
            }
            $this->kiemTraTrangThaiVaQuyen($don, $chiTiet, $coSo, $nguoi);

            return true;
        } catch (DoiLichKhongHopLeException|KhongCoQuyenDatSanException) {
            return false;
        }
    }

    /** @return array{coSo: CoSoSan, sanCu: San, sanMoi: San, ngayCu: string, ngayMoi: string, gioBatDauMoi: string, gioKetThucMoi: string} */
    private function chuanBiVaKiemTra(
        DonDatSan $don,
        ChiTietDatSan $chiTiet,
        int $maSanMoi,
        string $ngayMoi,
        string $gioBatDauMoi,
        string $gioKetThucMoi,
        NguoiDung $nguoiThucHien,
    ): array {
        if ((int) $chiTiet->ma_don_dat !== (int) $don->ma_don_dat) {
            throw new DoiLichKhongHopLeException('Buổi chơi không thuộc đơn này.');
        }

        $sanCu = San::with('coSo')->findOrFail($chiTiet->ma_san);
        $coSo = $sanCu->coSo;
        if (! $coSo || ! $coSo->dang_hoat_dong) {
            throw new SanKhongSanSangException('Cơ sở hiện không hoạt động.');
        }

        $this->kiemTraTrangThaiVaQuyen($don, $chiTiet, $coSo, $nguoiThucHien);

        $sanMoi = San::with('coSo')->find($maSanMoi);
        if (! $sanMoi) {
            throw new DoiLichKhongHopLeException('Sân mới không tồn tại.');
        }

        if ((int) $sanMoi->ma_co_so !== (int) $coSo->ma_co_so) {
            throw new DoiLichKhongHopLeException('Chỉ được đổi sang sân trong cùng một cơ sở (cùng địa chỉ).');
        }

        if ($sanMoi->trang_thai !== San::TRANG_THAI_HOAT_DONG) {
            throw new SanKhongSanSangException("{$sanMoi->ten_san} hiện không nhận đặt.");
        }

        $ngayCarbon = Carbon::createFromFormat('!Y-m-d', $ngayMoi);
        if ($ngayCarbon === false || $ngayCarbon->toDateString() !== $ngayMoi) {
            throw new DoiLichKhongHopLeException('Ngày chơi mới không hợp lệ.');
        }

        $homNay = now()->toDateString();
        if ($ngayMoi < $homNay) {
            throw new DoiLichKhongHopLeException('Không thể đổi sang ngày đã qua.');
        }

        if (! $nguoiThucHien->isQuanTri() && $ngayMoi > now()->addDays(DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString()) {
            throw new DoiLichKhongHopLeException('Chỉ được đổi sang ngày trong vòng '.DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA.' ngày tới.');
        }

        $batDauPhut = $this->gioSangPhut($gioBatDauMoi);
        $ketThucPhut = $this->gioSangPhut($gioKetThucMoi);
        if ($ketThucPhut <= $batDauPhut) {
            throw new DoiLichKhongHopLeException('Giờ kết thúc phải sau giờ bắt đầu.');
        }

        $moCua = $this->gioSangPhut($coSo->gio_mo_cua);
        $dongCua = $this->gioSangPhut($coSo->gio_dong_cua);
        if ($batDauPhut < $moCua || $ketThucPhut > $dongCua) {
            throw new SanKhongSanSangException(sprintf(
                'Cơ sở chỉ mở cửa từ %s đến %s.',
                $this->phutSangGio($moCua, false),
                $this->phutSangGio($dongCua, false),
            ));
        }

        $gioBdChuan = $this->phutSangGio($batDauPhut);
        $gioKtChuan = $this->phutSangGio($ketThucPhut);

        if (Carbon::parse($ngayMoi.' '.$gioBdChuan)->lte(now())) {
            throw new DoiLichKhongHopLeException('Khung giờ mới đã qua, vui lòng chọn giờ khác.');
        }

        $ngayCu = $chiTiet->ngay_choi->toDateString();
        if (
            (int) $sanMoi->ma_san === (int) $sanCu->ma_san
            && $ngayMoi === $ngayCu
            && $gioBdChuan === $chiTiet->gio_bat_dau
            && $gioKtChuan === $chiTiet->gio_ket_thuc
        ) {
            throw new DoiLichKhongHopLeException('Khung giờ và sân mới giống hệt lịch hiện tại.');
        }

        return [
            'coSo' => $coSo,
            'sanCu' => $sanCu,
            'sanMoi' => $sanMoi,
            'ngayCu' => $ngayCu,
            'ngayMoi' => $ngayMoi,
            'gioBatDauMoi' => $gioBdChuan,
            'gioKetThucMoi' => $gioKtChuan,
        ];
    }

    private function kiemTraTrangThaiVaQuyen(DonDatSan $don, ChiTietDatSan $chiTiet, CoSoSan $coSo, NguoiDung $nguoi): void
    {
        if (! in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true)) {
            throw new DoiLichKhongHopLeException('Chỉ đổi lịch được khi đơn đang giữ chỗ hoặc đã xác nhận.');
        }

        if ($don->daQuaHanGiuCho()) {
            throw new DoiLichKhongHopLeException('Đơn đã quá thời gian giữ chỗ, không thể đổi lịch.');
        }

        if (! in_array($chiTiet->trang_thai, ['GIU_CHO', 'DA_DAT'], true)) {
            throw new DoiLichKhongHopLeException('Buổi chơi này không ở trạng thái cho phép đổi lịch.');
        }

        $thoiDiemCu = Carbon::parse($chiTiet->ngay_choi->toDateString().' '.$chiTiet->gio_bat_dau);
        if ($thoiDiemCu->lte(now())) {
            throw new DoiLichKhongHopLeException('Buổi chơi đã tới hoặc đã qua giờ bắt đầu, không thể đổi.');
        }

        if ($nguoi->isQuanTri()) {
            if (! $nguoi->coQuyenTrenCoSo($coSo)) {
                throw new KhongCoQuyenDatSanException('Bạn không có quyền đổi lịch cho đơn của cơ sở này.');
            }

            return;
        }

        if ((int) $don->ma_khach_hang !== (int) $nguoi->ma_nguoi_dung) {
            throw new KhongCoQuyenDatSanException('Bạn chỉ được đổi lịch cho đơn của chính mình.');
        }

        // Khách đã trả tiền (hoặc đơn đã xác nhận): phải đổi trước giờ chơi cũ ít nhất 4 tiếng
        if ($don->trang_thai === 'DA_XAC_NHAN' || $don->soTienDaTra() > 0) {
            if (now()->gt($thoiDiemCu->copy()->subHours(self::SO_GIO_KHACH_DOI_TRUOC_TOI_THIEU))) {
                throw new DoiLichKhongHopLeException(
                    'Đơn đã thanh toán chỉ được tự đổi trước giờ chơi ít nhất '.self::SO_GIO_KHACH_DOI_TRUOC_TOI_THIEU.' tiếng. Vui lòng liên hệ sân.'
                );
            }
        }
    }

    private function kiemTraLichKhoa(int $maSan, string $ngay, string $gioBd, string $gioKt): void
    {
        $biKhoa = DB::table('lich_khoa_san')
            ->where('ma_san', $maSan)
            ->whereDate('ngay', $ngay)
            ->where(function ($q) use ($gioBd, $gioKt) {
                $q->whereNull('gio_bat_dau')
                    ->orWhere(function ($q2) use ($gioBd, $gioKt) {
                        $q2->where('gio_bat_dau', '<', $gioKt)
                            ->where('gio_ket_thuc', '>', $gioBd);
                    });
            })
            ->exists();

        if ($biKhoa) {
            throw new SanBiKhoaException(sprintf(
                'Sân đang bị khóa bảo trì trong khoảng %s–%s ngày %s.',
                substr($gioBd, 0, 5),
                substr($gioKt, 0, 5),
                Carbon::parse($ngay)->format('d/m/Y'),
            ));
        }
    }

    private function kiemTraTrungGio(int $maSan, string $ngay, string $gioBd, string $gioKt, int $boQuaMaChiTiet): void
    {
        $trung = DB::table('chi_tiet_dat_san as ct')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'ct.ma_don_dat')
            ->where('ct.ma_san', $maSan)
            ->where('ct.ma_chi_tiet', '<>', $boQuaMaChiTiet)
            ->whereDate('ct.ngay_choi', $ngay)
            ->whereIn('ct.trang_thai', DatSanService::TRANG_THAI_CHIEM_SAN)
            ->where('ct.gio_bat_dau', '<', $gioKt)
            ->where('ct.gio_ket_thuc', '>', $gioBd)
            ->where(function ($q) {
                $q->where('ct.trang_thai', '<>', 'GIU_CHO')
                    ->orWhere('d.thoi_gian_het_han_giu_cho', '>', now());
            })
            ->exists();

        if ($trung) {
            throw new SanDaBiDatException(sprintf(
                'Khung giờ %s–%s ngày %s đã có người đặt. Vui lòng chọn giờ khác.',
                substr($gioBd, 0, 5),
                substr($gioKt, 0, 5),
                Carbon::parse($ngay)->format('d/m/Y'),
            ));
        }
    }

    /**
     * Tính giá dự kiến cho bước xem trước (khớp 100% logic sp_tinh_gia_chi_tiet_dat_san, chỉ đọc).
     */
    private function tinhGiaDuKien(San $san, string $ngay, string $gioBd, string $gioKt, string $loaiKhach): float
    {
        $apDungGiaLe = (int) (DB::table('ngay_dac_biet')
            ->whereDate('ngay', $ngay)
            ->where('dang_hoat_dong', true)
            ->where(fn ($q) => $q->whereNull('ma_co_so')->orWhere('ma_co_so', $san->ma_co_so))
            ->orderByRaw('(ma_co_so IS NULL) ASC')
            ->value('ap_dung_gia_ngay_le') ?? 0);

        $ngayCarbon = Carbon::parse($ngay);
        if ($apDungGiaLe === 1) {
            $loaiNgay = 'NGAY_LE';
        } elseif ($ngayCarbon->isWeekend()) {
            $loaiNgay = 'CUOI_TUAN';
        } else {
            $loaiNgay = 'NGAY_THUONG';
        }

        $quyTacs = DB::table('bang_gia_san')
            ->where('ma_san', $san->ma_san)
            ->where('loai_ngay', $loaiNgay)
            ->where('loai_khach', $loaiKhach)
            ->where('dang_hoat_dong', true)
            ->where(fn ($q) => $q->whereNull('tu_ngay')->orWhereDate('tu_ngay', '<=', $ngay))
            ->where(fn ($q) => $q->whereNull('den_ngay')->orWhereDate('den_ngay', '>=', $ngay))
            ->where('gio_bat_dau', '<', $gioKt)
            ->where('gio_ket_thuc', '>', $gioBd)
            ->orderBy('gio_bat_dau')
            ->get();

        $bdPhut = $this->gioSangPhut($gioBd);
        $ktPhut = $this->gioSangPhut($gioKt);
        $tongPhut = $ktPhut - $bdPhut;
        $phutDaPhu = 0;
        $tongTien = 0.0;

        foreach ($quyTacs as $qt) {
            $segStart = max($bdPhut, $this->gioSangPhut($qt->gio_bat_dau));
            $segEnd = min($ktPhut, $this->gioSangPhut($qt->gio_ket_thuc));
            $segPhut = $segEnd - $segStart;

            if ($segPhut > 0) {
                $phutDaPhu += $segPhut;
                $tongTien += round(($segPhut / 60.0) * (float) $qt->gia_moi_gio, 2);
            }
        }

        if ($phutDaPhu !== $tongPhut) {
            throw new BangGiaKhongPhuException(sprintf(
                'Chưa có bảng giá cho khoảng %s–%s ngày %s, vui lòng liên hệ sân.',
                substr($gioBd, 0, 5),
                substr($gioKt, 0, 5),
                $ngayCarbon->format('d/m/Y'),
            ));
        }

        return round($tongTien, 2);
    }

    /**
     * Tính lại tiền giảm giá cho đơn sau khi tiền sân thay đổi.
     *
     * @return array{0: float, 1: bool} [tienGiamMoi, coBoKhuyenMai]
     */
    private function tinhLaiGiamGia(DonDatSan $don, float $tienSanMoi): array
    {
        if ($don->ma_khuyen_mai === null) {
            // Giữ nguyên tỷ lệ giảm thành viên lịch cố định nếu đơn là CO_DINH và trước đó có giảm không qua mã
            if ($don->ma_lich_co_dinh && (float) $don->tien_giam > 0 && (float) $don->tien_san > 0) {
                $tyLe = (float) $don->tien_giam / (float) $don->tien_san;

                return [min(round($tienSanMoi * $tyLe), $tienSanMoi), false];
            }

            return [0.0, false];
        }

        $km = $don->khuyenMai ?? KhuyenMai::find($don->ma_khuyen_mai);
        if (! $km || $tienSanMoi < (float) $km->don_hang_toi_thieu) {
            return [0.0, true];
        }

        if ($km->loai_giam === KhuyenMai::LOAI_PHAN_TRAM) {
            $giam = round($tienSanMoi * (float) $km->gia_tri_giam / 100);
            if ($km->giam_toi_da !== null) {
                $giam = min($giam, (float) $km->giam_toi_da);
            }
        } else {
            $giam = (float) $km->gia_tri_giam;
        }

        return [round(min($giam, $tienSanMoi), 2), false];
    }

    private function gioSangPhut(string $gio): int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($gio), $m)) {
            throw new DoiLichKhongHopLeException("Giờ '{$gio}' không đúng định dạng HH:MM.");
        }

        [$h, $p, $g] = [(int) $m[1], (int) $m[2], (int) ($m[3] ?? 0)];
        if ($h > 24 || $p > 59 || $g !== 0 || $p % 30 !== 0 || ($h === 24 && $p !== 0)) {
            throw new DoiLichKhongHopLeException("Giờ '{$gio}' phải tròn 00 hoặc 30 phút.");
        }

        return $h * 60 + $p;
    }

    private function phutSangGio(int $phut, bool $coGiay = true): string
    {
        $chuoi = sprintf('%02d:%02d', intdiv($phut, 60), $phut % 60);

        return $coGiay ? $chuoi.':00' : $chuoi;
    }
}
