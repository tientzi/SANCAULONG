<?php

namespace App\Services\ChamSoc;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\PhieuHoTro;
use App\Models\TinNhanHoTro;
use App\Services\ThongBaoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Phiếu hỗ trợ khách hàng.
 */
class DanhGiaVaHoTroService
{
    public function taoPhieuHoTro(NguoiDung $khach, string $tieuDe, string $noiDung, ?DonDatSan $don = null, ?CoSoSan $coSo = null): PhieuHoTro
    {
        $tieuDe = trim($tieuDe);
        $noiDung = trim($noiDung);
        if ($tieuDe === '' || $noiDung === '') {
            throw new DuLieuDatSanKhongHopLeException('Vui lòng nhập đầy đủ tiêu đề và nội dung hỗ trợ.');
        }

        if ($don && (int) $don->ma_khach_hang !== (int) $khach->ma_nguoi_dung) {
            throw new KhongCoQuyenDatSanException('Đơn đặt sân đã chọn không thuộc về bạn.');
        }

        $maCoSo = $don?->coSo()?->ma_co_so ?? $coSo?->ma_co_so;

        return DB::transaction(function () use ($khach, $tieuDe, $noiDung, $don, $maCoSo) {
            $phieu = PhieuHoTro::create([
                'ma_phieu_code' => 'HT'.now()->format('ymd').strtoupper(Str::random(5)),
                'ma_khach_hang' => $khach->ma_nguoi_dung,
                'ma_co_so' => $maCoSo,
                'ma_don_dat' => $don?->ma_don_dat,
                'tieu_de' => mb_substr($tieuDe, 0, 200),
                'trang_thai' => 'MOI',
            ]);

            TinNhanHoTro::create([
                'ma_phieu' => $phieu->ma_phieu,
                'ma_nguoi_gui' => $khach->ma_nguoi_dung,
                'noi_dung' => $noiDung,
                'la_nhan_vien' => false,
            ]);

            return $phieu->load('tinNhans');
        });
    }

    public function traLoiPhieu(PhieuHoTro $phieu, NguoiDung $nguoiGui, string $noiDung, ?string $trangThaiMoi = null): TinNhanHoTro
    {
        $noiDung = trim($noiDung);
        if ($noiDung === '') {
            throw new DuLieuDatSanKhongHopLeException('Vui lòng nhập nội dung trả lời.');
        }

        $laNhanVien = $nguoiGui->isQuanTri();
        if (! $laNhanVien && (int) $phieu->ma_khach_hang !== (int) $nguoiGui->ma_nguoi_dung) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền truy cập phiếu hỗ trợ này.');
        }

        if ($laNhanVien && $phieu->coSo && ! $nguoiGui->coQuyenTrenCoSo($phieu->coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền xử lý phiếu hỗ trợ của cơ sở này.');
        }

        $tinNhan = DB::transaction(function () use ($phieu, $nguoiGui, $noiDung, $laNhanVien, $trangThaiMoi) {
            $tin = TinNhanHoTro::create([
                'ma_phieu' => $phieu->ma_phieu,
                'ma_nguoi_gui' => $nguoiGui->ma_nguoi_dung,
                'noi_dung' => $noiDung,
                'la_nhan_vien' => $laNhanVien,
            ]);

            $capNhat = [];
            if ($laNhanVien) {
                $capNhat['ma_nhan_vien_phu_trach'] = $nguoiGui->ma_nguoi_dung;
                $capNhat['trang_thai'] = in_array($trangThaiMoi, ['MOI', 'DANG_XU_LY', 'DA_GIAI_QUYET', 'DONG'], true)
                    ? $trangThaiMoi
                    : ($phieu->trang_thai === 'MOI' ? 'DANG_XU_LY' : $phieu->trang_thai);
            } elseif ($phieu->trang_thai === 'DA_GIAI_QUYET') {
                $capNhat['trang_thai'] = 'DANG_XU_LY';
            }

            if ($capNhat !== []) {
                $phieu->update($capNhat);
            }

            return $tin;
        });

        if ($laNhanVien) {
            app(ThongBaoService::class)->gui(
                nguoiNhan: $phieu->fresh('khachHang')?->khachHang,
                tieuDe: 'Phản hồi phiếu hỗ trợ '.$phieu->ma_phieu_code,
                noiDung: mb_substr($noiDung, 0, 180),
                loai: 'HO_TRO',
                lienKet: route('ho-tro.show', $phieu, false),
            );
        }

        return $tinNhan;
    }
}
