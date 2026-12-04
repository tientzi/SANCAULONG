<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\HuyDonKhongHopLeException;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Services\NhatKyService;
use App\Services\ThongBaoService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Hủy đơn đặt sân bằng stored procedure sp_huy_don_dat_san.
 *
 * QUAN TRỌNG (bẫy #1): procedure tự START TRANSACTION / COMMIT nên KHÔNG được gọi bên trong
 * DB::transaction (sẽ commit ngầm transaction ngoài). Ở đây gọi đứng riêng.
 *
 * - Không đụng tới thanh_toan: tiền cọc / tiền đã trả vẫn được lưu nguyên và trở thành tiền
 *   PHẢI HOÀN cho khách (HoanTienService); không còn tính doanh thu.
 * - Sau khi hủy, trả lại lượt khuyến mãi (procedure không làm việc này).
 */
class HuyDonService
{
    /** Khách tự hủy được đến trước giờ chơi bao nhiêu phút (đã chốt). */
    public const SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI = 15;

    public function __construct(private KhuyenMaiService $khuyenMaiService) {}

    /**
     * @throws HuyDonKhongHopLeException
     */
    public function huy(DonDatSan $don, NguoiDung $nguoiHuy, string $lyDo): DonDatSan
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '') {
            throw new HuyDonKhongHopLeException('Vui lòng nhập lý do hủy.');
        }

        $this->kiemTraQuyenHuy($don, $nguoiHuy);
        $trangThaiCu = $don->trang_thai;
        $maCoSo = $don->coSo()?->ma_co_so;

        try {
            DB::statement('CALL sp_huy_don_dat_san(?, ?)', [$don->ma_don_dat, mb_substr($lyDo, 0, 1000)]);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1644) {
                throw new HuyDonKhongHopLeException("Đơn {$don->ma_don_code} không thể hủy ở trạng thái hiện tại.", 0, $e);
            }

            throw $e;
        }

        if ($don->ma_khuyen_mai !== null) {
            $this->khuyenMaiService->dongBoLuotDung((int) $don->ma_khuyen_mai);
        }

        // Hủy đơn tháng của lịch cố định => cập nhật trạng thái lịch.
        if ($don->ma_lich_co_dinh && $don->lichCoDinh) {
            app(LichCoDinhService::class)->dongBoTrangThai($don->lichCoDinh);
        }

        app(NhatKyService::class)->ghi(
            hanhDong: NhatKyKiemToan::DON_HUY,
            doiTuongLoai: 'don_dat_san',
            doiTuongId: (int) $don->ma_don_dat,
            moTa: sprintf('Hủy đơn %s. Lý do: %s', $don->ma_don_code, $lyDo),
            nguoiThucHien: $nguoiHuy,
            maCoSo: $maCoSo,
            duLieuCu: ['trang_thai' => $trangThaiCu],
            duLieuMoi: ['trang_thai' => 'DA_HUY', 'ly_do_huy' => $lyDo],
        );

        $donMoi = $don->fresh('khachHang');
        if ($nguoiHuy->isQuanTri()) {
            app(ThongBaoService::class)->gui(
                nguoiNhan: $donMoi?->khachHang,
                tieuDe: 'Đơn '.$don->ma_don_code.' đã bị hủy',
                noiDung: 'Đơn đặt sân của bạn đã được hủy bởi nhân viên sân. Lý do: '.$lyDo,
                loai: 'DON_HUY',
                lienKet: route('don-cua-toi.show', $don, false),
            );
        }

        return $donMoi;
    }

    private function kiemTraQuyenHuy(DonDatSan $don, NguoiDung $nguoiHuy): void
    {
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
