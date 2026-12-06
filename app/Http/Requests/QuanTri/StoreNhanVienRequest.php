<?php

namespace App\Http\Requests\QuanTri;

use App\Models\VaiTro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra dữ liệu form tạo mới tài khoản nhân viên cơ sở.
 */
class StoreNhanVienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ho_ten' => is_string($this->ho_ten) ? trim($this->ho_ten) : $this->ho_ten,
            'so_dien_thoai' => is_string($this->so_dien_thoai) ? preg_replace('/\s+/', '', $this->so_dien_thoai) : $this->so_dien_thoai,
            'email' => is_string($this->email) && trim($this->email) !== '' ? strtolower(trim($this->email)) : null,
        ]);
    }

    /** Kiểm tra họ tên, số điện thoại và email duy nhất, vai trò, cơ sở làm việc và mật khẩu ban đầu. */
    public function rules(): array
    {
        return [
            'ho_ten' => ['required', 'string', 'min:2', 'max:150'],
            'so_dien_thoai' => ['required', 'string', 'regex:/^0[0-9]{9,10}$/', Rule::unique('nguoi_dung', 'so_dien_thoai')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('nguoi_dung', 'email')],
            'vai_tro_code' => ['nullable', Rule::in([VaiTro::STAFF, VaiTro::CASHIER])],
            'ma_co_so' => ['required_without:ma_co_sos', 'nullable', 'integer', 'exists:co_so_san,ma_co_so'],
            'ma_co_sos' => ['required_without:ma_co_so', 'nullable', 'array', 'min:1'],
            'ma_co_sos.*' => ['integer', 'exists:co_so_san,ma_co_so'],
            'mat_khau' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ho_ten.required' => 'Vui lòng nhập họ tên nhân viên.',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại.',
            'so_dien_thoai.regex' => 'Số điện thoại phải bắt đầu bằng 0 và gồm 10–11 chữ số.',
            'so_dien_thoai.unique' => 'Số điện thoại này đã tồn tại trong hệ thống.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'ma_co_so.required' => 'Vui lòng chọn cơ sở làm việc.',
            'ma_co_so.exists' => 'Cơ sở đã chọn không tồn tại.',
            'mat_khau.required' => 'Vui lòng nhập mật khẩu ban đầu.',
            'mat_khau.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'mat_khau.confirmed' => 'Xác nhận mật khẩu chưa khớp.',
        ];
    }
}
