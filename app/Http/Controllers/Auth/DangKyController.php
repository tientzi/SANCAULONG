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

class DangKyController extends Controller
{
    /**
     * Hiển thị form đăng ký tài khoản.
     */
    public function hienForm()
    {
        return view('auth.dang-ky');
    }

    /**
     * Xử lý đăng ký tài khoản / kích hoạt tài khoản tạo trước tại quầy.
     */
    public function xuLy(Request $request)
    {
        // 1. Validate với messages() và attributes() tiếng Việt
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

        // 2. Chuẩn hóa dữ liệu đầu vào (trim, lowercase email)
        $hoTen = trim($request->input('ho_ten'));
        $soDienThoai = trim($request->input('so_dien_thoai'));
        $email = mb_strtolower(trim($request->input('email')));
        $matKhau = $request->input('mat_khau');

        // 3. Thực thi transaction an toàn
        try {
            $user = DB::transaction(function () use ($hoTen, $soDienThoai, $email, $matKhau) {
                // Khóa dòng theo số điện thoại
                $existingUser = NguoiDung::where('so_dien_thoai', $soDienThoai)
                    ->lockForUpdate()
                    ->first();

                // TRƯỜNG HỢP A: Đã có bản ghi 'CHUA_KICH_HOAT' (nhân viên tạo tại quầy).
                // Cập nhật thông tin đăng ký và kích hoạt tài khoản ngay để khách sử dụng cùng lịch sử đơn cũ.
                if ($existingUser) {
                    if ($existingUser->trang_thai === 'CHUA_KICH_HOAT') {
                        // Kiểm tra vai trò: Phải là CUSTOMER
                        if (! $existingUser->isCustomer()) {
                            throw ValidationException::withMessages([
                                'so_dien_thoai' => 'Số điện thoại không hợp lệ.',
                            ]);
                        }

                        // Kiểm tra email không trùng với người khác
                        $emailExists = NguoiDung::where('email', $email)
                            ->where('ma_nguoi_dung', '<>', $existingUser->ma_nguoi_dung)
                            ->exists();

                        if ($emailExists) {
                            throw ValidationException::withMessages([
                                'email' => 'Email đã được sử dụng.',
                            ]);
                        }

                        // Cập nhật thông tin (mat_khau_hash được cast 'hashed' tự động băm) và kích hoạt ngay
                        $existingUser->forceFill([
                            'ho_ten' => $hoTen,
                            'email' => $email,
                            'mat_khau_hash' => $matKhau,
                            'trang_thai' => 'ACTIVE',
                        ])->save();

                        // Đảm bảo hồ sơ khách hàng tồn tại
                        HoSoKhachHang::firstOrCreate([
                            'ma_nguoi_dung' => $existingUser->ma_nguoi_dung,
                        ]);

                        return $existingUser;
                    }

                    // TRƯỜNG HỢP B: Đã có bản ghi và trạng thái khác 'CHUA_KICH_HOAT'
                    throw ValidationException::withMessages([
                        'so_dien_thoai' => 'Số điện thoại đã được đăng ký.',
                    ]);
                }

                // TRƯỜNG HỢP C: Người dùng hoàn toàn mới
                // Kiểm tra email chưa tồn tại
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
            // Bắt lỗi vi phạm ràng buộc UNIQUE (mã SQLSTATE 23000 hoặc mã MySQL 1062)
            if ($e->getCode() === '23000' || (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1062)) {
                throw ValidationException::withMessages([
                    'so_dien_thoai' => 'Số điện thoại hoặc email đã được đăng ký.',
                ]);
            }

            throw $e;
        }

        // 4. Đăng nhập ngay sau khi đăng ký / kích hoạt
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('trang-chu');
    }
}
