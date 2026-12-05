{{--
    Thanh tiến trình 4 bước vòng đời Đơn đặt sân (dùng chung cho Khách & Quản trị).
    Biến: $don (App\Models\DonDatSan)
--}}
@php
    $tt = $don->trang_thai;
    $daQuaHan = $don->daQuaHanGiuCho();
    $laKetThucBatThuong = in_array($tt, ['DA_HUY', 'HET_HAN'], true) || ($tt === 'GIU_CHO' && $daQuaHan);

    $capHienTai = match ($tt) {
        'GIU_CHO' => 1,
        'DA_XAC_NHAN' => 2,
        'DA_NHAN_SAN' => 3,
        'HOAN_THANH' => 4,
        default => 0,
    };

    $cacBuocDon = [
        1 => ['ten' => 'Giữ chỗ', 'mo_ta' => 'Chờ thanh toán / cọc'],
        2 => ['ten' => 'Đã xác nhận', 'mo_ta' => 'Sẵn sàng nhận sân'],
        3 => ['ten' => 'Đã nhận sân', 'mo_ta' => 'Đang chơi tại sân'],
        4 => ['ten' => 'Hoàn thành', 'mo_ta' => 'Đã chốt hóa đơn'],
    ];
@endphp

<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 sm:p-5">
    @if ($laKetThucBatThuong)
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-full {{ $tt === 'DA_HUY' ? 'bg-rose-100 text-rose-700' : 'bg-gray-200 text-gray-600' }} inline-flex items-center justify-center font-bold">✕</span>
                <div>
                    <div class="font-bold {{ $tt === 'DA_HUY' ? 'text-rose-800' : 'text-gray-700' }}">
                        {{ $tt === 'DA_HUY' ? 'Đơn đặt sân đã bị hủy' : 'Đơn đã hết hạn giữ chỗ' }}
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $tt === 'DA_HUY' ? 'Khung giờ sân đã được giải phóng.' : 'Quá thời gian thanh toán giữ chỗ nên sân đã được trả lại.' }}
                    </div>
                </div>
            </div>
            @if ($don->soTienPhaiHoan() > 0)
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">
                    Cần hoàn lại {{ number_format($don->soTienPhaiHoan(), 0, ',', '.') }} đ
                </span>
            @endif
        </div>
    @else
        <ol class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach ($cacBuocDon as $so => $buoc)
                @php
                    $daXong = $capHienTai > $so || ($capHienTai === 4 && $so === 4);
                    $dangO = $capHienTai === $so && $capHienTai < 4;
                @endphp
                <li class="flex items-start gap-2.5 p-2.5 rounded-lg border {{ $dangO ? 'border-emerald-500 bg-emerald-50/70' : ($daXong ? 'border-emerald-200 bg-emerald-50/30' : 'border-gray-100 bg-gray-50/60') }}">
                    <span class="w-6 h-6 rounded-full text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5 {{ $daXong ? 'bg-emerald-600 text-white' : ($dangO ? 'bg-emerald-600 text-white ring-4 ring-emerald-100' : 'bg-gray-200 text-gray-500') }}">
                        {{ $daXong ? '✓' : $so }}
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold {{ ($daXong || $dangO) ? 'text-gray-900' : 'text-gray-400' }}">{{ $buoc['ten'] }}</div>
                        <div class="text-[11px] {{ $dangO ? 'text-emerald-700 font-medium' : 'text-gray-500' }}">{{ $buoc['mo_ta'] }}</div>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
