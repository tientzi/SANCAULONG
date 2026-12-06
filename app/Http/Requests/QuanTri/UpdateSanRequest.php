<?php

namespace App\Http\Requests\QuanTri;

use App\Models\CoSoSan;
use App\Models\San;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra dữ liệu form cập nhật thông tin sân cầu lông.
 */
class UpdateSanRequest extends FormRequest
{
    /**
     * Xác định xem người dùng có quyền cập nhật sân này không.
     * ADMIN có toàn quyền; OWNER chỉ được sửa sân thuộc cơ sở của chính mình.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOwner()) {
            $coSo = $this->route('coSo');
            $san = $this->route('san');

            $maChuSan = $coSo instanceof CoSoSan ? $coSo->ma_chu_san : null;
            $maCoSoCuaSan = $san instanceof San ? $san->ma_co_so : null;
            $maCoSo = $coSo instanceof CoSoSan ? $coSo->ma_co_so : $coSo;

            return (int) $maChuSan === (int) $user->ma_nguoi_dung
                && (int) $maCoSoCuaSan === (int) $maCoSo;
        }

        return false;
    }

    /** Kiểm tra mã sân và số thứ tự duy nhất trong cơ sở (bỏ qua sân hiện tại), loại sân và trạng thái. */
    public function rules(): array
    {
        $coSo = $this->route('coSo');
        $san = $this->route('san');

        $maCoSo = $coSo instanceof CoSoSan ? $coSo->ma_co_so : $coSo;
        $maSan = $san instanceof San ? $san->ma_san : $san;

        return [
            'ma_san_code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('san', 'ma_san_code')
                    ->where(fn ($query) => $query->where('ma_co_so', $maCoSo))
                    ->ignore($maSan, 'ma_san'),
            ],
            'ten_san' => ['required', 'string', 'max:100'],
            'so_san' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('san', 'so_san')
                    ->where(fn ($query) => $query->where('ma_co_so', $maCoSo))
                    ->ignore($maSan, 'ma_san'),
            ],
            'loai_san' => ['required', 'in:TRONG_NHA,NGOAI_TROI'],
            'loai_mat_san' => ['nullable', 'string', 'max:100'],
            'trang_thai' => ['required', 'in:HOAT_DONG,TAM_KHOA,NGUNG_HOAT_DONG'],
            'mo_ta' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Tên mô tả thuộc tính bằng tiếng Việt.
     */
    public function attributes(): array
    {
        return [
            'ma_san_code' => 'mã sân',
            'ten_san' => 'tên sân',
            'so_san' => 'số thứ tự sân',
            'loai_san' => 'loại sân',
            'loai_mat_san' => 'loại mặt sân',
            'trang_thai' => 'trạng thái sân',
            'mo_ta' => 'mô tả',
        ];
    }

    /**
     * Thông báo lỗi tùy chỉnh bằng tiếng Việt.
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute không được để trống.',
            'max' => ':Attribute không được vượt quá :max ký tự.',
            'integer' => ':Attribute phải là số nguyên.',
            'min' => ':Attribute phải lớn hơn hoặc bằng :min.',
            'in' => ':Attribute được chọn không hợp lệ.',
            'ma_san_code.regex' => 'Mã sân chỉ được chứa chữ cái, số, dấu gạch ngang (-) hoặc gạch dưới (_).',
            'ma_san_code.unique' => 'Mã sân này đã tồn tại trong cơ sở hiện tại.',
            'so_san.unique' => 'Số thứ tự sân này đã tồn tại trong cơ sở hiện tại.',
        ];
    }
}
