<?php

namespace App\Http\Controllers;

use App\Models\NguoiDung;
use App\Services\ThongBaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller quản lý thông báo trong hệ thống cho mọi người dùng đã đăng nhập.
 */
class ThongBaoController extends Controller
{
    /**
     * Hiển thị danh sách thông báo có phân trang và hỗ trợ lọc thông báo chưa đọc.
     */
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $chiChuaDoc = $request->boolean('chua_doc');

        $query = $chiChuaDoc ? $user->unreadNotifications() : $user->notifications();
        $danhSachThongBao = $query->paginate(20)->withQueryString();
        $soChuaDoc = $user->unreadNotifications()->count();
        $layout = $user->isQuanTri() ? 'layouts.quan-tri' : 'layouts.khach';

        return view('thong-bao.index', compact('danhSachThongBao', 'soChuaDoc', 'chiChuaDoc', 'layout'));
    }

    /**
     * Đánh dấu một thông báo là đã đọc và điều hướng tới liên kết đính kèm nếu có.
     */
    public function daDoc(Request $request, string $id): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $thongBao = $user->notifications()->whereKey($id)->firstOrFail();

        // Đánh dấu đã đọc và xóa cache bộ đếm thông báo chưa đọc
        if ($thongBao->read_at === null) {
            $thongBao->markAsRead();
            ThongBaoService::xoaCache((int) $user->ma_nguoi_dung);
        }

        // Mở liên kết nội bộ đính kèm khi người dùng nhấn xem chi tiết thông báo
        $lienKet = $thongBao->data['lien_ket'] ?? null;
        if ($request->boolean('mo') && is_string($lienKet) && str_starts_with($lienKet, '/')) {
            return redirect($lienKet);
        }

        return back();
    }

    /**
     * Đánh dấu toàn bộ thông báo chưa đọc của người dùng là đã đọc.
     */
    public function docTatCa(Request $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);
        ThongBaoService::xoaCache((int) $user->ma_nguoi_dung);

        return back()->with('thanh_cong', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}
