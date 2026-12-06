<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use App\Services\DoanhThuService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Quản lý báo cáo doanh thu thực nhận và tỷ lệ lấp đầy sân theo khoảng thời gian.
 */
class BaoCaoDoanhThuController extends Controller
{
    /** Giới hạn số ngày tối đa cho mỗi lần truy vấn báo cáo. */
    private const SO_NGAY_TOI_DA = 366;

    /** Hiển thị trang báo cáo doanh thu và tỷ lệ lấp đầy. */
    public function index(Request $request, DoanhThuService $doanhThu): View
    {
        [$baoCao, $danhSachCoSo, $maCoSoChon, $tu, $den] = $this->chuanBiDuLieu($request, $doanhThu);

        return view('quan-tri.bao-cao-doanh-thu.index', compact('baoCao', 'danhSachCoSo', 'maCoSoChon', 'tu', 'den'));
    }

    /**
     * Xác thực bộ lọc và tổng hợp số liệu doanh thu theo phạm vi cơ sở.
     *
     * @return array{0: array<string, mixed>, 1: Collection, 2: int, 3: Carbon, 4: Carbon}
     */
    private function chuanBiDuLieu(Request $request, DoanhThuService $doanhThu): array
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Kiểm tra dữ liệu bộ lọc thời gian và cơ sở
        $request->validate([
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'ma_co_so' => ['nullable', 'integer'],
        ], [
            'den_ngay.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        // Chuẩn hóa khoảng ngày và giới hạn tối đa 366 ngày
        $tu = Carbon::parse($request->input('tu_ngay', now()->startOfMonth()->toDateString()))->startOfDay();
        $den = Carbon::parse($request->input('den_ngay', now()->toDateString()))->endOfDay();
        if ($tu->diffInDays($den) > self::SO_NGAY_TOI_DA) {
            $tu = $den->copy()->subDays(self::SO_NGAY_TOI_DA)->startOfDay();
        }

        // Xác định phạm vi cơ sở được phép thống kê theo vai trò
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $maCoSoChon = (int) $request->input('ma_co_so');

        $coSoDuocChon = $danhSachCoSo->firstWhere('ma_co_so', $maCoSoChon);
        $phamVi = $coSoDuocChon
            ? $maCoSoChon
            : ($user->isAdmin() ? null : $danhSachCoSo->pluck('ma_co_so')->all());

        // Tổng hợp các chỉ số doanh thu, đơn đặt và tỷ lệ lấp đầy
        $baoCao = [
            'tongDaThu' => $doanhThu->tongDaThu($tu, $den, $phamVi),
            'theoPhuongThuc' => $doanhThu->doanhThuTheoPhuongThuc($tu, $den, $phamVi),
            'theoNgay' => $doanhThu->doanhThuTheoNgay($tu, $den, $phamVi),
            'tienGiuCoc' => $doanhThu->tongTienGiuCoc($tu, $den, $phamVi),
            'soDon' => $doanhThu->soDonTheoTrangThai($tu, $den, $phamVi),
            'lapDay' => $doanhThu->tyLeLapDay($tu, $den, $phamVi),
        ];

        return [$baoCao, $danhSachCoSo, $maCoSoChon, $tu, $den];
    }
}
