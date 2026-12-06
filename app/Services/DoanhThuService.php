<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Thống kê doanh thu thực nhận, số đơn theo trạng thái và tỷ lệ lấp đầy sân.
 * Doanh thu tính từ khoản đã thu của đơn còn hiệu lực cộng tiền cọc giữ lại từ đơn hủy.
 */
class DoanhThuService
{
    public const TRANG_THAI_KHONG_TINH = ['DA_HUY', 'HET_HAN'];

    /** Trạng thái chi tiết được tính là sân đang có người chơi khi đo tỷ lệ lấp đầy. */
    public const TRANG_THAI_LAP_DAY = ['DA_DAT', 'DA_NHAN_SAN', 'HOAN_THANH'];

    /**
     * Tính tổng doanh thu thực thu (bao gồm tiền cọc giữ lại) trong khoảng thời gian.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongDaThu(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): float
    {
        $daThu = (float) $this->truyVanDaThu($tu, $den, $maCoSo)->sum('tt.so_tien');

        return round(max($daThu, 0) + $this->tongTienGiuCoc($tu, $den, $maCoSo), 2);
    }

    /**
     * Tính tổng tiền cọc sân giữ lại từ các đơn bị hủy hoặc khách không đến.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongTienGiuCoc(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): float
    {
        return round((float) $this->truyVanGiuCoc($tu, $den, $maCoSo)->sum('d.tien_giu_lai'), 2);
    }

    /**
     * Thống kê doanh thu theo từng ngày trong khoảng (gán 0 cho ngày không phát sinh).
     *
     * @param  int|array<int, int>|null  $maCoSo
     * @return array<string, float>
     */
    public function doanhThuTheoNgay(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): array
    {
        // Gom doanh thu thực thu và tiền cọc giữ lại theo từng ngày
        $theoNgay = $this->truyVanDaThu($tu, $den, $maCoSo)
            ->selectRaw('DATE(tt.thoi_gian_thanh_toan) as ngay, SUM(tt.so_tien) as tong')
            ->groupByRaw('DATE(tt.thoi_gian_thanh_toan)')
            ->pluck('tong', 'ngay');

        $giuCocTheoNgay = $this->truyVanGiuCoc($tu, $den, $maCoSo)
            ->selectRaw('DATE(d.thoi_gian_giu_lai) as ngay, SUM(d.tien_giu_lai) as tong')
            ->groupByRaw('DATE(d.thoi_gian_giu_lai)')
            ->pluck('tong', 'ngay');

        // Điền đầy đủ chuỗi ngày liên tiếp trong khoảng báo cáo
        $ketQua = [];
        for ($d = Carbon::parse($tu)->startOfDay(); $d->lte($den); $d->addDay()) {
            $ngay = $d->toDateString();
            $ketQua[$ngay] = round((float) ($theoNgay[$ngay] ?? 0) + (float) ($giuCocTheoNgay[$ngay] ?? 0), 2);
        }

        return $ketQua;
    }

    /**
     * Thống kê tổng tiền đã thu tách theo tiền mặt và chuyển khoản.
     *
     * @param  int|array<int, int>|null  $maCoSo
     * @return array{TIEN_MAT: float, CHUYEN_KHOAN: float}
     */
    public function doanhThuTheoPhuongThuc(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): array
    {
        $tong = $this->truyVanDaThu($tu, $den, $maCoSo)
            ->selectRaw('tt.phuong_thuc, SUM(tt.so_tien) as tong')
            ->groupBy('tt.phuong_thuc')
            ->pluck('tong', 'phuong_thuc');

        return [
            'TIEN_MAT' => round((float) ($tong['TIEN_MAT'] ?? 0), 2),
            'CHUYEN_KHOAN' => round((float) ($tong['CHUYEN_KHOAN'] ?? 0), 2),
        ];
    }

    /**
     * Đếm số đơn theo từng trạng thái có lượt chơi nằm trong khoảng ngày.
     *
     * @param  int|array<int, int>|null  $maCoSo
     * @return array<string, int>
     */
    public function soDonTheoTrangThai(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): array
    {
        $maCoSos = $this->danhSachCoSo($maCoSo);

        return DB::table('don_dat_san as d')
            ->whereExists(function ($q) use ($tu, $den, $maCoSos) {
                $q->select(DB::raw(1))
                    ->from('chi_tiet_dat_san as ct')
                    ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
                    ->whereColumn('ct.ma_don_dat', 'd.ma_don_dat')
                    ->whereBetween('ct.ngay_choi', [$tu->toDateString(), $den->toDateString()])
                    ->when($maCoSos !== null, fn ($q2) => $q2->whereIn('s.ma_co_so', $maCoSos));
            })
            ->selectRaw('d.trang_thai, COUNT(*) as so')
            ->groupBy('d.trang_thai')
            ->pluck('so', 'trang_thai')
            ->map(fn ($so) => (int) $so)
            ->all();
    }

