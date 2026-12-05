<?php

namespace App\Http\Requests\QuanTri;

use App\Models\KhuyenMai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKhuyenMaiRequest extends FormRequest
{
    /**
     * Xác định xem người dùng có quyền thêm khuyến mãi không.
     * Chỉ ADMIN và OWNER có quyền (OWNER chỉ tạo cho cơ sở của mình - kiểm ở rule ma_co_so).
     */
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isAdmin() || $user->isOwner());
    }

    /**
     * Chuẩn hóa dữ liệu trước khi validate:
     * - ma_code: chuyển chữ HOA, bỏ mọi khoảng trắng.
     * - gia_tri_giam, giam_toi_da, don_hang_toi_thieu: chuẩn hóa số.
     * - Với loại SO_TIEN: ép giam_toi_da thành null.
     * - giam_toi_da, so_luong_toi_da: để trống thì lưu null, không lưu chuỗi rỗng hay 0.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        // 0. Phạm vi: để trống = toàn hệ thống (NULL)
        $data['ma_co_so'] = $this->filled('ma_co_so') ? $this->input('ma_co_so') : null;

        // 1. Chuẩn hóa mã code
        if ($this->has('ma_code')) {
            $data['ma_code'] = strtoupper(preg_replace('/\s+/', '', (string) $this->input('ma_code')));
        }

        // 2. Chuẩn hóa đơn tối thiểu
        if ($this->has('don_hang_toi_thieu')) {
            $donMin = $this->input('don_hang_toi_thieu');
            $data['don_hang_toi_thieu'] = ($donMin === null || $donMin === '') ? 0 : (float) $donMin;
        }

        // 3. Chuẩn hóa giảm tối đa (chỉ áp dụng cho PHAN_TRAM, với SO_TIEN thì là null)
        $loaiGiam = $this->input('loai_giam');
        if ($loaiGiam === KhuyenMai::LOAI_SO_TIEN) {
            $data['giam_toi_da'] = null;
        } elseif ($this->has('giam_toi_da')) {
            $giamMax = $this->input('giam_toi_da');
            $data['giam_toi_da'] = ($giamMax === null || $giamMax === '' || (float) $giamMax <= 0) ? null : (float) $giamMax;
        }

        // 4. Chuẩn hóa số lượng tối đa
        if ($this->has('so_luong_toi_da')) {
            $soLuongMax = $this->input('so_luong_toi_da');
            $data['so_luong_toi_da'] = ($soLuongMax === null || $soLuongMax === '' || (int) $soLuongMax <= 0) ? null : (int) $soLuongMax;
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * Quy tắc xác thực dữ liệu khi tạo khuyến mãi mới.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isPhanTram = $this->input('loai_giam') === KhuyenMai::LOAI_PHAN_TRAM;
        $user = $this->user();

        // ADMIN: để trống (toàn hệ thống) hoặc chọn 1 cơ sở bất kỳ.
        // OWNER: BẮT BUỘC chọn 1 cơ sở do chính mình sở hữu (không được tạo mã toàn hệ thống).
        $ruleCoSo = $user && $user->isOwner()
            ? ['required', 'integer', Rule::exists('co_so_san', 'ma_co_so')->where('ma_chu_san', $user->ma_nguoi_dung)]
            : ['nullable', 'integer', Rule::exists('co_so_san', 'ma_co_so')];

        return [
            'ma_co_so' => $ruleCoSo,
            'ma_code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                function ($attribute, $value, $fail) {
                    $maCoSo = $this->input('ma_co_so');
                    $maCoSo = $maCoSo === null ? null : (int) $maCoSo;

                    if (KhuyenMai::maBiTrung((string) $value, $maCoSo)) {
                        $fail($maCoSo === null
                            ? 'Mã khuyến mãi này đã được dùng (ở toàn hệ thống hoặc ở một cơ sở). Hãy chọn mã khác.'
                            : 'Mã khuyến mãi này đã tồn tại ở cơ sở này hoặc trùng với một mã toàn hệ thống.');
                    }
                },
            ],
            'ten_khuyen_mai' => ['required', 'string', 'max:150'],
            'loai_giam' => ['required', 'in:PHAN_TRAM,SO_TIEN'],
            'gia_tri_giam' => [
                'required',
                'numeric',
                'min:0',
                $isPhanTram ? 'max:100' : 'min:0',
            ],
            'giam_toi_da' => ['nullable', 'numeric', 'min:0'],
            'don_hang_toi_thieu' => ['required', 'numeric', 'min:0'],
            'ap_dung_cho' => ['required', 'in:TAT_CA,VANG_LAI,CO_DINH'],
            'tu_luc' => ['required', 'date_format:Y-m-d\TH:i'],
            'den_luc' => ['required', 'date_format:Y-m-d\TH:i', 'after:tu_luc'],
            'so_luong_toi_da' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Tên mô tả thuộc tính bằng tiếng Việt.
     */
    public function attributes(): array
    {
        return [
            'ma_co_so' => 'phạm vi (cơ sở)',
            'ma_code' => 'mã khuyến mãi',
            'ten_khuyen_mai' => 'tên khuyến mãi',
            'loai_giam' => 'loại giảm giá',
            'gia_tri_giam' => 'mức giảm',
            'giam_toi_da' => 'số tiền giảm tối đa',
            'don_hang_toi_thieu' => 'giá trị đơn tối thiểu',
            'ap_dung_cho' => 'đối tượng áp dụng',
            'tu_luc' => 'thời gian bắt đầu',
            'den_luc' => 'thời gian kết thúc',
            'so_luong_toi_da' => 'số lượng tối đa',
        ];
    }

    /**
     * Thông báo lỗi tùy chỉnh bằng tiếng Việt.
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute không được để trống.',
            'max' => ':Attribute không được vượt quá :max.',
            'min' => ':Attribute phải lớn hơn hoặc bằng :min.',
            'numeric' => ':Attribute phải là số hợp lệ.',
            'integer' => ':Attribute phải là số nguyên.',
            'in' => ':Attribute được chọn không hợp lệ.',
            'date_format' => ':Attribute phải đúng định dạng ngày giờ (YYYY-MM-DD HH:MM).',
            'den_luc.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
            'ma_code.regex' => 'Mã khuyến mãi chỉ được chứa chữ cái, chữ số, gạch ngang (-) hoặc gạch dưới (_).',
            'ma_co_so.required' => 'Bạn phải chọn một cơ sở của mình để tạo khuyến mãi.',
            'ma_co_so.exists' => 'Cơ sở được chọn không hợp lệ hoặc không thuộc quyền của bạn.',
            'gia_tri_giam.max' => 'Giảm giá theo phần trăm không được vượt quá 100%.',
        ];
    }
}
