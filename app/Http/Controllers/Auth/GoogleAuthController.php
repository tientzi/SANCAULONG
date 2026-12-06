<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller xử lý đăng nhập nhanh bằng Google thông qua Firebase ID Token.
 */
class GoogleAuthController extends Controller
{
    /**
     * Xác thực token từ Google, khởi tạo phiên đăng nhập và trả về đường dẫn điều hướng dạng JSON.
     */
    public function xuLy(Request $request, GoogleAuthService $googleAuth): JsonResponse
    {
        // Kiểm tra ID Token gửi từ trình duyệt
        $duLieu = $request->validate([
            'id_token' => ['required', 'string', 'min:20'],
        ], [
            'id_token.required' => 'Thiếu mã xác thực từ Google.',
        ]);

        // Xác thực Google ID Token và lấy hoặc tạo tài khoản người dùng tương ứng
        try {
            $nguoiDung = $googleAuth->xacThuc($duLieu['id_token']);
        } catch (DatSanException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        // Đăng nhập, làm mới session và xác định trang đích theo vai trò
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
