<?php

namespace App\Http\Requests\DatSan;

use App\Models\DonDatSan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Khách gửi các ô giờ đã chọn trên lưới. Mỗi ô dạng "maSan|HH:MM" (ô 30 phút).
 * Kiểm tra nghiệp vụ (trùng giờ, giờ mở cửa, 30 ngày...) do DatSanService làm.
 */
class DatSanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCustomer();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ma_co_so' => ['required', 'integer', 'exists:co_so_san,ma_co_so'],
            'ngay' => ['required', 'date_format:Y-m-d'],
            'o' => ['required', 'array', 'min:1', 'max:68'],
            'o.*' => ['required', 'string', 'regex:/^\d+\|\d{2}:(00|30)$/'],
            'ma_khuyen_mai' => ['nullable', 'string', 'max:50'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
            'dich_vu' => ['nullable', 'array'],
            'dich_vu.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'kieu_thanh_toan_dich_vu' => ['nullable', Rule::in([DonDatSan::KIEU_TT_DICH_VU_TINH_SAU, DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'o.required' => 'Bạn chưa chọn khung giờ nào.',
            'o.min' => 'Bạn chưa chọn khung giờ nào.',
            'o.max' => 'Bạn chọn quá nhiều giờ chơi trong một đơn.',
            'o.*.regex' => 'Khung giờ được chọn không hợp lệ.',
            'ngay.date_format' => 'Ngày không hợp lệ.',
            'ma_co_so.exists' => 'Cơ sở không tồn tại.',
        ];
    }
}
