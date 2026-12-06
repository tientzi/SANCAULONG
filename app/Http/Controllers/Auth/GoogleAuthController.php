<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Xử lý đăng nhập / đăng ký nhanh bằng Google (nhận Firebase ID Token từ popup trình duyệt).
 */
class GoogleAuthController extends Controller
{
    public function xuLy(Request $request, GoogleAuthService $googleAuth): JsonResponse
    {
        $duLieu = $request->validate([
            'id_token' => ['required', 'string', 'min:20'],
        ], [
            'id_token.required' => 'Thiếu mã xác thực từ Google.',
        ]);

        try {
            $nguoiDung = $googleAuth->xacThuc($duLieu['id_token']);
        } catch (DatSanException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        Auth::login($nguoiDung);
        $request->session()->regenerate();

        $dichDen = $nguoiDung->isQuanTri()
            ? route('quan-tri.dashboard')
            : redirect()->intended(route('trang-chu'))->getTargetUrl();

        return response()->json([
            'ok' => true,
            'redirect' => $dichDen,
        ]);
    }
}
