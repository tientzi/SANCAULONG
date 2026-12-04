<?php

namespace App\Services\ChamSoc;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\CoSoSan;
use App\Models\DanhGia;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\PhieuHoTro;
use App\Models\TinNhanHoTro;
use App\Services\ThongBaoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Đánh giá sân (sau khi hoàn thành buổi chơi) & Phiếu hỗ trợ khách hàng.
 */
class DanhGiaVaHoTroService
{
    /** @param array<int, string> $hinhAnhs */
    public function taoDanhGia(DonDatSan $don, NguoiDung $khach, int $soSao, ?string $nhanXet = null, array $hinhAnhs = []): DanhGia
    {
        if ((int) $don->ma_khach_hang !== (int) $khach->ma_nguoi_dung) {
            throw new KhongCoQuyenDatSanException('Bạn chỉ được đánh giá đơn của chính mình.');
        }

        if ($don->trang_thai !== 'HOAN_THANH') {
            throw new DuLieuDatSanKhongHopLeException('Chỉ đánh giá được sau khi đơn đã hoàn thành.');
        }

        if ($soSao < 1 || $soSao > 5) {
            throw new DuLieuDatSanKhongHopLeException('Số sao đánh giá phải từ 1 đến 5.');
        }

        if (DanhGia::where('ma_don_dat', $don->ma_don_dat)->exists()) {
            throw new DuLieuDatSanKhongHopLeException('Bạn đã đánh giá đơn này rồi.');
        }

        $coSo = $don->coSo();
        if (! $coSo) {
            throw new DuLieuDatSanKhongHopLeException('Không xác định được cơ sở của đơn.');
        }

        return DanhGia::create([
            'ma_don_dat' => $don->ma_don_dat,
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'ma_co_so' => $coSo->ma_co_so,
            'so_sao' => $soSao,
            'nhan_xet' => $nhanXet ? mb_substr(trim($nhanXet), 0, 1000) : null,
            'hinh_anhs' => array_slice($hinhAnhs, 0, 3),
            'bi_an' => false,
        ]);
    }

    public function phanHoiDanhGia(DanhGia $danhGia, NguoiDung $nguoi, string $phanHoi): DanhGia
    {
        $danhGia->loadMissing(['coSo', 'khachHang', 'donDatSan']);
        if (! $danhGia->coSo || ! $nguoi->coQuyenTrenCoSo($danhGia->coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền phản hồi đánh giá của cơ sở này.');
        }

        $phanHoi = trim($phanHoi);
        if ($phanHoi === '') {
            throw new DuLieuDatSanKhongHopLeException('Vui lòng nhập nội dung phản hồi.');
        }

        $danhGia->update([
            'phan_hoi' => mb_substr($phanHoi, 0, 1000),
            'ma_nguoi_phan_hoi' => $nguoi->ma_nguoi_dung,
            'phan_hoi_luc' => now(),
        ]);

        app(ThongBaoService::class)->gui(
            nguoiNhan: $danhGia->khachHang,
            tieuDe: 'Cơ sở đã phản hồi đánh giá của bạn',
            noiDung: sprintf('%s đã phản hồi đánh giá đơn %s: "%s"', $danhGia->coSo->ten_co_so, $danhGia->donDatSan?->ma_don_code ?? '', mb_substr($phanHoi, 0, 150)),
            loai: 'PHAN_HOI_DANH_GIA',
            lienKet: $danhGia->donDatSan ? route('don-cua-toi.show', $danhGia->donDatSan, false) : null,
        );

        return $danhGia->fresh();
    }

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
