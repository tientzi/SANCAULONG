<?php

namespace App\Http\Requests\DatSan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm tra dữ liệu form hủy đơn đặt sân.
 */
class HuyDonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Kiểm tra lý do hủy đơn bắt buộc và tùy chọn giữ cọc. */
    public function rules(): array
    {
        return [
            'ly_do_huy' => ['required', 'string', 'max:1000'],
            'giu_coc' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ly_do_huy.required' => 'Vui lòng nhập lý do hủy.',
            'ly_do_huy.max' => 'Lý do hủy không được quá 1000 ký tự.',
        ];
    }
}
