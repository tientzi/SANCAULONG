<?php

namespace App\Services\DatSan;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tự động giải phóng các đơn giữ chỗ đã quá hạn sang trạng thái hết hạn
 * để trả lại lịch sân và hoàn lại lượt dùng mã khuyến mãi.
 */
class GiaiPhongGiuChoService
{
    private const CACHE_KEY = 'giai_phong_giu_cho_last_check';

    private const THROTTLE_SECONDS = 20;

    public function __construct(private KhuyenMaiService $khuyenMaiService) {}

    /** Quét và chuyển các đơn giữ chỗ quá hạn sang HET_HAN (có giới hạn tần suất bằng cache). */
    public function giaiPhongNeuCan(bool $batBuoc = false): int
    {
        // Giới hạn tần suất quét trên luồng web để tránh truy vấn lặp liên tục
        if (! $batBuoc && ! app()->runningUnitTests()) {
            if (Cache::has(self::CACHE_KEY)) {
                return 0;
            }
            Cache::put(self::CACHE_KEY, 1, now()->addSeconds(self::THROTTLE_SECONDS));
        }

        // Tìm danh sách đơn giữ chỗ đã quá thời hạn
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

        // Cập nhật trạng thái hết hạn bằng stored procedure (hoặc cập nhật trực tiếp nếu đang trong transaction)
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

        // Đồng bộ trả lại lượt sử dụng cho các mã khuyến mãi liên quan
        foreach ($maKhuyenMais as $maKm) {
            $this->khuyenMaiService->dongBoLuotDung((int) $maKm);
        }

        return count($maDons);
    }
}
