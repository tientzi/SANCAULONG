<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\NhatKyKiemToan;
use App\Models\Quyen;
use App\Models\VaiTro;
use App\Services\NhatKyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Quản lý ma trận phân quyền động (chỉ ADMIN).
 * Vai trò ADMIN luôn giữ toàn quyền để không bao giờ tự khóa hệ thống.
 */
class PhanQuyenController extends Controller
{
    public function index(): View
    {
        $vaiTros = VaiTro::with('quyens')
            ->whereIn('ma_code', [VaiTro::OWNER, VaiTro::STAFF, VaiTro::CASHIER])
            ->orderBy('ma_vai_tro')
            ->get();

        $nhomQuyen = Quyen::orderBy('nhom')->orderBy('ma_quyen')->get()->groupBy('nhom');

        return view('quan-tri.phan-quyen.index', compact('vaiTros', 'nhomQuyen'));
    }

    public function capNhat(Request $request, NhatKyService $nhatKy): RedirectResponse
    {
        $duLieu = $request->validate([
            'quyen' => ['nullable', 'array'],
            'quyen.*' => ['nullable', 'array'],
            'quyen.*.*' => ['integer', 'exists:quyen,ma_quyen'],
        ]);

        $vaiTros = VaiTro::whereIn('ma_code', [VaiTro::OWNER, VaiTro::STAFF, VaiTro::CASHIER])->get();
        $maTran = $duLieu['quyen'] ?? [];

        foreach ($vaiTros as $vt) {
            $quyenMoi = array_map('intval', $maTran[$vt->ma_vai_tro] ?? []);
            $vt->quyens()->sync($quyenMoi);
        }

        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::PHAN_QUYEN_CAP_NHAT,
            doiTuongLoai: 'vai_tro_quyen',
            doiTuongId: null,
            moTa: 'Cập nhật ma trận phân quyền cho các vai trò quản trị (OWNER / STAFF / CASHIER).',
            nguoiThucHien: $request->user(),
            duLieuMoi: $maTran,
        );

        return redirect()->route('quan-tri.phan-quyen.index')->with('thanh_cong', 'Đã cập nhật ma trận phân quyền thành công.');
    }
}
