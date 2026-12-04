<?php

namespace App\Http\Middleware;

use App\Models\NguoiDung;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware phân quyền động theo bảng quyen / vai_tro_quyen.
 * Cách dùng: ->middleware('quyen:don.thanh_toan') hoặc ->middleware('quyen:pos.ban_hang,ca.quan_ly')
 */
class KiemTraQuyen
{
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
