<?php

namespace App\Http\Middleware;

use App\Models\NguoiDung;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware kiểm tra quyền động của người dùng theo ma trận phân quyền.
 */
class KiemTraQuyen
{
    /**
     * Chặn truy cập nếu người dùng chưa đăng nhập hoặc thiếu quyền yêu cầu.
     */
    public function handle(Request $request, Closure $next, string ...$maQuyens): Response
    {
        if (! Auth::check()) {
            return redirect()->route('dang-nhap');
        }

        /** @var NguoiDung $user */
        $user = Auth::user();
        if (! $user->coQuyen(...$maQuyens)) {
            abort(403, 'Bạn không có quyền thực hiện chức năng này.');
        }

        return $next($request);
    }
}
