<?php

namespace App\Http\Requests\DatSan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Lý do hủy đơn. Quyền hủy (chủ đơn / nhân viên cơ sở, hạn 15 phút) do HuyDonService kiểm tra.
 */
class HuyDonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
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
