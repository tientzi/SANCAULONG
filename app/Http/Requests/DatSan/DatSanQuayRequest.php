<?php

namespace App\Http\Requests\DatSan;

use App\Models\DonDatSan;
use App\Services\DatSan\DatSanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra dữ liệu form nhân viên đặt sân tại quầy cho khách.
 */
class DatSanQuayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isQuanTri();
    }

    /** Kiểm tra cơ sở, ngày chơi, danh sách ô giờ 30 phút, thông tin khách, kiểu giữ chỗ và dịch vụ kèm theo. */
    public function rules(): array
    {
        return [
            'ma_co_so' => ['required', 'integer', 'exists:co_so_san,ma_co_so'],
            'ngay' => ['required', 'date_format:Y-m-d'],
            'o' => ['required', 'array', 'min:1', 'max:68'],
            'o.*' => ['required', 'string', 'regex:/^\d+\|\d{2}:(00|30)$/'],
            'so_dien_thoai' => ['required', 'string', 'max:20'],
            'ho_ten' => ['nullable', 'string', 'max:150'],
            'kieu_giu_cho' => ['required', Rule::in([DatSanService::GIU_CHO_15_PHUT, DatSanService::GIU_CHO_DEN_GIO_CHOI])],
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
            'o.*.regex' => 'Khung giờ được chọn không hợp lệ.',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại khách.',
            'kieu_giu_cho.in' => 'Kiểu giữ chỗ không hợp lệ.',
        ];
    }
}
