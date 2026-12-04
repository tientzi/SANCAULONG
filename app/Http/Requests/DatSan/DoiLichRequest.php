<?php

namespace App\Http\Requests\DatSan;

use Illuminate\Foundation\Http\FormRequest;

class DoiLichRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ma_san_moi' => ['required', 'integer', 'exists:san,ma_san'],
            'ngay_moi' => ['required', 'date_format:Y-m-d'],
            'gio_bat_dau_moi' => ['required', 'regex:/^\d{2}:(00|30)$/'],
            'gio_ket_thuc_moi' => ['required', 'regex:/^\d{2}:(00|30)$/'],
            'ly_do' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ma_san_moi.required' => 'Vui lòng chọn sân mới.',
            'ma_san_moi.exists' => 'Sân mới không tồn tại.',
            'ngay_moi.required' => 'Vui lòng chọn ngày chơi mới.',
            'ngay_moi.date_format' => 'Ngày chơi mới không đúng định dạng.',
            'gio_bat_dau_moi.required' => 'Vui lòng chọn giờ bắt đầu mới.',
            'gio_bat_dau_moi.regex' => 'Giờ bắt đầu phải tròn 00 hoặc 30 phút.',
            'gio_ket_thuc_moi.required' => 'Vui lòng chọn giờ kết thúc mới.',
            'gio_ket_thuc_moi.regex' => 'Giờ kết thúc phải tròn 00 hoặc 30 phút.',
        ];
    }
}
