<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\HoSoKhachHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Controller xử lý đăng ký tài khoản khách hàng mới hoặc kích hoạt tài khoản đã tạo tại quầy.
 */
class DangKyController extends Controller
{
    /**
     * Hiển thị biểu mẫu đăng ký tài khoản.
     */
    public function hienForm()
    {
        return view('auth.dang-ky');
    }

    /**
     * Xác thực dữ liệu, tạo mới hoặc kích hoạt tài khoản khách hàng và đăng nhập ngay.
     */
    public function xuLy(Request $request)
    {
        // Kiểm tra tính hợp lệ của dữ liệu đăng ký
        $request->validate([
            'ho_ten' => ['required', 'string', 'max:150'],
            'so_dien_thoai' => ['required', 'string', 'regex:/^0\d{9}$/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'mat_khau' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'required' => ':attribute không được để trống.',
            'string' => ':attribute phải là chuỗi ký tự.',
            'max' => ':attribute không được vượt quá :max ký tự.',
            'min' => ':attribute phải có ít nhất :min ký tự.',
            'email' => ':attribute không đúng định dạng email.',
            'regex' => ':attribute phải bắt đầu bằng số 0 và gồm đúng 10 chữ số.',
            'confirmed' => 'Xác nhận mật khẩu không khớp.',
        ], [
            'ho_ten' => 'Họ và tên',
            'so_dien_thoai' => 'Số điện thoại',
            'email' => 'Địa chỉ email',
            'mat_khau' => 'Mật khẩu',
            'mat_khau_confirmation' => 'Xác nhận mật khẩu',
        ]);

        // Chuẩn hóa thông tin đầu vào
        $hoTen = trim($request->input('ho_ten'));
        $soDienThoai = trim($request->input('so_dien_thoai'));
        $email = mb_strtolower(trim($request->input('email')));
        $matKhau = $request->input('mat_khau');

        // Tạo mới hoặc kích hoạt tài khoản trong transaction để tránh trùng lặp đồng thời
        try {
            $user = DB::transaction(function () use ($hoTen, $soDienThoai, $email, $matKhau) {
                // Khóa dòng theo số điện thoại để xử lý đồng thời an toàn
                $existingUser = NguoiDung::where('so_dien_thoai', $soDienThoai)
                    ->lockForUpdate()
                    ->first();

                // Trường hợp 1: SĐT đã có tài khoản chưa kích hoạt từ quầy -> cập nhật thông tin và kích hoạt
                if ($existingUser) {
                    if ($existingUser->trang_thai === 'CHUA_KICH_HOAT') {
                        if (! $existingUser->isCustomer()) {
                            throw ValidationException::withMessages([
                                'so_dien_thoai' => 'Số điện thoại không hợp lệ.',
                            ]);
                        }

                        $emailExists = NguoiDung::where('email', $email)
                            ->where('ma_nguoi_dung', '<>', $existingUser->ma_nguoi_dung)
                            ->exists();

                        if ($emailExists) {
                            throw ValidationException::withMessages([
                                'email' => 'Email đã được sử dụng.',
                            ]);
                        }

                        $existingUser->forceFill([
                            'ho_ten' => $hoTen,
                            'email' => $email,
                            'mat_khau_hash' => $matKhau,
                            'trang_thai' => 'ACTIVE',
                        ])->save();

                        HoSoKhachHang::firstOrCreate([
                            'ma_nguoi_dung' => $existingUser->ma_nguoi_dung,
                        ]);

                        return $existingUser;
                    }

                    // Trường hợp 2: SĐT đã thuộc tài khoản đăng ký chính thức
                    throw ValidationException::withMessages([
                        'so_dien_thoai' => 'Số điện thoại đã được đăng ký.',
                    ]);
                }

                // Trường hợp 3: Tạo mới hoàn toàn tài khoản khách hàng và hồ sơ đi kèm
                if (NguoiDung::where('email', $email)->exists()) {
                    throw ValidationException::withMessages([
                        'email' => 'Email đã được sử dụng.',
                    ]);
                }

                $vaiTroCustomer = VaiTro::where('ma_code', VaiTro::CUSTOMER)->first();
                if (! $vaiTroCustomer) {
                    throw new \RuntimeException('Vai trò CUSTOMER không tồn tại trong hệ thống.');
                }

                $newUser = new NguoiDung;
                $newUser->forceFill([
                    'ma_vai_tro' => $vaiTroCustomer->ma_vai_tro,
                    'ho_ten' => $hoTen,
                    'so_dien_thoai' => $soDienThoai,
                    'email' => $email,
                    'mat_khau_hash' => $matKhau,
                    'trang_thai' => 'ACTIVE',
                ])->save();

                HoSoKhachHang::firstOrCreate([
                    'ma_nguoi_dung' => $newUser->ma_nguoi_dung,
                ]);

                return $newUser;
            });
        } catch (QueryException $e) {
            // Bắt lỗi vi phạm ràng buộc duy nhất (SQLSTATE 23000 / MySQL 1062)
            if ($e->getCode() === '23000' || (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1062)) {
                throw ValidationException::withMessages([
                    'so_dien_thoai' => 'Số điện thoại hoặc email đã được đăng ký.',
                ]);
            }

            throw $e;
        }

        // Đăng nhập tự động và làm mới session sau khi đăng ký thành công
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('trang-chu');
    }
}
