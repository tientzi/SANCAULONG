<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\DonDichVu;
use App\Models\KhuyenMai;
use App\Models\NguoiDung;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý dịch vụ đi kèm của đơn đặt sân (gắn lúc đặt, thêm phát sinh và gỡ dịch vụ).
 * Tiền dịch vụ được tính tách riêng khỏi tiền sân và đồng bộ lại tổng thanh toán của đơn.
 */
class DichVuDonService
{
    /**
     * Gắn các dịch vụ khách chọn ngay lúc tạo đơn (gọi trong transaction đặt sân).
     *
     * @param  array<int|string, int|float|string|null>  $soLuongTheoMaDichVu  [ma_dich_vu => so_luong]
     */
    public function themLucDat(DonDatSan $don, CoSoSan $coSo, array $soLuongTheoMaDichVu, ?NguoiDung $nguoiThem = null): float
    {
        // Lọc các dịch vụ có số lượng hợp lệ lớn hơn 0
        $cacMuc = [];
        foreach ($soLuongTheoMaDichVu as $maDv => $sl) {
            $soLuong = round((float) $sl, 2);
            if ($soLuong > 0) {
                $cacMuc[(int) $maDv] = $soLuong;
            }
        }

        if ($cacMuc === []) {
            return 0.0;
        }

        // Kiểm tra tất cả dịch vụ đều thuộc cơ sở và đang hoạt động
        $dichVus = DichVu::query()
            ->where('ma_co_so', $coSo->ma_co_so)
            ->where('dang_hoat_dong', true)
            ->whereIn('ma_dich_vu', array_keys($cacMuc))
            ->get()
            ->keyBy('ma_dich_vu');

        if ($dichVus->count() !== count($cacMuc)) {
            throw new DuLieuDatSanKhongHopLeException('Có dịch vụ không tồn tại, đã ngừng hoặc không thuộc cơ sở này.');
        }

        // Lưu chi tiết từng dòng dịch vụ và cộng dồn thành tiền
        $tongTienDichVu = 0.0;
        foreach ($cacMuc as $maDv => $soLuong) {
            /** @var DichVu $dv */
            $dv = $dichVus->get($maDv);
            $thanhTien = round((float) $dv->don_gia * $soLuong, 2);

            DonDichVu::create([
                'ma_don_dat' => $don->ma_don_dat,
                'ma_dich_vu' => $dv->ma_dich_vu,
                'ten_dich_vu' => $dv->ten_dich_vu,
                'don_vi' => $dv->don_vi,
                'don_gia' => $dv->don_gia,
                'so_luong' => $soLuong,
                'thanh_tien' => $thanhTien,
                'thoi_diem_them' => DonDichVu::THOI_DIEM_LUC_DAT,
                'ma_nguoi_them' => $nguoiThem?->ma_nguoi_dung,
            ]);

            $tongTienDichVu = round($tongTienDichVu + $thanhTien, 2);
        }

        return $tongTienDichVu;
    }

