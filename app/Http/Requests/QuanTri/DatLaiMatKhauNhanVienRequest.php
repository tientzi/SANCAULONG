<?php

namespace App\Http\Requests\QuanTri;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm tra dữ liệu form đặt lại mật khẩu cho tài khoản nhân viên.
 */
class DatLaiMatKhauNhanVienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra mật khẩu mới tối thiểu 8 ký tự và khớp trường xác nhận. */
    public function rules(): array
    {
        return [
            'mat_khau_moi' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'mat_khau_moi.required' => 'Vui lòng nhập mật khẩu mới.',
            'mat_khau_moi.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'mat_khau_moi.confirmed' => 'Xác nhận mật khẩu mới chưa khớp.',
        ];
    }
}
