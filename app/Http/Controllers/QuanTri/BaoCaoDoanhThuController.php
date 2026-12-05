<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use App\Services\DoanhThuService;
use App\Services\XuatFileService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Báo cáo doanh thu & tỷ lệ lấp đầy (ADMIN: mọi cơ sở, OWNER: cơ sở mình sở hữu).
 * Mọi con số tiền lấy từ DoanhThuService (chỉ tiền thực nhận, không tính đơn hủy / hết hạn).
 */
class BaoCaoDoanhThuController extends Controller
{
    /** Giới hạn độ dài khoảng thời gian để truy vấn không quá nặng. */
    private const SO_NGAY_TOI_DA = 366;

    public function index(Request $request, DoanhThuService $doanhThu): View
    {
        [$baoCao, $danhSachCoSo, $maCoSoChon, $tu, $den] = $this->chuanBiDuLieu($request, $doanhThu);

        return view('quan-tri.bao-cao-doanh-thu.index', compact('baoCao', 'danhSachCoSo', 'maCoSoChon', 'tu', 'den'));
    }

    public function xuat(Request $request, string $dinhDang, DoanhThuService $doanhThu, XuatFileService $xuatFile): Response
    {
        [$baoCao, $danhSachCoSo, $maCoSoChon, $tu, $den, $tenPhamVi] = $this->chuanBiDuLieu($request, $doanhThu);

        return match (strtolower($dinhDang)) {
            'pdf' => $xuatFile->xuatBaoCaoPdf($baoCao, $tu, $den, $tenPhamVi),
            'xlsx' => $xuatFile->xuatBaoCaoXlsx($baoCao, $tu, $den, $tenPhamVi),
            'csv' => $xuatFile->xuatBaoCaoCsv($baoCao, $tu, $den, $tenPhamVi),
            default => abort(404),
        };
    }

    /** @return array{0: array<string, mixed>, 1: Collection, 2: int, 3: Carbon, 4: Carbon, 5: string} */
    private function chuanBiDuLieu(Request $request, DoanhThuService $doanhThu): array
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $request->validate([
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'ma_co_so' => ['nullable', 'integer'],
        ], [
            'den_ngay.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        $tu = Carbon::parse($request->input('tu_ngay', now()->startOfMonth()->toDateString()))->startOfDay();
        $den = Carbon::parse($request->input('den_ngay', now()->toDateString()))->endOfDay();
        if ($tu->diffInDays($den) > self::SO_NGAY_TOI_DA) {
            $tu = $den->copy()->subDays(self::SO_NGAY_TOI_DA)->startOfDay();
        }

        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $maCoSoChon = (int) $request->input('ma_co_so');

        // ADMIN không chọn cơ sở => toàn hệ thống (null); OWNER => các cơ sở của mình.
        $coSoDuocChon = $danhSachCoSo->firstWhere('ma_co_so', $maCoSoChon);
        $phamVi = $coSoDuocChon
            ? $maCoSoChon
            : ($user->isAdmin() ? null : $danhSachCoSo->pluck('ma_co_so')->all());
        $tenPhamVi = $coSoDuocChon
            ? $coSoDuocChon->ten_co_so
            : ($user->isAdmin() ? 'Toàn hệ thống' : 'Tất cả cơ sở của tôi');

        $baoCao = [
            'tongDaThu' => $doanhThu->tongDaThu($tu, $den, $phamVi),
            'theoPhuongThuc' => $doanhThu->doanhThuTheoPhuongThuc($tu, $den, $phamVi),
            'theoNgay' => $doanhThu->doanhThuTheoNgay($tu, $den, $phamVi),
            'daHoan' => $doanhThu->tongDaHoan($tu, $den, $phamVi),
            'tienGiuCoc' => $doanhThu->tongTienGiuCoc($tu, $den, $phamVi),
            'phiThanhVien' => $doanhThu->tongPhiThanhVien($tu, $den, $phamVi),
            'doanhThuPos' => $doanhThu->tongDoanhThuPos($tu, $den, $phamVi),
            'phaiHoan' => $doanhThu->tongPhaiHoan($phamVi),
            'soDon' => $doanhThu->soDonTheoTrangThai($tu, $den, $phamVi),
            'lapDay' => $doanhThu->tyLeLapDay($tu, $den, $phamVi),
        ];

        return [$baoCao, $danhSachCoSo, $maCoSoChon, $tu, $den, $tenPhamVi];
    }
}