    /** Nhân viên thêm dịch vụ phát sinh cho đơn đang hoạt động hoặc đang chơi. */
    public function themPhatSinh(DonDatSan $don, DichVu $dichVu, float $soLuong, NguoiDung $nhanVien, ?string $ghiChu = null): DonDichVu
    {
        // Kiểm tra số lượng, quyền thao tác trên cơ sở và tính hợp lệ của dịch vụ
        $soLuong = round($soLuong, 2);
        if ($soLuong <= 0 || $soLuong > 100) {
            throw new DuLieuDatSanKhongHopLeException('Số lượng dịch vụ phải lớn hơn 0 và không quá 100.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền thêm dịch vụ cho đơn của cơ sở này.');
        }

        if (! $dichVu->dang_hoat_dong || (int) $dichVu->ma_co_so !== (int) $coSo->ma_co_so) {
            throw new DuLieuDatSanKhongHopLeException('Dịch vụ không thuộc cơ sở này hoặc đã ngừng cung cấp.');
        }

        // Khóa đơn, ghi nhận dòng dịch vụ phát sinh và tính lại tổng tiền đơn
        return DB::transaction(function () use ($don, $dichVu, $soLuong, $nhanVien, $ghiChu) {
            /** @var DonDatSan $donKhoa */
            $donKhoa = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($donKhoa->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'], true) || $donKhoa->daQuaHanGiuCho()) {
                throw new DuLieuDatSanKhongHopLeException('Chỉ thêm dịch vụ phát sinh được cho đơn đang hoạt động / đang chơi.');
            }

            $thanhTien = round((float) $dichVu->don_gia * $soLuong, 2);
            $dong = DonDichVu::create([
                'ma_don_dat' => $donKhoa->ma_don_dat,
                'ma_dich_vu' => $dichVu->ma_dich_vu,
                'ten_dich_vu' => $dichVu->ten_dich_vu,
                'don_vi' => $dichVu->don_vi,
                'don_gia' => $dichVu->don_gia,
                'so_luong' => $soLuong,
                'thanh_tien' => $thanhTien,
                'thoi_diem_them' => DonDichVu::THOI_DIEM_PHAT_SINH,
                'ma_nguoi_them' => $nhanVien->ma_nguoi_dung,
                'ghi_chu' => $ghiChu ? mb_substr(trim($ghiChu), 0, 500) : null,
            ]);

            $this->dongBoTienDichVu($donKhoa);

            return $dong;
        });
    }

    /** Nhân viên gỡ dòng dịch vụ khỏi đơn và đồng bộ lại tổng thanh toán. */
    public function goDichVu(DonDatSan $don, DonDichVu $donDichVu, NguoiDung $nhanVien): void
    {
        // Kiểm tra dòng dịch vụ thuộc đơn và quyền thao tác trên cơ sở
        if ((int) $donDichVu->ma_don_dat !== (int) $don->ma_don_dat) {
            throw new DuLieuDatSanKhongHopLeException('Dịch vụ không thuộc đơn này.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền gỡ dịch vụ của cơ sở này.');
        }

        // Khóa đơn, xóa dòng dịch vụ và cập nhật lại tổng tiền
        DB::transaction(function () use ($don, $donDichVu) {
            /** @var DonDatSan $donKhoa */
            $donKhoa = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($donKhoa->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'], true) || $donKhoa->daQuaHanGiuCho()) {
                throw new DuLieuDatSanKhongHopLeException('Không thể gỡ dịch vụ ở trạng thái hiện tại của đơn.');
            }

            $donDichVu->delete();

            $this->dongBoTienDichVu($donKhoa);
        });
    }

    /** Tính lại tiền dịch vụ, cập nhật voucher giảm dịch vụ (nếu có) và tổng thanh toán. */
    private function dongBoTienDichVu(DonDatSan $don): void
    {
        $tienDichVu = round((float) DonDichVu::where('ma_don_dat', $don->ma_don_dat)->sum('thanh_tien'), 2);
        $capNhat = ['tien_dich_vu' => $tienDichVu];
        $maKhuyenMaiTraLuot = null;

        $khuyenMai = $don->ma_khuyen_mai ? KhuyenMai::find($don->ma_khuyen_mai) : null;
        if ($khuyenMai && $khuyenMai->pham_vi_ap_dung === KhuyenMai::PHAM_VI_DICH_VU) {
            if ($tienDichVu <= 0) {
                $capNhat['tien_giam'] = 0;
                $capNhat['ma_khuyen_mai'] = null;
                $maKhuyenMaiTraLuot = (int) $khuyenMai->ma_khuyen_mai;
            } else {
                $capNhat['tien_giam'] = min(
                    app(KhuyenMaiService::class)->tinhTienGiam($khuyenMai, $tienDichVu),
                    (float) $don->tien_san,
                );
            }
        }

        $don->fill($capNhat);
        $capNhat['tong_thanh_toan'] = round($don->tienSanSauGiam() + $tienDichVu, 2);
        $don->update($capNhat);

        if ($maKhuyenMaiTraLuot !== null) {
            app(KhuyenMaiService::class)->dongBoLuotDung($maKhuyenMaiTraLuot);
        }
    }
}
