<?php

namespace App\Http\Requests\TaiKhoan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Người dùng tự sửa thông tin cá nhân. Không cho đổi số điện thoại (là định danh đăng nhập
 * và dùng để nhân viên tìm khách tại quầy).
 */
class CapNhatThongTinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? mb_strtolower(trim((string) $this->input('email'))) : null,
            'so_dien_thoai' => $this->filled('so_dien_thoai') ? preg_replace('/\s+/', '', (string) $this->input('so_dien_thoai')) : null,
            'ngay_sinh' => $this->filled('ngay_sinh') ? $this->input('ngay_sinh') : null,
            'gioi_tinh' => $this->filled('gioi_tinh') ? $this->input('gioi_tinh') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'ho_ten' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('nguoi_dung', 'email')->ignore($this->user()->ma_nguoi_dung, 'ma_nguoi_dung'),
            ],
            'ngay_sinh' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'gioi_tinh' => ['nullable', Rule::in(['NAM', 'NU', 'KHAC'])],
        ];

        // Chỉ cho bổ sung SĐT nếu tài khoản chưa có SĐT (ví dụ đăng ký qua Google)
        if (empty($this->user()->so_dien_thoai)) {
            $rules['so_dien_thoai'] = [
                'nullable',
                'regex:/^0\d{9,10}$/',
                Rule::unique('nguoi_dung', 'so_dien_thoai')->ignore($this->user()->ma_nguoi_dung, 'ma_nguoi_dung'),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ho_ten.required' => 'Họ tên không được để trống.',
            'email.required' => 'Email không được để trống.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email đã được tài khoản khác sử dụng.',
            'so_dien_thoai.regex' => 'Số điện thoại phải bắt đầu bằng 0 và gồm 10–11 chữ số.',
            'so_dien_thoai.unique' => 'Số điện thoại này đã được tài khoản khác sử dụng.',
            'ngay_sinh.before' => 'Ngày sinh phải trước hôm nay.',
            'gioi_tinh.in' => 'Giới tính không hợp lệ.',
        ];
    }
}
