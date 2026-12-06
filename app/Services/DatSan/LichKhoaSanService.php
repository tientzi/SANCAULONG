<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\LichKhoaKhongHopLeException;
use App\Models\LichKhoaSan;
use App\Models\NguoiDung;
use App\Models\San;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý khóa sân bảo trì hoặc tổ chức sự kiện (cả ngày hoặc theo khung giờ).
 * Dùng chung ổ khóa lịch sân với luồng đặt sân để tránh đặt chen và chặn khóa nếu đã có khách đặt.
 */
class LichKhoaSanService
{
    /**
     * Tạo lịch khóa sân trong transaction sau khi kiểm tra quyền, ngày giờ và đơn bị ảnh hưởng.
     *
     * @param  string|null  $gioBatDau  null cùng $gioKetThuc = khóa cả ngày
     *
     * @throws LichKhoaKhongHopLeException
     * @throws KhongCoQuyenDatSanException
     */
    public function khoa(San $san, NguoiDung $nguoi, string $ngay, ?string $gioBatDau, ?string $gioKetThuc, string $lyDo): LichKhoaSan
    {
        // Kiểm tra quyền quản trị / chủ sân và tính hợp lệ của ngày, khung giờ khóa
        $coSo = $san->coSo;
        if (! $coSo || ! ($nguoi->isAdmin() || ($nguoi->isOwner() && $nguoi->coQuyenTrenCoSo($coSo)))) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền khóa sân của cơ sở này.');
        }

        if ($ngay < now()->toDateString()) {
            throw new LichKhoaKhongHopLeException('Không thể khóa sân cho ngày đã qua.');
        }

        $caNgay = $gioBatDau === null && $gioKetThuc === null;
        if (! $caNgay) {
            $this->kiemTraGio($gioBatDau, $gioKetThuc);
            $gioBatDau = substr($gioBatDau, 0, 5).':00';
            $gioKetThuc = substr($gioKetThuc, 0, 5).':00';
        }

        // Khởi tạo sẵn dòng ổ khóa lịch sân ngoài transaction để tránh deadlock với luồng đặt sân
        DB::table('lich_san_ngay')->insertOrIgnore(['ma_san' => $san->ma_san, 'ngay' => $ngay]);

        // Khóa dòng sân-ngày, kiểm tra đơn trùng giờ và lưu lịch khóa mới
        return DB::transaction(function () use ($san, $ngay, $gioBatDau, $gioKetThuc, $lyDo, $caNgay) {
            DB::table('lich_san_ngay')->where('ma_san', $san->ma_san)->where('ngay', $ngay)->lockForUpdate()->first();

            $biAnhHuong = $this->donBiAnhHuong($san, $ngay, $caNgay ? null : $gioBatDau, $caNgay ? null : $gioKetThuc);
            if ($biAnhHuong !== []) {
                throw new LichKhoaKhongHopLeException(
                    'Đã có khách đặt trong khoảng này, hãy liên hệ khách hủy hoặc đổi sân trước: '.implode('; ', $biAnhHuong).'.'
                );
            }

            try {
                return LichKhoaSan::create([
                    'ma_san' => $san->ma_san,
                    'ngay' => $ngay,
                    'gio_bat_dau' => $gioBatDau,
                    'gio_ket_thuc' => $gioKetThuc,
                    'ly_do' => $lyDo,
                ]);
            } catch (QueryException $e) {
                // Bắt lỗi từ trigger chống chồng lấn lịch khóa trong cơ sở dữ liệu
                if ((int) ($e->errorInfo[1] ?? 0) === 1644) {
                    throw new LichKhoaKhongHopLeException('Sân đã có lịch khóa khác chồng lên khoảng thời gian này.', 0, $e);
                }

                throw $e;
            }
        });
    }

    /**
     * Tìm các lượt đặt còn hiệu lực chồng với khoảng thời gian dự kiến khóa.
     *
     * @return array<int, string>
     */
    public function donBiAnhHuong(San $san, string $ngay, ?string $gioBatDau, ?string $gioKetThuc): array
    {
        return DB::table('chi_tiet_dat_san as ct')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'ct.ma_don_dat')
            ->where('ct.ma_san', $san->ma_san)
            ->whereDate('ct.ngay_choi', $ngay)
            ->whereIn('ct.trang_thai', DatSanService::TRANG_THAI_CHIEM_SAN)
            ->where(function ($q) {
                $q->where('ct.trang_thai', '<>', 'GIU_CHO')->orWhere('d.thoi_gian_het_han_giu_cho', '>', now());
            })
            ->when($gioBatDau !== null, fn ($q) => $q->where('ct.gio_bat_dau', '<', $gioKetThuc)->where('ct.gio_ket_thuc', '>', $gioBatDau))
            ->orderBy('ct.gio_bat_dau')
            ->get(['d.ma_don_code', 'ct.gio_bat_dau', 'ct.gio_ket_thuc'])
            ->map(fn ($r) => sprintf('%s (%s–%s)', $r->ma_don_code, substr($r->gio_bat_dau, 0, 5), substr($r->gio_ket_thuc, 0, 5)))
            ->all();
    }

    /** Xóa lịch khóa chưa qua (các lịch khóa trong quá khứ được giữ làm lịch sử). */
    public function xoa(LichKhoaSan $lichKhoa, NguoiDung $nguoi): void
    {
        $coSo = $lichKhoa->san?->coSo;
        if (! $coSo || ! ($nguoi->isAdmin() || ($nguoi->isOwner() && $nguoi->coQuyenTrenCoSo($coSo)))) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền mở khóa sân của cơ sở này.');
        }

        if (Carbon::parse($lichKhoa->ngay)->toDateString() < now()->toDateString()) {
            throw new LichKhoaKhongHopLeException('Lịch khóa đã qua, giữ lại làm lịch sử.');
        }

        $lichKhoa->delete();
    }

    private function kiemTraGio(?string $gioBatDau, ?string $gioKetThuc): void
    {
        $dung = fn (?string $g) => $g !== null && preg_match('/^\d{2}:(00|30)(:00)?$/', $g);

        if (! $dung($gioBatDau) || ! $dung($gioKetThuc)) {
            throw new LichKhoaKhongHopLeException('Giờ khóa phải nhập đủ cả hai và tròn 00 hoặc 30 phút (hoặc để trống cả hai để khóa cả ngày).');
        }

        if (substr($gioKetThuc, 0, 5) <= substr($gioBatDau, 0, 5)) {
            throw new LichKhoaKhongHopLeException('Giờ kết thúc khóa phải sau giờ bắt đầu.');
        }
    }
}
