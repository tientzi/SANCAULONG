<?php

namespace App\Services\Kho;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\BienDongKho;
use App\Models\ChiTietPhieuNhap;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\NhaCungCap;
use App\Models\NhatKyKiemToan;
use App\Models\PhieuNhap;
use App\Models\SanPham;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\NhatKyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nghiệp vụ Kho: nhập hàng (tự tính giá vốn bình quân gia quyền) & điều chỉnh tồn kho.
 * Không bao giờ cho phép tồn kho âm.
 */
class KhoService
{
    public function __construct(private CaThuNganService $caThuNganService) {}

    /**
     * Lập phiếu nhập kho: cộng tồn và tính lại giá vốn bình quân gia quyền cho từng sản phẩm.
     *
     * @param  array<int, array{ma_san_pham: int, so_luong: int, don_gia_nhap: float}>  $chiTiets
     */
    public function nhapKho(
        CoSoSan $coSo,
        ?NhaCungCap $ncc,
        array $chiTiets,
        string $phuongThuc,
        NguoiDung $nguoi,
        ?string $ghiChu = null,
    ): PhieuNhap {
        if (! $nguoi->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền nhập kho cho cơ sở này.');
        }

        if (! in_array($phuongThuc, [XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN], true)) {
            throw new DuLieuDatSanKhongHopLeException('Phương thức thanh toán nhập kho không hợp lệ.');
        }

        if ($ncc && (int) $ncc->ma_co_so !== (int) $coSo->ma_co_so) {
            throw new DuLieuDatSanKhongHopLeException('Nhà cung cấp không thuộc cơ sở này.');
        }

        $cacDong = collect($chiTiets)
            ->map(fn (array $d) => [
                'ma_san_pham' => (int) ($d['ma_san_pham'] ?? 0),
                'so_luong' => (int) ($d['so_luong'] ?? 0),
                'don_gia_nhap' => round((float) ($d['don_gia_nhap'] ?? 0), 2),
            ])
            ->filter(fn (array $d) => $d['ma_san_pham'] > 0 && $d['so_luong'] > 0)
            ->sortBy('ma_san_pham')
            ->values();

        if ($cacDong->isEmpty()) {
            throw new DuLieuDatSanKhongHopLeException('Phiếu nhập phải có ít nhất một sản phẩm với số lượng > 0.');
        }

        $ca = $phuongThuc === XacNhanThanhToanService::TIEN_MAT
            ? $this->caThuNganService->caChoGiaoDich($nguoi, (int) $coSo->ma_co_so, $phuongThuc)
            : null;

        return DB::transaction(function () use ($coSo, $ncc, $cacDong, $phuongThuc, $nguoi, $ca, $ghiChu) {
            $phieu = PhieuNhap::create([
                'ma_phieu_code' => 'PN'.now()->format('ymd').strtoupper(Str::random(5)),
                'ma_co_so' => $coSo->ma_co_so,
                'ma_ncc' => $ncc?->ma_ncc,
                'ma_nguoi_nhap' => $nguoi->ma_nguoi_dung,
                'ma_ca' => $ca?->ma_ca,
                'phuong_thuc_thanh_toan' => $phuongThuc,
                'tong_tien' => 0,
                'ghi_chu' => $ghiChu ? mb_substr(trim($ghiChu), 0, 500) : null,
                'ngay_nhap' => now(),
            ]);

            $tongTien = 0.0;
            foreach ($cacDong as $dong) {
                /** @var SanPham|null $sp */
                $sp = SanPham::query()->whereKey($dong['ma_san_pham'])->lockForUpdate()->first();
                if (! $sp || (int) $sp->ma_co_so !== (int) $coSo->ma_co_so) {
                    throw new DuLieuDatSanKhongHopLeException('Có sản phẩm không tồn tại hoặc không thuộc cơ sở này.');
                }

                if ($dong['don_gia_nhap'] < 0) {
                    throw new DuLieuDatSanKhongHopLeException('Đơn giá nhập không được âm.');
                }

                $tonTruoc = (int) $sp->ton_kho;
                $giaVonCu = (float) $sp->gia_von;
                $soLuong = $dong['so_luong'];
                $donGia = $dong['don_gia_nhap'];
                $thanhTien = round($soLuong * $donGia, 2);

                $tonSau = $tonTruoc + $soLuong;
                // Giá vốn bình quân gia quyền
                $giaVonMoi = $tonSau > 0
                    ? round(($tonTruoc * $giaVonCu + $soLuong * $donGia) / $tonSau, 2)
                    : $donGia;

                $sp->update([
                    'ton_kho' => $tonSau,
                    'gia_von' => $giaVonMoi,
                ]);

                ChiTietPhieuNhap::create([
                    'ma_phieu_nhap' => $phieu->ma_phieu_nhap,
                    'ma_san_pham' => $sp->ma_san_pham,
                    'so_luong' => $soLuong,
                    'don_gia_nhap' => $donGia,
                    'thanh_tien' => $thanhTien,
                    'gia_von_sau_nhap' => $giaVonMoi,
                ]);

                BienDongKho::create([
                    'ma_co_so' => $coSo->ma_co_so,
                    'ma_san_pham' => $sp->ma_san_pham,
                    'loai' => 'NHAP',
                    'so_luong_thay_doi' => $soLuong,
                    'ton_truoc' => $tonTruoc,
                    'ton_sau' => $tonSau,
                    'tham_chieu_loai' => 'phieu_nhap',
                    'tham_chieu_id' => $phieu->ma_phieu_nhap,
                    'ghi_chu' => 'Nhập kho '.$phieu->ma_phieu_code,
                    'ma_nguoi_thuc_hien' => $nguoi->ma_nguoi_dung,
                ]);

                $tongTien = round($tongTien + $thanhTien, 2);
            }

            $phieu->update(['tong_tien' => $tongTien]);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::KHO_NHAP,
                doiTuongLoai: 'phieu_nhap',
                doiTuongId: (int) $phieu->ma_phieu_nhap,
                moTa: sprintf('Nhập kho phiếu %s tổng %s đ (%s).', $phieu->ma_phieu_code, number_format($tongTien, 0, ',', '.'), $phuongThuc === 'TIEN_MAT' ? 'tiền mặt' : 'chuyển khoản'),
                nguoiThucHien: $nguoi,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuMoi: ['ma_phieu_code' => $phieu->ma_phieu_code, 'tong_tien' => $tongTien, 'phuong_thuc' => $phuongThuc],
            );

            return $phieu->load('chiTiets.sanPham');
        });
    }

    /** Điều chỉnh tồn kho có ghi chú bắt buộc (kiểm kê, hư hỏng...). Không cho tồn âm. */
    public function dieuChinhTon(SanPham $sanPham, int $soLuongThayDoi, string $ghiChu, NguoiDung $nguoi): SanPham
    {
        $sanPham->loadMissing('coSo');
        if (! $sanPham->coSo || ! $nguoi->coQuyenTrenCoSo($sanPham->coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền điều chỉnh tồn kho cơ sở này.');
        }

        $ghiChu = trim($ghiChu);
        if ($ghiChu === '') {
            throw new DuLieuDatSanKhongHopLeException('Bắt buộc nhập ghi chú lý do khi điều chỉnh tồn kho.');
        }

        if ($soLuongThayDoi === 0) {
            throw new DuLieuDatSanKhongHopLeException('Số lượng điều chỉnh phải khác 0.');
        }

        return DB::transaction(function () use ($sanPham, $soLuongThayDoi, $ghiChu, $nguoi) {
            /** @var SanPham $sp */
            $sp = SanPham::query()->whereKey($sanPham->getKey())->lockForUpdate()->firstOrFail();
            $tonTruoc = (int) $sp->ton_kho;
            $tonSau = $tonTruoc + $soLuongThayDoi;

            if ($tonSau < 0) {
                throw new DuLieuDatSanKhongHopLeException("Tồn kho không đủ để giảm (hiện có {$tonTruoc} {$sp->don_vi}).");
            }

            $sp->update(['ton_kho' => $tonSau]);

            BienDongKho::create([
                'ma_co_so' => $sp->ma_co_so,
                'ma_san_pham' => $sp->ma_san_pham,
                'loai' => 'DIEU_CHINH',
                'so_luong_thay_doi' => $soLuongThayDoi,
                'ton_truoc' => $tonTruoc,
                'ton_sau' => $tonSau,
                'tham_chieu_loai' => 'san_pham',
                'tham_chieu_id' => $sp->ma_san_pham,
                'ghi_chu' => mb_substr($ghiChu, 0, 500),
                'ma_nguoi_thuc_hien' => $nguoi->ma_nguoi_dung,
            ]);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::KHO_DIEU_CHINH,
                doiTuongLoai: 'san_pham',
                doiTuongId: (int) $sp->ma_san_pham,
                moTa: sprintf('Điều chỉnh tồn kho "%s": %d → %d (%s). Lý do: %s', $sp->ten_san_pham, $tonTruoc, $tonSau, $soLuongThayDoi > 0 ? "+{$soLuongThayDoi}" : (string) $soLuongThayDoi, $ghiChu),
                nguoiThucHien: $nguoi,
                maCoSo: (int) $sp->ma_co_so,
                duLieuCu: ['ton_kho' => $tonTruoc],
                duLieuMoi: ['ton_kho' => $tonSau, 'ghi_chu' => $ghiChu],
            );

            return $sp;
        });
    }
}
