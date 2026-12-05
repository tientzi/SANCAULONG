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
use App\Models\NhatKyKiemToan;
use App\Services\NhatKyService;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý dịch vụ đi kèm gắn vào đơn đặt sân (lúc đặt và phát sinh khi khách đang chơi).
 * Tiền dịch vụ tách riêng khỏi tiền sân, KHÔNG áp giảm giá của tiền sân.
 */
class DichVuDonService
{
    /**
     * Gắn các dịch vụ khách chọn lúc đặt sân (PHẢI gọi bên trong transaction của DatSanService).
     *
     * @param  array<int|string, int|float|string|null>  $soLuongTheoMaDichVu  [ma_dich_vu => so_luong]
     */
    public function themLucDat(DonDatSan $don, CoSoSan $coSo, array $soLuongTheoMaDichVu, ?NguoiDung $nguoiThem = null): float
    {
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

        $dichVus = DichVu::query()
            ->where('ma_co_so', $coSo->ma_co_so)
            ->where('dang_hoat_dong', true)
            ->whereIn('ma_dich_vu', array_keys($cacMuc))
            ->get()
            ->keyBy('ma_dich_vu');

        if ($dichVus->count() !== count($cacMuc)) {
            throw new DuLieuDatSanKhongHopLeException('Có dịch vụ không tồn tại, đã ngừng hoặc không thuộc cơ sở này.');
        }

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

    /**
     * Nhân viên thêm dịch vụ phát sinh vào đơn (khi giữ chỗ còn hạn, đã xác nhận, hoặc đang chơi DA_NHAN_SAN).
     */
    public function themPhatSinh(DonDatSan $don, DichVu $dichVu, float $soLuong, NguoiDung $nhanVien, ?string $ghiChu = null): DonDichVu
    {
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

        return DB::transaction(function () use ($don, $dichVu, $soLuong, $nhanVien, $coSo, $ghiChu) {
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

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::DON_THEM_DICH_VU,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $donKhoa->ma_don_dat,
                moTa: sprintf('Thêm dịch vụ "%s" (SL: %s) = %s đ vào đơn %s.', $dichVu->ten_dich_vu, rtrim(rtrim(number_format($soLuong, 2, '.', ''), '0'), '.'), number_format($thanhTien, 0, ',', '.'), $donKhoa->ma_don_code),
                nguoiThucHien: $nhanVien,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuMoi: ['ma_don_dich_vu' => $dong->ma_don_dich_vu, 'ten_dich_vu' => $dong->ten_dich_vu, 'so_luong' => $soLuong, 'thanh_tien' => $thanhTien],
            );

            return $dong;
        });
    }

    /** Nhân viên gỡ dòng dịch vụ khỏi đơn khi đơn chưa hoàn thành / hủy / hết hạn. */
    public function goDichVu(DonDatSan $don, DonDichVu $donDichVu, NguoiDung $nhanVien): void
    {
        if ((int) $donDichVu->ma_don_dat !== (int) $don->ma_don_dat) {
            throw new DuLieuDatSanKhongHopLeException('Dịch vụ không thuộc đơn này.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền gỡ dịch vụ của cơ sở này.');
        }

        DB::transaction(function () use ($don, $donDichVu, $nhanVien, $coSo) {
            /** @var DonDatSan $donKhoa */
            $donKhoa = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($donKhoa->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'], true) || $donKhoa->daQuaHanGiuCho()) {
                throw new DuLieuDatSanKhongHopLeException('Không thể gỡ dịch vụ ở trạng thái hiện tại của đơn.');
            }

            $duLieuCu = $donDichVu->only(['ma_don_dich_vu', 'ten_dich_vu', 'so_luong', 'thanh_tien']);
            $donDichVu->delete();

            $this->dongBoTienDichVu($donKhoa);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::DON_GO_DICH_VU,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $donKhoa->ma_don_dat,
                moTa: sprintf('Gỡ dịch vụ "%s" (%s đ) khỏi đơn %s.', $duLieuCu['ten_dich_vu'], number_format((float) $duLieuCu['thanh_tien'], 0, ',', '.'), $donKhoa->ma_don_code),
                nguoiThucHien: $nhanVien,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuCu: $duLieuCu,
            );
        });
    }

    /**
     * Tính lại tiền dịch vụ và tổng đơn. Nếu đơn dùng voucher GIẢM DỊCH VỤ thì tính lại mức giảm theo
     * tiền dịch vụ mới; gỡ hết dịch vụ thì bỏ voucher khỏi đơn và trả lượt cho khách dùng lại.
     */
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
        $capNhat['tong_thanh_toan'] = round($don->tienSanSauGiam() + $tienDichVu + (float) $don->tien_hang, 2);
        $don->update($capNhat);

        if ($maKhuyenMaiTraLuot !== null) {
            app(KhuyenMaiService::class)->dongBoLuotDung($maKhuyenMaiTraLuot);
        }
    }
}
