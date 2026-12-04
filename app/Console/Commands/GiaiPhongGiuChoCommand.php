<?php

namespace App\Console\Commands;

use App\Services\ChamSoc\DanhSachChoService;
use App\Services\ChamSoc\NhacLichService;
use App\Services\DatSan\KhuyenMaiService;
use App\Services\DatSan\LichCoDinhService;
use App\Services\DatSan\ThanhVienService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Chạy mỗi phút (routes/console.php): trả sân cho các đơn GIU_CHO đã quá hạn mà chưa trả tiền.
 *
 * - Gọi sp_giai_phong_giu_cho_het_han ĐỨNG RIÊNG, không bọc DB::transaction (procedure tự commit, bẫy #1).
 * - Procedure chỉ đổi trạng thái đơn / chi tiết sang HET_HAN, không đụng thanh_toan.
 *   Đơn đã có tiền cọc là DA_XAC_NHAN nên không bao giờ bị procedure này cho hết hạn.
 * - Sau đó trả lại lượt khuyến mãi cho các mã mà đơn hết hạn đã dùng.
 */
class GiaiPhongGiuChoCommand extends Command
{
    protected $signature = 'dat-san:giai-phong-giu-cho';

    protected $description = 'Chuyển các đơn giữ chỗ quá hạn sang HET_HAN và trả lại lượt khuyến mãi';

    public function handle(
        KhuyenMaiService $khuyenMaiService,
        ThanhVienService $thanhVienService,
        LichCoDinhService $lichCoDinhService,
        DanhSachChoService $danhSachChoService,
        NhacLichService $nhacLichService,
    ): int {
        // Ghi nhận các đơn sắp bị hết hạn (để biết mã khuyến mãi nào cần trả lượt).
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

        DB::statement('CALL sp_giai_phong_giu_cho_het_han()');

        foreach ($maKhuyenMais as $maKhuyenMai) {
            $khuyenMaiService->dongBoLuotDung((int) $maKhuyenMai);
        }

        // Gói thành viên quá hạn => HET_HAN (giá thành viên vốn đã chỉ áp trong tu_ngay..den_ngay)
        $soGoi = $thanhVienService->chuyenHetHan();

        // Lịch cố định: đồng bộ trạng thái theo đơn tháng, tạo đơn tháng sau khi còn ≤ 7 ngày.
        $lichCoDinh = $lichCoDinhService->chayDinhKy();

        // Danh sách chờ & nhắc lịch (trước giờ chơi 30 phút, nhắc chốt hóa đơn khi hết giờ)
        $cho = $danhSachChoService->kiemTraVaThongBao();
        $nhac = $nhacLichService->chayDinhKy();

        $this->info("Đã giải phóng khoảng {$soDon} đơn giữ chỗ, {$soGoi} gói TV, gia hạn {$lichCoDinh['giaHan']} lịch cố định, báo {$cho['daBao']} danh sách chờ, nhắc {$nhac['nhacTruocGio']} giờ chơi & {$nhac['nhacChot']} chốt đơn.");

        return self::SUCCESS;
    }
}
