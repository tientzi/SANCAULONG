<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Controller xử lý đăng nhập bằng email/số điện thoại và đăng xuất tài khoản.
 */
class DangNhapController extends Controller
{
    /**
     * Hiển thị biểu mẫu đăng nhập.
     */
    public function hienForm()
    {
        return view('auth.dang-nhap');
    }

    /**
     * Xác thực thông tin đăng nhập, kiểm tra trạng thái tài khoản và điều hướng theo vai trò.
     */
    public function xuLy(Request $request)
    {
        // Kiểm tra dữ liệu đầu vào
        $request->validate([
            'tai_khoan' => ['required', 'string'],
            'mat_khau' => ['required'],
        ], [
            'tai_khoan.required' => 'Vui lòng nhập email hoặc số điện thoại.',
            'tai_khoan.string' => 'Tài khoản không hợp lệ.',
            'mat_khau.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        // Tìm tài khoản theo email hoặc số điện thoại
        $taiKhoan = trim($request->input('tai_khoan'));
        $matKhau = $request->input('mat_khau');

        $isEmail = filter_var($taiKhoan, FILTER_VALIDATE_EMAIL) !== false;
        $user = NguoiDung::where($isEmail ? 'email' : 'so_dien_thoai', $taiKhoan)->first();

        // Đối chiếu mật khẩu đã băm
        if (! $user || empty($user->mat_khau_hash) || ! Hash::check($matKhau, $user->mat_khau_hash)) {
            throw ValidationException::withMessages([
                'tai_khoan' => 'Tài khoản hoặc mật khẩu không đúng.',
            ]);
        }

        // Kiểm tra trạng thái hoạt động của tài khoản
        if ($user->trang_thai !== 'ACTIVE') {
            $thongBao = match ($user->trang_thai) {
                'LOCKED' => 'Tài khoản đã bị khóa.',
                'DELETED' => 'Tài khoản không còn tồn tại.',
                'CHUA_KICH_HOAT' => 'Tài khoản chưa được kích hoạt. Vui lòng đăng ký tài khoản bằng số điện thoại này để sử dụng.',
                default => 'Tài khoản không hợp lệ.',
            };

            throw ValidationException::withMessages([
                'tai_khoan' => $thongBao,
            ]);
        }

        // Khởi tạo phiên đăng nhập và ghi nhận thời điểm đăng nhập cuối
        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill([
            'lan_dang_nhap_cuoi' => now(),
        ])->save();

        // Điều hướng theo vai trò người dùng
        if ($user->isQuanTri()) {
            return redirect()->route('quan-tri.dashboard');
        }

        return redirect()->route('trang-chu');
    }

    /**
     * Đăng xuất người dùng và hủy phiên làm việc hiện tại.
     */
    public function dangXuat(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('trang-chu');
    }
}
