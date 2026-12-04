<?php

namespace App\Http\Requests\QuanTri;

use Illuminate\Foundation\Http\FormRequest;

class DatLaiMatKhauNhanVienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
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
