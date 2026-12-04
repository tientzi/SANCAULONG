<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Tra cứu Nhật ký kiểm toán (Audit Log): ADMIN xem toàn hệ thống, OWNER xem các cơ sở của mình.
 */
class NhatKyController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $maCoSos = $danhSachCoSo->pluck('ma_co_so');

        $query = NhatKyKiemToan::with(['nguoiThucHien', 'coSo']);
        if (! $user->isAdmin()) {
            $query->whereIn('ma_co_so', $maCoSos);
        }

        if ($request->filled('ma_co_so') && $maCoSos->contains((int) $request->input('ma_co_so'))) {
            $query->where('ma_co_so', (int) $request->input('ma_co_so'));
        }

        if ($request->filled('hanh_dong')) {
            $query->where('hanh_dong', $request->input('hanh_dong'));
        }

        if ($request->filled('tu_ngay')) {
            $query->whereDate('ngay_tao', '>=', $request->input('tu_ngay'));
        }

        if ($request->filled('den_ngay')) {
            $query->whereDate('ngay_tao', '<=', $request->input('den_ngay'));
        }

        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('mo_ta', 'like', "%{$tuKhoa}%")
                    ->orWhereHas('nguoiThucHien', fn ($u) => $u->where('ho_ten', 'like', "%{$tuKhoa}%"));
            });
        }

        $danhSachNhatKy = $query->latest('ma_nhat_ky')->paginate(25)->withQueryString();
        $danhSachHanhDong = NhatKyKiemToan::query()->select('hanh_dong')->distinct()->orderBy('hanh_dong')->pluck('hanh_dong');

        return view('quan-tri.nhat-ky.index', compact('danhSachNhatKy', 'danhSachCoSo', 'danhSachHanhDong'));
    }
}
