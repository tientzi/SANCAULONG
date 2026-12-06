<?php

namespace App\Http\Requests\DatSan;

use App\Services\DatSan\DatSanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra dữ liệu form tạo lịch đặt sân cố định hàng tuần cho khách.
 */
class LichCoDinhRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isQuanTri();
    }

    /** Kiểm tra thông tin khách, sân, các thứ trong tuần, khung giờ tròn 30 phút và ngày bắt đầu. */
    public function rules(): array
    {
        return [
            'so_dien_thoai' => ['required', 'string', 'max:20'],
            'ho_ten' => ['nullable', 'string', 'max:150'],
            'ma_san' => ['required', 'integer', 'exists:san,ma_san'],
            'cac_thu' => ['required', 'array', 'min:1'],
            'cac_thu.*' => ['integer', 'between:1,7'],
            'gio_bat_dau' => ['required', 'regex:/^([01]\d|2[0-3]):(00|30)$/'],
            'gio_ket_thuc' => [
                'required',
                'regex:/^(([01]\d|2[0-3]):(00|30)|24:00)$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $bd = (string) $this->input('gio_bat_dau', '');
                    if (! preg_match('/^\d{2}:\d{2}$/', $bd)) {
                        return;
                    }
                    [$hBd, $mBd] = array_map('intval', explode(':', $bd));
                    [$hKt, $mKt] = array_map('intval', explode(':', (string) $value));
                    if ($hKt * 60 + $mKt <= $hBd * 60 + $mBd) {
                        $fail('Giờ kết thúc phải sau giờ bắt đầu.');
                    }
                },
            ],
            'tu_ngay' => ['required', 'date_format:Y-m-d'],
            'kieu_giu_cho' => ['required', Rule::in([DatSanService::GIU_CHO_15_PHUT, DatSanService::GIU_CHO_DEN_GIO_CHOI])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại khách.',
            'cac_thu.required' => 'Vui lòng chọn ít nhất một thứ trong tuần.',
            'gio_bat_dau.regex' => 'Giờ bắt đầu phải tròn 00 hoặc 30 phút.',
            'gio_ket_thuc.regex' => 'Giờ kết thúc phải tròn 00 hoặc 30 phút.',
            'gio_ket_thuc.after' => 'Giờ kết thúc phải sau giờ bắt đầu.',
            'tu_ngay.required' => 'Vui lòng chọn ngày bắt đầu.',
        ];
    }
}
