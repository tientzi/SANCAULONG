<?php

namespace App\Http\Requests\QuanTri;

use App\Models\DichVu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra dữ liệu form thêm mới hoặc cập nhật dịch vụ đi kèm cơ sở.
 */
class DichVuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra cơ sở, tên dịch vụ, đơn vị, đơn giá không âm và cách tính (theo lần/theo giờ). */
    public function rules(): array
    {
        return [
            'ma_co_so' => ['required', 'integer', 'exists:co_so_san,ma_co_so'],
            'ten_dich_vu' => ['required', 'string', 'min:2', 'max:150'],
            'don_vi' => ['required', 'string', 'max:50'],
            'don_gia' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'cach_tinh' => ['required', Rule::in([DichVu::CACH_TINH_THEO_LAN, DichVu::CACH_TINH_THEO_GIO])],
            'mo_ta' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ma_co_so.required' => 'Vui lòng chọn cơ sở.',
            'ten_dich_vu.required' => 'Vui lòng nhập tên dịch vụ.',
            'don_vi.required' => 'Vui lòng nhập đơn vị tính.',
            'don_gia.required' => 'Vui lòng nhập đơn giá.',
            'don_gia.min' => 'Đơn giá không được âm.',
        ];
    }
}
