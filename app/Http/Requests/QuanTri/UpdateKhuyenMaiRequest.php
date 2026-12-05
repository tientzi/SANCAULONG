<?php

namespace App\Http\Requests\QuanTri;

use App\Models\KhuyenMai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKhuyenMaiRequest extends FormRequest
{
    /**
     * Xác định xem người dùng có quyền cập nhật khuyến mãi này không.
     * ADMIN: tất cả. OWNER: chỉ khuyến mãi của cơ sở mình (toàn hệ thống chỉ xem).
     * Phạm vi (ma_co_so) không cho đổi khi sửa.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $khuyenMai = $this->route('khuyenMai');

        return $user && $khuyenMai instanceof KhuyenMai && $user->coQuyenSuaKhuyenMai($khuyenMai);
    }

    /**
     * Chuẩn hóa dữ liệu trước khi validate.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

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
     * Quy tắc xác thực dữ liệu khi chỉnh sửa khuyến mãi.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $khuyenMai = $this->route('khuyenMai');
        $maKhuyenMai = $khuyenMai instanceof KhuyenMai ? $khuyenMai->ma_khuyen_mai : $khuyenMai;
        $soLuongDaDung = $khuyenMai instanceof KhuyenMai ? (int) $khuyenMai->so_luong_da_dung : 0;

        $isPhanTram = $this->input('loai_giam') === KhuyenMai::LOAI_PHAN_TRAM;

        return [
            'ma_code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                function ($attribute, $value, $fail) use ($khuyenMai, $maKhuyenMai) {
                    $maCoSo = $khuyenMai instanceof KhuyenMai && $khuyenMai->ma_co_so !== null
                        ? (int) $khuyenMai->ma_co_so
                        : null;

                    if (KhuyenMai::maBiTrung((string) $value, $maCoSo, $maKhuyenMai ? (int) $maKhuyenMai : null)) {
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
            'so_luong_toi_da' => [
                'nullable',
                'integer',
                'min:1',
                function ($attribute, $value, $fail) use ($soLuongDaDung) {
                    if ($value !== null && (int) $value < $soLuongDaDung) {
                        $fail("Số lượng tối đa không được nhỏ hơn số lượt đã dùng ({$soLuongDaDung}).");
                    }
                },
            ],
        ];
    }

    /**
     * Tên mô tả thuộc tính bằng tiếng Việt.
     */
    public function attributes(): array
    {
        return [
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
            'gia_tri_giam.max' => 'Giảm giá theo phần trăm không được vượt quá 100%.',
        ];
    }
}
