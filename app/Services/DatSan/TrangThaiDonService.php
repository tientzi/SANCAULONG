<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\TrangThaiDonKhongHopLeException;
use App\Models\ChiTietDatSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Services\ChamSoc\TichDiemService;
use App\Services\NhatKyService;
use App\Services\ThongBaoService;
use Illuminate\Support\Facades\DB;

/**
 * Vận hành tại sân: khách đến nhận sân (check-in) và kết thúc (check-out).
 *
 *   DA_XAC_NHAN --nhận sân--> DA_NHAN_SAN --hoàn thành--> HOAN_THANH
 *   (chi tiết:   DA_DAT    -->  DA_NHAN_SAN  -->  HOAN_THANH)
 *
 * - Nhận sân: đơn đã xác nhận (đã cọc ≥ 50%) và hôm nay là ngày chơi của đơn.
 * - Hoàn thành: phải thu đủ tiền trước, để không có đơn "xong" mà còn nợ.
 * Đơn nhiều ngày được chuyển trạng thái cả đơn một lần (đơn giản hóa, ghi trong báo cáo).
 */
class TrangThaiDonService
{
    public function nhanSan(DonDatSan $don, NguoiDung $nguoi): DonDatSan
    {
        $this->kiemTraQuyen($don, $nguoi);

        $donSauNhan = DB::transaction(function () use ($don, $nguoi) {
            $don = $this->khoaDon($don);

            if ($don->trang_thai !== 'DA_XAC_NHAN') {
                throw new TrangThaiDonKhongHopLeException(
                    $don->trang_thai === 'GIU_CHO'
                        ? 'Đơn chưa đặt cọc (tối thiểu 50%), hãy thu tiền trước khi cho nhận sân.'
                        : 'Đơn đã được nhận sân hoặc không ở trạng thái chờ check-in.'
                );
            }

            if ($don->daQuaGioChoi()) {
                throw new TrangThaiDonKhongHopLeException('Đơn đã quá thời gian chơi, mã QR Check-in đã hết hiệu lực.');
            }

            $homNay = now()->toDateString();
            $coNgayHomNay = ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->whereDate('ngay_choi', $homNay)->exists();
            if (! $coNgayHomNay) {
                throw new TrangThaiDonKhongHopLeException('Hôm nay không phải ngày chơi của đơn này.');
            }

            $don->update(['trang_thai' => 'DA_NHAN_SAN']);
            ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->where('trang_thai', 'DA_DAT')->update(['trang_thai' => 'DA_NHAN_SAN']);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::DON_NHAN_SAN,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $don->ma_don_dat,
                moTa: sprintf('Xác nhận khách đã nhận sân cho đơn %s.', $don->ma_don_code),
                nguoiThucHien: $nguoi,
                maCoSo: $don->coSo()?->ma_co_so,
                duLieuCu: ['trang_thai' => 'DA_XAC_NHAN'],
                duLieuMoi: ['trang_thai' => 'DA_NHAN_SAN'],
            );

            return $don->fresh('khachHang');
        });

        app(ThongBaoService::class)->gui(
            nguoiNhan: $donSauNhan?->khachHang,
            tieuDe: 'Xác nhận nhận sân đơn '.$don->ma_don_code,
            noiDung: "Nhân viên đã xác nhận bạn nhận sân cho đơn {$don->ma_don_code}. Mã QR Check-in đã được sử dụng và vô hiệu hóa.",
            loai: 'DON_NHAN_SAN',
            lienKet: route('don-cua-toi.show', $don, false),
        );

        return $donSauNhan;
    }

    public function hoanThanh(DonDatSan $don, NguoiDung $nguoi): DonDatSan
    {
        $this->kiemTraQuyen($don, $nguoi);

        $donHoanThanh = DB::transaction(function () use ($don, $nguoi) {
            $don = $this->khoaDon($don);

            if ($don->trang_thai !== 'DA_NHAN_SAN') {
                throw new TrangThaiDonKhongHopLeException('Chỉ hoàn thành được đơn khách đã nhận sân.');
            }

            $conLai = $don->soTienConLai();
            if ($conLai > 0) {
                throw new TrangThaiDonKhongHopLeException('Khách còn nợ '.number_format($conLai, 0, ',', '.').' đ, hãy thu đủ trước khi hoàn thành.');
            }

            $don->update(['trang_thai' => 'HOAN_THANH']);
            ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->where('trang_thai', 'DA_NHAN_SAN')->update(['trang_thai' => 'HOAN_THANH']);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::DON_HOAN_THANH,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $don->ma_don_dat,
                moTa: sprintf('Hoàn thành đơn %s.', $don->ma_don_code),
                nguoiThucHien: $nguoi,
                maCoSo: $don->coSo()?->ma_co_so,
                duLieuCu: ['trang_thai' => 'DA_NHAN_SAN'],
                duLieuMoi: ['trang_thai' => 'HOAN_THANH'],
            );

            return $don->fresh();
        });

        app(TichDiemService::class)->tichDiemTuDonSan($donHoanThanh);

        return $donHoanThanh;
    }

    private function khoaDon(DonDatSan $don): DonDatSan
    {
        return DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();
    }

    private function kiemTraQuyen(DonDatSan $don, NguoiDung $nguoi): void
    {
        $coSo = $don->coSo();
        if (! $coSo || ! $nguoi->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền thao tác đơn của cơ sở này.');
        }
    }
}
