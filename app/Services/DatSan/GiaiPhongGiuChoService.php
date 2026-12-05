<?php

namespace App\Services\DatSan;

use App\Services\Kho\PosService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tự động giải phóng các đơn GIU_CHO đã quá hạn ngay trong luồng web
 * (giải quyết trường hợp môi trường không có cronjob chạy mỗi phút như Render Free).
 * Đơn quá hạn sẽ tự chuyển sang HET_HAN và trả lại sân ngay lập tức mà không cần Admin hủy tay.
 */
class GiaiPhongGiuChoService
{
    private const CACHE_KEY = 'giai_phong_giu_cho_last_check';

    private const THROTTLE_SECONDS = 20;

    public function __construct(private KhuyenMaiService $khuyenMaiService) {}

    public function giaiPhongNeuCan(bool $batBuoc = false): int
    {
        if (! $batBuoc && ! app()->runningUnitTests()) {
            if (Cache::has(self::CACHE_KEY)) {
                return 0;
            }
            Cache::put(self::CACHE_KEY, 1, now()->addSeconds(self::THROTTLE_SECONDS));
        }

        $donQuaHans = DB::table('don_dat_san')
            ->where('trang_thai', 'GIU_CHO')
            ->whereNotNull('thoi_gian_het_han_giu_cho')
            ->where('thoi_gian_het_han_giu_cho', '<=', now())
            ->get(['ma_don_dat', 'ma_khuyen_mai']);

        if ($donQuaHans->isEmpty()) {
            return 0;
        }

        $maDons = $donQuaHans->pluck('ma_don_dat')->all();
        $maKhuyenMais = $donQuaHans->pluck('ma_khuyen_mai')->filter()->unique()->all();

        // Tránh gọi stored procedure có COMMIT bên trong transaction của PHPUnit (DatabaseTransactions)
        if (DB::transactionLevel() === 0) {
            DB::statement('CALL sp_giai_phong_giu_cho_het_han()');
        } else {
            DB::table('chi_tiet_dat_san')
                ->whereIn('ma_don_dat', $maDons)
                ->where('trang_thai', 'GIU_CHO')
                ->update(['trang_thai' => 'HET_HAN']);

            DB::table('don_dat_san')
                ->whereIn('ma_don_dat', $maDons)
                ->where('trang_thai', 'GIU_CHO')
                ->update(['trang_thai' => 'HET_HAN']);
        }

        foreach ($maKhuyenMais as $maKm) {
            $this->khuyenMaiService->dongBoLuotDung((int) $maKm);
        }

        app(PosService::class)->traKhoHangGopCuaDonDaKetThuc($maDons);

        return count($maDons);
    }
}
