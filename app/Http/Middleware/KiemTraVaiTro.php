<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware kiểm tra vai trò của người dùng trước khi truy cập route.
 */
class KiemTraVaiTro
{
    /**
     * Xác thực phiên đăng nhập và đối chiếu vai trò được phép truy cập.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Chuyển về trang đăng nhập nếu chưa xác thực
        if (! $user) {
            return redirect()->route('dang-nhap');
        }

        // Từ chối truy cập nếu vai trò không nằm trong danh sách cho phép
        if (! empty($roles) && ! $user->hasRole(...$roles)) {
            abort(403, 'Bạn không có quyền truy cập.');
        }

        return $next($request);
    }
}
