<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Doanh thu đặt sân = TIỀN THỰC NHẬN (thanh_toan.trang_thai = DA_THANH_TOAN), theo thời điểm nhận tiền,
 * CHỈ của đơn còn hiệu lực (không phải DA_HUY / HET_HAN).
 *
 * Không bao giờ tính từ don_dat_san.tong_thanh_toan, vì vậy:
 *   - Đơn giữ chỗ rồi hết hạn (chưa trả đồng nào) => không góp vào doanh thu.
 *   - Đơn đã đặt cọc rồi bị hủy => tiền đã thu là tiền PHẢI HOÀN cho khách, không tính doanh thu;
 *     xem tongPhaiHoan() và bảng hoan_tien. NGOẠI TRỪ phần tiền cọc sân giữ lại
 *     (khách hủy sau khi cọc / không đến: don_dat_san.tien_giu_lai) được tính doanh thu
 *     tại thời điểm giữ cọc (thoi_gian_giu_lai), xem tongTienGiuCoc().
 * Lưu ý: khi một đơn bị hủy, doanh thu các kỳ trước có tiền của đơn đó sẽ giảm tương ứng.
 *
 * Tham số $maCoSo: null = mọi cơ sở, int = một cơ sở, mảng = nhiều cơ sở (vd các cơ sở của một chủ sân).
 */
class DoanhThuService
{
    public const TRANG_THAI_KHONG_TINH = ['DA_HUY', 'HET_HAN'];

    /** Trạng thái chi tiết được tính là "sân có người chơi" khi tính tỷ lệ lấp đầy. */
    public const TRANG_THAI_LAP_DAY = ['DA_DAT', 'DA_NHAN_SAN', 'HOAN_THANH'];

    /**
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongDaThu(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): float
    {
        $daThu = (float) $this->truyVanDaThu($tu, $den, $maCoSo)->sum('tt.so_tien');

        // Trừ các khoản hoàn tiền trả dư (vd sau khi đổi lịch sang giờ rẻ hơn) trên đơn còn hiệu lực
        $hoanTrenDonHieuLuc = DB::table('hoan_tien as tt')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'tt.ma_don_dat')
            ->whereNotIn('d.trang_thai', self::TRANG_THAI_KHONG_TINH)
            ->whereBetween('tt.thoi_gian_hoan', [$tu, $den]);
        $this->locTheoCoSo($hoanTrenDonHieuLuc, $maCoSo);

        return round(max($daThu - (float) $hoanTrenDonHieuLuc->sum('tt.so_tien'), 0) + $this->tongTienGiuCoc($tu, $den, $maCoSo), 2);
    }

    /**
     * Tiền cọc sân giữ lại của đơn bị hủy (khách hủy sau khi cọc / khách không đến), theo thời điểm giữ cọc.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongTienGiuCoc(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): float
    {
        return round((float) $this->truyVanGiuCoc($tu, $den, $maCoSo)->sum('d.tien_giu_lai'), 2);
    }

    /**
     * Doanh thu từng ngày trong khoảng (ngày không có tiền vẫn có mặt với 0).
     *
     * @param  int|array<int, int>|null  $maCoSo
     * @return array<string, float> 'Y-m-d' => số tiền
     */
    public function doanhThuTheoNgay(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): array
    {
        $theoNgay = $this->truyVanDaThu($tu, $den, $maCoSo)
            ->selectRaw('DATE(tt.thoi_gian_thanh_toan) as ngay, SUM(tt.so_tien) as tong')
            ->groupByRaw('DATE(tt.thoi_gian_thanh_toan)')
            ->pluck('tong', 'ngay');

        $giuCocTheoNgay = $this->truyVanGiuCoc($tu, $den, $maCoSo)
            ->selectRaw('DATE(d.thoi_gian_giu_lai) as ngay, SUM(d.tien_giu_lai) as tong')
            ->groupByRaw('DATE(d.thoi_gian_giu_lai)')
            ->pluck('tong', 'ngay');

        $ketQua = [];
        for ($d = Carbon::parse($tu)->startOfDay(); $d->lte($den); $d->addDay()) {
            $ngay = $d->toDateString();
            $ketQua[$ngay] = round((float) ($theoNgay[$ngay] ?? 0) + (float) ($giuCocTheoNgay[$ngay] ?? 0), 2);
        }

        return $ketQua;
    }

