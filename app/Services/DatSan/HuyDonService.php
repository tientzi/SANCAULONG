<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\HuyDonKhongHopLeException;
use App\Models\ChiTietDatSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Services\ChamSoc\TichDiemService;
use App\Services\Kho\PosService;
use App\Services\NhatKyService;
use App\Services\ThongBaoService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Hủy đơn đặt sân bằng stored procedure sp_huy_don_dat_san.
 *
 * QUAN TRỌNG (bẫy #1): procedure tự START TRANSACTION / COMMIT nên KHÔNG được gọi bên trong
 * DB::transaction (sẽ commit ngầm transaction ngoài). Ở đây gọi đứng riêng.
 *
 * Chính sách tiền cọc (đã chốt):
 *   - Khách TỰ HỦY sau khi đã cọc, hoặc KHÁCH KHÔNG ĐẾN: sân giữ lại tiền cọc
 *     (tối đa = tiền cọc tối thiểu của đơn, lưu ở don_dat_san.tien_giu_lai, tính doanh thu);
 *     phần khách trả vượt tiền cọc vẫn được hoàn.
 *   - Sân hủy (lý do phía sân): hoàn toàn bộ tiền khách đã trả. Nhân viên có thể chọn
 *     "khách chủ động hủy" khi khách gọi báo hủy để áp chính sách giữ cọc.
 * - Không đụng tới thanh_toan: các khoản đã thu được lưu nguyên.
 * - Sau khi hủy, trả lại lượt khuyến mãi (procedure không làm việc này).
 */
class HuyDonService
{
    /** Khách tự hủy được đến trước giờ chơi bao nhiêu phút (đã chốt). */
    public const SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI = 15;

    public function __construct(private KhuyenMaiService $khuyenMaiService) {}

    /**
     * Số tiền khách sẽ MẤT nếu hủy theo chính sách giữ cọc: phần đã trả (ròng), tối đa bằng tiền cọc tối thiểu.
     */
    public static function tienCocSeMat(DonDatSan $don): float
    {
        $daTraRong = max($don->soTienDaTra() - $don->soTienDaHoan(), 0);

        return round(min($daTraRong, XacNhanThanhToanService::tienCocToiThieu($don)), 2);
    }

    /**
     * @param  bool  $giuCoc  nhân viên chọn áp chính sách giữ cọc (khách chủ động hủy). Khách tự hủy luôn bị giữ cọc.
     *
     * @throws HuyDonKhongHopLeException
     */
    public function huy(DonDatSan $don, NguoiDung $nguoiHuy, string $lyDo, bool $giuCoc = false): DonDatSan
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '') {
            throw new HuyDonKhongHopLeException('Vui lòng nhập lý do hủy.');
        }

        $this->kiemTraQuyenHuy($don, $nguoiHuy);
        $giuCoc = $giuCoc || ! $nguoiHuy->isQuanTri();
        $trangThaiCu = $don->trang_thai;
        $maCoSo = $don->coSo()?->ma_co_so;
        $tienGiuLai = $giuCoc ? self::tienCocSeMat($don) : 0.0;

        try {
            DB::statement('CALL sp_huy_don_dat_san(?, ?)', [$don->ma_don_dat, mb_substr($lyDo, 0, 1000)]);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1644) {
                throw new HuyDonKhongHopLeException("Đơn {$don->ma_don_code} không thể hủy ở trạng thái hiện tại.", 0, $e);
            }

            throw $e;
        }

        if ($tienGiuLai > 0) {
            DonDatSan::whereKey($don->ma_don_dat)->update([
                'tien_giu_lai' => $tienGiuLai,
                'thoi_gian_giu_lai' => now(),
            ]);
        }

        if ($don->ma_khuyen_mai !== null) {
            $this->khuyenMaiService->dongBoLuotDung((int) $don->ma_khuyen_mai);
        }

        // Hàng POS đã gộp vào đơn (chưa chốt) được nhập trả kho.
        app(PosService::class)->traKhoHangGopCuaDonDaKetThuc([(int) $don->ma_don_dat], $nguoiHuy);

        // Hủy đơn tháng của lịch cố định => cập nhật trạng thái lịch.
        if ($don->ma_lich_co_dinh && $don->lichCoDinh) {
            app(LichCoDinhService::class)->dongBoTrangThai($don->lichCoDinh);
        }

        $ghiChuCoc = $tienGiuLai > 0 ? sprintf(' Sân giữ lại tiền cọc %s đ.', number_format($tienGiuLai, 0, ',', '.')) : '';
        app(NhatKyService::class)->ghi(
            hanhDong: NhatKyKiemToan::DON_HUY,
            doiTuongLoai: 'don_dat_san',
            doiTuongId: (int) $don->ma_don_dat,
            moTa: sprintf('Hủy đơn %s. Lý do: %s.%s', $don->ma_don_code, $lyDo, $ghiChuCoc),
            nguoiThucHien: $nguoiHuy,
            maCoSo: $maCoSo,
            duLieuCu: ['trang_thai' => $trangThaiCu],
            duLieuMoi: ['trang_thai' => 'DA_HUY', 'ly_do_huy' => $lyDo, 'tien_giu_lai' => $tienGiuLai],
        );

        $donMoi = $don->fresh('khachHang');
        if ($nguoiHuy->isQuanTri()) {
            app(ThongBaoService::class)->gui(
                nguoiNhan: $donMoi?->khachHang,
                tieuDe: 'Đơn '.$don->ma_don_code.' đã bị hủy',
                noiDung: 'Đơn đặt sân của bạn đã được hủy bởi nhân viên sân. Lý do: '.$lyDo.'.'.$ghiChuCoc,
                loai: 'DON_HUY',
                lienKet: route('don-cua-toi.show', $don, false),
            );
        }

        return $donMoi;
    }

    /**
     * Nhân viên đánh dấu KHÁCH KHÔNG ĐẾN, khi mọi buổi còn lại của đơn đã tới giờ bắt đầu mà khách chưa nhận sân.
     *   - Đơn chưa chơi buổi nào: hủy đơn và sân giữ lại tiền cọc (phần trả vượt cọc vẫn hoàn).
     *   - Đơn nhiều buổi đã chơi các buổi trước: chốt đơn hoàn thành (buổi bỏ không hoàn tiền); phải thu đủ trước.
     *
     * @throws HuyDonKhongHopLeException
     */
    public function khachKhongDen(DonDatSan $don, NguoiDung $nhanVien): DonDatSan
    {
        if (! $nhanVien->isQuanTri()) {
            throw new HuyDonKhongHopLeException('Chỉ nhân viên sân mới được đánh dấu khách không đến.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new HuyDonKhongHopLeException('Bạn không có quyền thao tác đơn của cơ sở này.');
        }

        $don->refresh();
        if ($don->trang_thai !== 'DA_XAC_NHAN') {
            throw new HuyDonKhongHopLeException('Chỉ đánh dấu khách không đến cho đơn đã xác nhận (đã cọc) và chưa nhận sân.');
        }

        $chiTiets = ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->get();
        $buoiChuaChoi = $chiTiets->where('trang_thai', 'DA_DAT');
        if ($buoiChuaChoi->isEmpty()) {
            throw new HuyDonKhongHopLeException('Đơn không còn buổi chơi nào chờ nhận sân.');
        }

        $conBuoiChuaToiGio = $buoiChuaChoi->contains(
            fn (ChiTietDatSan $ct) => Carbon::parse($ct->ngay_choi->toDateString().' '.$ct->gio_bat_dau)->gt(now())
        );
        if ($conBuoiChuaToiGio) {
            throw new HuyDonKhongHopLeException('Chỉ đánh dấu khách không đến sau khi đã tới giờ bắt đầu của buổi chơi cuối cùng còn lại.');
        }

        if ($chiTiets->where('trang_thai', 'HOAN_THANH')->isEmpty()) {
            return $this->huy($don, $nhanVien, 'Khách không đến', giuCoc: true);
        }

        // Đã chơi các buổi trước: chốt đơn, buổi bỏ không hoàn tiền.
        $conLai = $don->soTienConLai();
        if ($conLai > 0) {
            throw new HuyDonKhongHopLeException('Khách còn nợ '.number_format($conLai, 0, ',', '.').' đ cho các buổi đã đặt, hãy thu đủ trước khi chốt đơn.');
        }

        DB::transaction(function () use ($don, $nhanVien, $coSo) {
            ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->where('trang_thai', 'DA_DAT')->update(['trang_thai' => 'HOAN_THANH']);
            $don->update(['trang_thai' => 'HOAN_THANH']);
            DB::table('don_ban_hang')->where('ma_don_dat', $don->ma_don_dat)->where('trang_thai', 'CHO_CHOT_SAN')->update(['trang_thai' => 'DA_THANH_TOAN']);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::DON_HOAN_THANH,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $don->ma_don_dat,
                moTa: sprintf('Khách không đến buổi cuối của đơn %s: chốt đơn hoàn thành (buổi bỏ không hoàn tiền).', $don->ma_don_code),
                nguoiThucHien: $nhanVien,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuCu: ['trang_thai' => 'DA_XAC_NHAN'],
                duLieuMoi: ['trang_thai' => 'HOAN_THANH'],
            );
        });

        $donMoi = $don->fresh();
        app(TichDiemService::class)->tichDiemTuDonSan($donMoi);

        return $donMoi;
    }

    private function kiemTraQuyenHuy(DonDatSan $don, NguoiDung $nguoiHuy): void
    {
        if ($don->trang_thai === 'DA_NHAN_SAN') {
            throw new HuyDonKhongHopLeException('Khách đang chơi (đã nhận sân), không thể hủy đơn. Hãy kết thúc buổi chơi và thu tiền.');
        }

        if ($nguoiHuy->isQuanTri()) {
            $coSo = $don->coSo();
            if (! $coSo || ! $nguoiHuy->coQuyenTrenCoSo($coSo)) {
                throw new HuyDonKhongHopLeException('Bạn không có quyền hủy đơn của cơ sở này.');
            }

            return;
        }

        // Khách hàng tự hủy
        if ((int) $don->ma_khach_hang !== (int) $nguoiHuy->ma_nguoi_dung) {
            throw new HuyDonKhongHopLeException('Bạn chỉ được hủy đơn của chính mình.');
        }

        if (! in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true)) {
            throw new HuyDonKhongHopLeException('Đơn này không còn hủy được. Vui lòng liên hệ sân.');
        }

        $batDau = $don->gioBatDauSomNhat();
        if ($batDau && now()->gt($batDau->copy()->subMinutes(self::SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI))) {
            throw new HuyDonKhongHopLeException('Chỉ được tự hủy trước giờ chơi ít nhất '.self::SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI.' phút. Vui lòng liên hệ sân.');
        }
    }
}
