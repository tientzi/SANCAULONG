<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Quyen;
use App\Models\VaiTro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Quản lý ma trận phân quyền động theo vai trò (chỉ dành cho quản trị viên).
 * Vai trò ADMIN luôn giữ toàn quyền để tránh tự khóa quyền truy cập hệ thống.
 */
class PhanQuyenController extends Controller
{
    /** Hiển thị ma trận phân quyền của các vai trò quản lý và nhân sự. */
    public function index(): View
    {
        // Lấy danh sách vai trò cần cấu hình quyền kèm danh sách nhóm quyền
        $vaiTros = VaiTro::with('quyens')
            ->whereIn('ma_code', [VaiTro::OWNER, VaiTro::STAFF, VaiTro::CASHIER])
            ->orderBy('ma_vai_tro')
            ->get();

        $nhomQuyen = Quyen::orderBy('nhom')->orderBy('ma_quyen')->get()->groupBy('nhom');

        return view('quan-tri.phan-quyen.index', compact('vaiTros', 'nhomQuyen'));
    }

    /** Lưu thay đổi ma trận phân quyền cho các vai trò. */
    public function capNhat(Request $request): RedirectResponse
    {
        // Kiểm tra danh sách mã quyền gửi lên từ biểu mẫu
        $duLieu = $request->validate([
            'quyen' => ['nullable', 'array'],
            'quyen.*' => ['nullable', 'array'],
            'quyen.*.*' => ['integer', 'exists:quyen,ma_quyen'],
        ]);

        // Đồng bộ danh sách quyền mới cho từng vai trò
        $vaiTros = VaiTro::whereIn('ma_code', [VaiTro::OWNER, VaiTro::STAFF, VaiTro::CASHIER])->get();
        $maTran = $duLieu['quyen'] ?? [];

        foreach ($vaiTros as $vt) {
            $quyenMoi = array_map('intval', $maTran[$vt->ma_vai_tro] ?? []);
            $vt->quyens()->sync($quyenMoi);
        }

        return redirect()->route('quan-tri.phan-quyen.index')->with('thanh_cong', 'Đã cập nhật ma trận phân quyền thành công.');
    }
}