    /**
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
     * Phí gói thành viên đã thu (thanh_toan gắn với dang_ky_thanh_vien), theo thời điểm nhận tiền.
     * Tách riêng khỏi doanh thu đặt sân.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongPhiThanhVien(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): float
    {
        $maCoSos = $this->danhSachCoSo($maCoSo);

        return round((float) DB::table('thanh_toan as tt')
            ->join('dang_ky_thanh_vien as dk', 'dk.ma_dang_ky', '=', 'tt.ma_dang_ky_thanh_vien')
            ->join('goi_thanh_vien as g', 'g.ma_goi', '=', 'dk.ma_goi')
            ->where('tt.trang_thai', 'DA_THANH_TOAN')
            ->where('dk.trang_thai', '<>', 'DA_HUY')
            ->whereBetween('tt.thoi_gian_thanh_toan', [$tu, $den])
            ->when($maCoSos !== null, fn ($q) => $q->whereIn('g.ma_co_so', $maCoSos))
            ->sum('tt.so_tien'), 2);
    }

    /**
     * Doanh thu bán lẻ POS đã thu (thanh_toan gắn với don_ban_hang), theo thời điểm nhận tiền.
     * Tách riêng khỏi doanh thu đặt sân (hàng POS gộp vào đơn sân nằm trong doanh thu đặt sân khi thu tiền đơn).
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongDoanhThuPos(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): float
    {
        $maCoSos = $this->danhSachCoSo($maCoSo);

        return round((float) DB::table('thanh_toan as tt')
            ->join('don_ban_hang as db', 'db.ma_don_ban', '=', 'tt.ma_don_ban')
            ->where('tt.trang_thai', 'DA_THANH_TOAN')
            ->where('db.trang_thai', '<>', 'DA_HUY')
            ->whereBetween('tt.thoi_gian_thanh_toan', [$tu, $den])
            ->when($maCoSos !== null, fn ($q) => $q->whereIn('db.ma_co_so', $maCoSos))
            ->sum('tt.so_tien'), 2);
    }

    /**
     * Tổng tiền sân còn nợ khách (đơn hủy / hết hạn: đã thu - đã hoàn), không giới hạn thời gian.
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongPhaiHoan(int|array|null $maCoSo = null): float
    {
        // Đơn hủy / hết hạn: đã thu - tiền cọc sân giữ lại - đã hoàn (từng đơn, không âm)
        $donHuyQuery = DB::table('don_dat_san as d')
            ->whereIn('d.trang_thai', self::TRANG_THAI_KHONG_TINH);
        $this->locDonTheoCoSo($donHuyQuery, $maCoSo);

        $phaiHoanDonHuy = (float) $donHuyQuery
            ->selectRaw("COALESCE(SUM(GREATEST(
                (SELECT COALESCE(SUM(tt.so_tien), 0) FROM thanh_toan tt WHERE tt.ma_don_dat = d.ma_don_dat AND tt.trang_thai = 'DA_THANH_TOAN')
                - d.tien_giu_lai
                - (SELECT COALESCE(SUM(ht.so_tien), 0) FROM hoan_tien ht WHERE ht.ma_don_dat = d.ma_don_dat),
                0
            )), 0) as tong_hoan")
            ->value('tong_hoan');

        // Cộng thêm phần trả dư của đơn còn hiệu lực (vd sau khi đổi lịch sang giờ rẻ hơn)
        $donHieuLucQuery = DB::table('don_dat_san as d')
            ->whereNotIn('d.trang_thai', self::TRANG_THAI_KHONG_TINH);
        $this->locDonTheoCoSo($donHieuLucQuery, $maCoSo);

        $phaiHoanTraDu = (float) $donHieuLucQuery
            ->selectRaw("COALESCE(SUM(GREATEST(
                (SELECT COALESCE(SUM(tt.so_tien), 0) FROM thanh_toan tt WHERE tt.ma_don_dat = d.ma_don_dat AND tt.trang_thai = 'DA_THANH_TOAN')
                - d.tong_thanh_toan
                - (SELECT COALESCE(SUM(ht.so_tien), 0) FROM hoan_tien ht WHERE ht.ma_don_dat = d.ma_don_dat),
                0
            )), 0) as tong_du")
            ->value('tong_du');

        return round($phaiHoanDonHuy + $phaiHoanTraDu, 2);
    }

    /**
     * Tiền đã chuyển trả khách trong khoảng thời gian (theo thoi_gian_hoan).
     *
     * @param  int|array<int, int>|null  $maCoSo
     */
    public function tongDaHoan(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): float
    {
        $query = DB::table('hoan_tien as tt')->whereBetween('tt.thoi_gian_hoan', [$tu, $den]);
        $this->locTheoCoSo($query, $maCoSo);

        return round((float) $query->sum('tt.so_tien'), 2);
    }

    /**
     * Số đơn theo trạng thái, xét các đơn có ít nhất một lượt chơi trong khoảng ngày.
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
     * Tỷ lệ lấp đầy = số phút sân có người đặt (đã xác nhận / nhận sân / hoàn thành)
     * chia số phút sân mở cửa (sân đang HOAT_DONG x giờ mở cửa x số ngày).
     * Kèm tỷ lệ theo từng khung 1 giờ để thấy giờ vàng / giờ thấp điểm.
     *
     * @param  int|array<int, int>|null  $maCoSo
     * @return array{tong: float, theoGio: array<int, float>}
     */
    public function tyLeLapDay(CarbonInterface $tu, CarbonInterface $den, int|array|null $maCoSo = null): array
    {
        $soNgay = (int) Carbon::parse($tu)->startOfDay()->diffInDays(Carbon::parse($den)->startOfDay()) + 1;
        $maCoSos = $this->danhSachCoSo($maCoSo);

        // Phút mở cửa theo từng giờ trong ngày: [giờ => số sân-phút mỗi ngày]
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

        // Dùng foreach (không dùng ->each(fn ...)): arrow function chụp biến theo giá trị nên không cộng dồn được.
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
