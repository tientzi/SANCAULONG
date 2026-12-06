<?php

namespace App\Console\Commands;

use App\Services\ChamSoc\NhacLichService;
use App\Services\DatSan\KhuyenMaiService;
use App\Services\DatSan\LichCoDinhService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Lệnh chạy định kỳ mỗi phút để giải phóng đơn giữ chỗ quá hạn, đồng bộ khuyến mãi, lịch cố định và nhắc lịch.
 */
class GiaiPhongGiuChoCommand extends Command
{
    protected $signature = 'dat-san:giai-phong-giu-cho';

    protected $description = 'Chuyển các đơn giữ chỗ quá hạn sang HET_HAN và trả lại lượt khuyến mãi';

    /**
     * Thực thi chuỗi tác vụ định kỳ: hủy giữ chỗ quá hạn, cập nhật lịch cố định và gửi thông báo nhắc lịch.
     */
    public function handle(
        KhuyenMaiService $khuyenMaiService,
        LichCoDinhService $lichCoDinhService,
        NhacLichService $nhacLichService,
    ): int {
        // Lấy danh sách mã khuyến mãi và đếm số đơn giữ chỗ đã quá hạn
        $maKhuyenMais = DB::table('don_dat_san')
            ->where('trang_thai', 'GIU_CHO')
            ->where('thoi_gian_het_han_giu_cho', '<=', now())
            ->whereNotNull('ma_khuyen_mai')
            ->distinct()
            ->pluck('ma_khuyen_mai');

        $soDon = DB::table('don_dat_san')
            ->where('trang_thai', 'GIU_CHO')
            ->where('thoi_gian_het_han_giu_cho', '<=', now())
            ->count();

        // Gọi stored procedure chuyển đơn quá hạn sang HET_HAN (tự commit riêng, không bọc transaction)
        DB::statement('CALL sp_giai_phong_giu_cho_het_han()');

        // Đồng bộ lại lượt dùng cho các mã khuyến mãi thuộc đơn vừa hết hạn
        foreach ($maKhuyenMais as $maKhuyenMai) {
            $khuyenMaiService->dongBoLuotDung((int) $maKhuyenMai);
        }

        // Đồng bộ trạng thái và tự động tạo đơn gia hạn cho lịch cố định
        $lichCoDinh = $lichCoDinhService->chayDinhKy();

        // Gửi thông báo nhắc lịch trước giờ chơi và nhắc chốt hóa đơn
        $nhac = $nhacLichService->chayDinhKy();

        $this->info("Đã giải phóng khoảng {$soDon} đơn giữ chỗ, gia hạn {$lichCoDinh['giaHan']} lịch cố định, nhắc {$nhac['nhacTruocGio']} giờ chơi & {$nhac['nhacChot']} chốt đơn.");

        return self::SUCCESS;
    }
}