    /**
     * Tính tỷ lệ lấp đầy sân tổng thể và phân bổ theo từng khung 1 giờ.
     *
     * @param  int|array<int, int>|null  $maCoSo
     * @return array{tong: float, theoGio: array<int, float>}
     */
    public function tyLeLapDay(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): array
    {
        $soNgay = (int) Carbon::parse($tu)->startOfDay()->diffInDays(Carbon::parse($den)->startOfDay()) + 1;
        $maCoSos = $this->danhSachCoSo($maCoSo);

        // Tính tổng số phút mở cửa của các sân đang hoạt động theo từng giờ
        $moCuaTheoGio = array_fill(0, 24, 0);
        $coSos = DB::table('co_so_san as cs')
            ->when($maCoSos !== null, fn ($q) => $q->whereIn('cs.ma_co_so', $maCoSos))
            ->get(['cs.ma_co_so', 'cs.gio_mo_cua', 'cs.gio_dong_cua']);
        $soSan = DB::table('san')->where('trang_thai', 'HOAT_DONG')
            ->whereIn('ma_co_so', $coSos->pluck('ma_co_so'))
            ->selectRaw('ma_co_so, COUNT(*) as so')->groupBy('ma_co_so')->pluck('so', 'ma_co_so');

        foreach ($coSos as $cs) {
            $this->congPhutTheoGio($moCuaTheoGio, $this->phut($cs->gio_mo_cua), $this->phut($cs->gio_dong_cua), (int) ($soSan[$cs->ma_co_so] ?? 0));
        }

        // Tính tổng số phút sân đã được đặt theo từng khung giờ
        $daDatTheoGio = array_fill(0, 24, 0);
        $chiTiets = DB::table('chi_tiet_dat_san as ct')
            ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
            ->whereIn('ct.trang_thai', self::TRANG_THAI_LAP_DAY)
            ->whereBetween('ct.ngay_choi', [$tu->toDateString(), $den->toDateString()])
            ->when($maCoSos !== null, fn ($q) => $q->whereIn('s.ma_co_so', $maCoSos))
            ->get(['ct.gio_bat_dau', 'ct.gio_ket_thuc']);

        foreach ($chiTiets as $ct) {
            $this->congPhutTheoGio($daDatTheoGio, $this->phut($ct->gio_bat_dau), $this->phut($ct->gio_ket_thuc), 1);
        }

        // Tính phần trăm lấp đầy cho từng giờ và toàn kỳ
        $theoGio = [];
        foreach ($moCuaTheoGio as $gio => $phutMo) {
            if ($phutMo > 0) {
                $theoGio[$gio] = round($daDatTheoGio[$gio] / ($phutMo * $soNgay) * 100, 1);
            }
        }

        $tongMo = array_sum($moCuaTheoGio) * $soNgay;

        return [
            'tong' => $tongMo > 0 ? round(array_sum($daDatTheoGio) / $tongMo * 100, 1) : 0.0,
            'theoGio' => $theoGio,
        ];
    }

    /**
     * Tạo truy vấn các khoản đã thanh toán của đơn còn hiệu lực.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    private function truyVanDaThu(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo): Builder
    {
        $query = DB::table('thanh_toan as tt')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'tt.ma_don_dat')
            ->where('tt.trang_thai', 'DA_THANH_TOAN')
            ->whereNotIn('d.trang_thai', self::TRANG_THAI_KHONG_TINH)
            ->whereBetween('tt.thoi_gian_thanh_toan', [$tu, $den]);

        $this->locTheoCoSo($query, $maCoSo);

        return $query;
    }

    /**
     * Tạo truy vấn các khoản tiền cọc sân giữ lại trong khoảng thời gian.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    private function truyVanGiuCoc(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo): Builder
    {
        $query = DB::table('don_dat_san as d')
            ->where('d.tien_giu_lai', '>', 0)
            ->whereBetween('d.thoi_gian_giu_lai', [$tu, $den]);
        $this->locDonTheoCoSo($query, $maCoSo);

        return $query;
    }

    /**
     * Lọc truy vấn trên bảng don_dat_san (alias d) theo cơ sở của đơn.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    private function locDonTheoCoSo(Builder $query, int|array|null $maCoSo): void
    {
        $maCoSos = $this->danhSachCoSo($maCoSo);
        if ($maCoSos === null) {
            return;
        }

        $query->whereExists(function ($q) use ($maCoSos) {
            $q->selectRaw('1')
                ->from('chi_tiet_dat_san as ct')
                ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
                ->whereColumn('ct.ma_don_dat', 'd.ma_don_dat')
                ->whereIn('s.ma_co_so', $maCoSos);
        });
    }

    /**
     * Lọc bảng có cột tt.ma_don_dat theo cơ sở của đơn.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    private function locTheoCoSo(Builder $query, int|array|null $maCoSo): void
    {
        $maCoSos = $this->danhSachCoSo($maCoSo);
        if ($maCoSos === null) {
            return;
        }

        $query->whereExists(function ($q) use ($maCoSos) {
            $q->select(DB::raw(1))
                ->from('chi_tiet_dat_san as ct')
                ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
                ->whereColumn('ct.ma_don_dat', 'tt.ma_don_dat')
                ->whereIn('s.ma_co_so', $maCoSos);
        });
    }

    /**
     * @param  int|array<int, int>|null  $maCoSo
     * @return array<int, int>|null
     */
    private function danhSachCoSo(int|array|null $maCoSo): ?array
    {
        return $maCoSo === null ? null : array_values((array) $maCoSo);
    }

    /** Cộng số phút của khoảng [tu, den) vào từng ô giờ, nhân hệ số $heSo. */
    private function congPhutTheoGio(array &$theoGio, int $tu, int $den, int $heSo): void
    {
        for ($gio = intdiv($tu, 60); $gio < 24 && $gio * 60 < $den; $gio++) {
            $phut = min($den, ($gio + 1) * 60) - max($tu, $gio * 60);
            if ($phut > 0) {
                $theoGio[$gio] += $phut * $heSo;
            }
        }
    }

    private function phut(string $gio): int
    {
        [$h, $m] = array_map('intval', explode(':', $gio));

        return $h * 60 + $m;
    }
}
