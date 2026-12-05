<?php

namespace App\Http\Requests\DatSan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Tạo lịch khóa sân. Để trống cả 2 giờ = khóa cả ngày.
 * Quyền theo cơ sở, trùng lịch khóa, khách đã đặt do LichKhoaSanService kiểm tra.
 */
class LichKhoaSanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isAdmin() || $user->isOwner());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'gio_bat_dau' => $this->filled('gio_bat_dau') ? $this->input('gio_bat_dau') : null,
            'gio_ket_thuc' => $this->filled('gio_ket_thuc') ? $this->input('gio_ket_thuc') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ma_san' => ['required', 'integer', 'exists:san,ma_san'],
            'ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'gio_bat_dau' => ['nullable', 'required_with:gio_ket_thuc', 'regex:/^([01]\d|2[0-3]):(00|30)$/'],
            'gio_ket_thuc' => [
                'nullable',
                'required_with:gio_bat_dau',
                'regex:/^(([01]\d|2[0-3]):(00|30)|24:00)$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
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
            'ly_do' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ma_san.required' => 'Vui lòng chọn sân.',
            'ngay.after_or_equal' => 'Không thể khóa sân cho ngày đã qua.',
            'gio_bat_dau.regex' => 'Giờ bắt đầu phải tròn 00 hoặc 30 phút.',
            'gio_ket_thuc.regex' => 'Giờ kết thúc phải tròn 00 hoặc 30 phút.',
            'gio_ket_thuc.after' => 'Giờ kết thúc phải sau giờ bắt đầu.',
            'required_with' => 'Nhập đủ cả giờ bắt đầu và kết thúc, hoặc để trống cả hai để khóa cả ngày.',
            'ly_do.required' => 'Vui lòng nhập lý do khóa sân.',
        ];
    }
}
