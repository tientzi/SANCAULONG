<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\LichKhoaKhongHopLeException;
use App\Models\LichKhoaSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\San;
use App\Services\NhatKyService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Khóa sân để bảo trì / tổ chức sự kiện (cả ngày hoặc một khoảng giờ).
 *
 * Dùng CHUNG ổ khóa lich_san_ngay (ma_san, ngay) với DatSanService: trong lúc tạo lịch khóa,
 * không ai đặt chen được vào sân đó ngày đó, và ngược lại.
 * Nếu đã có khách đặt (giữ chỗ còn hạn / đã đặt / đã nhận sân) trong khoảng muốn khóa thì CHẶN
 * và liệt kê các đơn bị ảnh hưởng, để chủ sân liên hệ khách hủy hoặc chuyển trước.
 */
class LichKhoaSanService
{
    /**
     * @param  string|null  $gioBatDau  null cùng $gioKetThuc = khóa cả ngày
     *
     * @throws LichKhoaKhongHopLeException
     * @throws KhongCoQuyenDatSanException
     */
    public function khoa(San $san, NguoiDung $nguoi, string $ngay, ?string $gioBatDau, ?string $gioKetThuc, string $lyDo): LichKhoaSan
    {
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

        // Ổ khóa dùng chung với luồng đặt sân (tạo trước, ngoài transaction - xem bẫy #11).
        DB::table('lich_san_ngay')->insertOrIgnore(['ma_san' => $san->ma_san, 'ngay' => $ngay]);

        return DB::transaction(function () use ($san, $nguoi, $coSo, $ngay, $gioBatDau, $gioKetThuc, $lyDo, $caNgay) {
            DB::table('lich_san_ngay')->where('ma_san', $san->ma_san)->where('ngay', $ngay)->lockForUpdate()->first();

            $biAnhHuong = $this->donBiAnhHuong($san, $ngay, $caNgay ? null : $gioBatDau, $caNgay ? null : $gioKetThuc);
            if ($biAnhHuong !== []) {
                throw new LichKhoaKhongHopLeException(
                    'Đã có khách đặt trong khoảng này, hãy liên hệ khách hủy hoặc đổi sân trước: '.implode('; ', $biAnhHuong).'.'
                );
            }

            try {
                $lichKhoa = LichKhoaSan::create([
                    'ma_san' => $san->ma_san,
                    'ngay' => $ngay,
                    'gio_bat_dau' => $gioBatDau,
                    'gio_ket_thuc' => $gioKetThuc,
                    'ly_do' => $lyDo,
                ]);

                $khung = $caNgay ? 'cả ngày' : substr($gioBatDau, 0, 5).'–'.substr($gioKetThuc, 0, 5);
                app(NhatKyService::class)->ghi(
                    hanhDong: NhatKyKiemToan::SAN_KHOA,
                    doiTuongLoai: 'lich_khoa_san',
                    doiTuongId: (int) $lichKhoa->ma_lich_khoa,
                    moTa: sprintf('Khóa %s ngày %s (%s). Lý do: %s', $san->ten_san, Carbon::parse($ngay)->format('d/m/Y'), $khung, $lyDo),
                    nguoiThucHien: $nguoi,
                    maCoSo: (int) $coSo->ma_co_so,
                    duLieuMoi: ['ma_san' => $san->ma_san, 'ngay' => $ngay, 'gio_bat_dau' => $gioBatDau, 'gio_ket_thuc' => $gioKetThuc, 'ly_do' => $lyDo],
                );

                return $lichKhoa;
            } catch (QueryException $e) {
                // Trigger trg_lich_khoa_no_overlap_ins: SIGNAL 45000 (mã lỗi 1644)
                if ((int) ($e->errorInfo[1] ?? 0) === 1644) {
                    throw new LichKhoaKhongHopLeException('Sân đã có lịch khóa khác chồng lên khoảng thời gian này.', 0, $e);
                }

                throw $e;
            }
        });
    }

    /**
     * Các lượt đặt còn hiệu lực chồng với khoảng muốn khóa (null = cả ngày).
     * Giữ chỗ GIU_CHO đã quá hạn được bỏ qua (giống DatSanService).
     *
     * @return array<int, string> mô tả "MÃ ĐƠN (HH:MM–HH:MM)"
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

    /** Chỉ xóa lịch khóa chưa qua (lịch đã qua giữ lại làm lịch sử). */
    public function xoa(LichKhoaSan $lichKhoa, NguoiDung $nguoi): void
    {
        $coSo = $lichKhoa->san?->coSo;
        if (! $coSo || ! ($nguoi->isAdmin() || ($nguoi->isOwner() && $nguoi->coQuyenTrenCoSo($coSo)))) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền mở khóa sân của cơ sở này.');
        }

        if (Carbon::parse($lichKhoa->ngay)->toDateString() < now()->toDateString()) {
            throw new LichKhoaKhongHopLeException('Lịch khóa đã qua, giữ lại làm lịch sử.');
        }

        $duLieuCu = [
            'ma_san' => $lichKhoa->ma_san,
            'ngay' => Carbon::parse($lichKhoa->ngay)->toDateString(),
            'gio_bat_dau' => $lichKhoa->gio_bat_dau,
            'gio_ket_thuc' => $lichKhoa->gio_ket_thuc,
            'ly_do' => $lichKhoa->ly_do,
        ];
        $maLichKhoa = (int) $lichKhoa->ma_lich_khoa;
        $tenSan = $lichKhoa->san?->ten_san ?? ('Sân #'.$lichKhoa->ma_san);

        $lichKhoa->delete();

        app(NhatKyService::class)->ghi(
            hanhDong: NhatKyKiemToan::SAN_MO_KHOA,
            doiTuongLoai: 'lich_khoa_san',
            doiTuongId: $maLichKhoa,
            moTa: sprintf('Mở khóa %s ngày %s.', $tenSan, Carbon::parse($duLieuCu['ngay'])->format('d/m/Y')),
            nguoiThucHien: $nguoi,
            maCoSo: (int) $coSo->ma_co_so,
            duLieuCu: $duLieuCu,
        );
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
