@extends('layouts.quan-tri')

@section('tieu-de', 'Trung Tâm Điều Hành - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
<div class="space-y-6">
    <!-- Lời chào & Thao tác nhanh chính -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">
                Xin chào {{ Auth::user()->ho_ten }}, vai trò {{ Auth::user()->vaiTro?->ten_vai_tro }}
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Trung tâm điều hành ngày <strong>{{ now()->format('d/m/Y') }}</strong> · {{ $coSos->count() }} cơ sở · {{ $sansHoatDong->count() }} sân đang hoạt động.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if (Auth::user()->coQuyen('don.dat_quay'))
                <a href="{{ route('quan-tri.dat-san-quay.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                    <span>+ Đặt sân tại quầy</span>
                </a>
            @endif
            @if (Auth::user()->coQuyen('don.van_hanh'))
                <a href="{{ route('quan-tri.check-in.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium transition">
                    <span>QR Check-in</span>
                </a>
            @endif
            @if (Auth::user()->coQuyen('don.xem'))
                <a href="{{ route('quan-tri.don-dat-san.index', ['ngay' => $homNay]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium transition">
                    <span>Đơn hôm nay</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 4 thẻ số liệu thực tế trong ngày (bấm vào mở đúng bộ lọc) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ Auth::user()->coQuyen('don.xem') ? route('quan-tri.don-dat-san.index', ['ngay' => $homNay]) : '#' }}" class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200 hover:border-emerald-400 transition block">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Đơn chơi hôm nay</div>
            <div class="text-3xl font-extrabold text-gray-900">{{ $donHomNay }}</div>
            <p class="text-xs text-gray-500 mt-2">
                <strong class="text-emerald-700">{{ $sapNhanSan }}</strong> sắp nhận sân &bull; <strong class="text-indigo-700">{{ $dangChoi }}</strong> đang chơi
            </p>
        </a>

        <a href="{{ Auth::user()->coQuyen('don.xem') ? route('quan-tri.don-dat-san.index', ['trang_thai' => 'GIU_CHO']) : '#' }}" class="bg-white p-5 rounded-2xl shadow-sm border {{ $choXacNhanTien > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-gray-200' }} hover:border-amber-400 transition block">
            <div class="text-xs font-bold uppercase tracking-wider {{ $choXacNhanTien > 0 ? 'text-amber-700' : 'text-gray-400' }} mb-1">Chờ xác nhận tiền</div>
            <div class="text-3xl font-extrabold {{ $choXacNhanTien > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ $choXacNhanTien }}</div>
            <p class="text-xs text-gray-500 mt-2">
                {{ $choXacNhanTien > 0 ? 'Bấm để xác nhận cọc/thanh toán ngay →' : 'Không có đơn giữ chỗ chờ duyệt' }}
            </p>
        </a>

        <a href="{{ Auth::user()->coQuyen('don.xem') ? route('quan-tri.don-dat-san.index', ['trang_thai' => 'CHO_HOAN']) : '#' }}" class="bg-white p-5 rounded-2xl shadow-sm border {{ $choHoanTien > 0 ? 'border-rose-300 bg-rose-50/30' : 'border-gray-200' }} hover:border-rose-400 transition block">
            <div class="text-xs font-bold uppercase tracking-wider {{ $choHoanTien > 0 ? 'text-rose-700' : 'text-gray-400' }} mb-1">Chờ hoàn tiền</div>
            <div class="text-3xl font-extrabold {{ $choHoanTien > 0 ? 'text-rose-700' : 'text-gray-900' }}">{{ $choHoanTien }}</div>
            <p class="text-xs text-gray-500 mt-2">
                {{ $choHoanTien > 0 ? 'Đơn hủy/hết hạn có tiền đã thu →' : 'Không có khoản hoàn tiền tồn đọng' }}
            </p>
        </a>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Thực thu hôm nay</div>
            <div class="text-2xl font-extrabold text-emerald-700">{{ $tien($doanhThuHomNay) }}</div>
            <div class="text-xs mt-2">
                @if (Auth::user()->coQuyen('ca.quan_ly'))
                    @if ($caDangMo)
                        <a href="{{ route('quan-tri.ca-thu-ngan.index', ['ma_co_so' => $caDangMo->ma_co_so]) }}" class="text-emerald-700 font-semibold hover:underline">
                            ● Ca #{{ $caDangMo->ma_ca }} đang mở ({{ $caDangMo->coSo?->ten_co_so }})
                        </a>
                    @else
                        <a href="{{ route('quan-tri.ca-thu-ngan.index') }}" class="text-amber-700 font-semibold hover:underline">
                            ○ Chưa mở ca tiền mặt hôm nay →
                        </a>
                    @endif
                @else
                    <span class="text-gray-500">Tổng thu đơn sân &amp; POS (trừ hoàn tiền)</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Mạch 1: Checklist thiết lập cơ sở 4 bước cho Chủ sân / Admin -->
    @if ($checklistThietLap)
        @if ($checklistThietLap['da_san_sang'])
            <details class="bg-emerald-50/70 border border-emerald-200 rounded-2xl px-5 py-3.5 shadow-sm">
                <summary class="cursor-pointer flex flex-wrap items-center justify-between gap-2 text-sm font-semibold text-emerald-900">
                    <span class="inline-flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-xs inline-flex items-center justify-center">✓</span>
                        Hệ thống sân đã sẵn sàng nhận đặt sân ({{ $checklistThietLap['so_xong'] }}/{{ $checklistThietLap['tong'] }} bước thiết lập)
                    </span>
                    <span class="text-xs font-normal text-emerald-700 underline">Xem lối tắt thiết lập</span>
                </summary>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-4 pt-3 border-t border-emerald-200/70">
                    @foreach ($checklistThietLap['cac_buoc'] as $buoc)
                        <a href="{{ $buoc['url'] }}" class="p-3 rounded-xl bg-white border border-emerald-200 hover:border-emerald-400 transition block">
                            <div class="flex items-center justify-between text-xs font-bold text-emerald-700">
                                <span>Bước {{ $buoc['so'] }}</span>
                                <span>✓ Xong</span>
                            </div>
                            <div class="font-semibold text-gray-900 text-sm mt-1">{{ $buoc['tieu_de'] }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">{{ $buoc['mo_ta'] }}</div>
                        </a>
                    @endforeach
                </div>
            </details>
        @else
            <div class="bg-white border-2 border-amber-300 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-gray-900 text-base">Hướng dẫn thiết lập cơ sở lần đầu ({{ $checklistThietLap['so_xong'] }}/{{ $checklistThietLap['tong'] }} bước)</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Hoàn thành đủ theo thứ tự 1 → 4 để khách hàng có thể xem lịch và đặt sân trơn tru.</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">Cần hoàn tất</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($checklistThietLap['cac_buoc'] as $buoc)
                        <div class="p-3.5 rounded-xl border {{ $buoc['hoan_thanh'] ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/40' }} flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between text-xs font-bold {{ $buoc['hoan_thanh'] ? 'text-emerald-700' : 'text-amber-700' }}">
                                    <span>Bước {{ $buoc['so'] }}</span>
                                    <span>{{ $buoc['hoan_thanh'] ? '✓ Đã xong' : '● Cần làm' }}</span>
                                </div>
                                <div class="font-semibold text-gray-900 text-sm mt-1">{{ $buoc['tieu_de'] }}</div>
                                <div class="text-xs text-gray-600 mt-0.5">{{ $buoc['mo_ta'] }}</div>
                            </div>
                            <a href="{{ $buoc['url'] }}" class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-semibold {{ $buoc['hoan_thanh'] ? 'bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50' : 'bg-amber-600 hover:bg-amber-700 text-white' }} transition">
                                {{ $buoc['nhan_nut'] }} &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    <!-- Mạch 2: Danh sách việc cần xử lý ngay (Action Queue) -->
    @if (Auth::user()->coQuyen('don.xem'))
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold text-gray-900 text-base">Việc cần xử lý ngay</h3>
                    <p class="text-xs text-gray-500">Ưu tiên theo thứ tự: Chờ xác nhận tiền → Chờ hoàn tiền → Nhận sân &amp; Chốt đơn hôm nay.</p>
                </div>
                <a href="{{ route('quan-tri.don-dat-san.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Xem toàn bộ đơn &rarr;</a>
            </div>
            @if ($viecCanXuLy->isEmpty())
                <div class="px-6 py-8 text-center text-sm text-gray-500">
                    <span class="inline-flex items-center gap-1.5 text-emerald-700 font-semibold">
                        <span>✓</span> Tất cả đơn hôm nay đã được xử lý gọn gàng!
                    </span>
                </div>
            @else
                <div class="divide-y divide-gray-100">
                    @foreach ($viecCanXuLy as $item)
                        @php
                            $don = $item['don'];
                            $ctDau = $don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']])->first();
                        @endphp
                        <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/70 transition">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="font-mono font-bold text-sm text-emerald-700 hover:underline">{{ $don->ma_don_code }}</a>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $item['mau'] }}">{{ $item['nhan'] }}</span>
                                    <span class="text-xs text-gray-700 font-medium">{{ $don->khachHang?->ho_ten }} ({{ $don->khachHang?->so_dien_thoai }})</span>
                                </div>
                                <div class="text-xs text-gray-500">
                                    @if ($ctDau)
                                        {{ $ctDau->san?->ten_san }} · {{ $ctDau->ngay_choi?->format('d/m') }} {{ substr($ctDau->gio_bat_dau, 0, 5) }}–{{ substr($ctDau->gio_ket_thuc, 0, 5) }} ·
                                    @endif
                                    <span>{{ $item['goi_y'] }}</span>
                                </div>
                            </div>
                            <a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="inline-flex items-center justify-center px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">
                                {{ $item['nut'] }} &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- Quy trình vận hành chuẩn trong ngày -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-3">
        <h3 class="font-bold text-gray-800 text-base">Quy trình vận hành chuẩn tại quầy</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
            @if (Auth::user()->coQuyen('ca.quan_ly'))
                <a href="{{ route('quan-tri.ca-thu-ngan.index') }}" class="p-3.5 rounded-xl border border-gray-200 hover:border-emerald-400 hover:bg-emerald-50/40 transition">
                    <div class="text-[11px] font-bold text-emerald-700 uppercase">Bước 1 · Đầu ca</div>
                    <div class="font-semibold text-gray-900 mt-0.5">Mở ca tiền mặt</div>
                    <div class="text-xs text-gray-500 mt-0.5">Khai báo tiền đầu két trước khi thu tiền mặt</div>
                </a>
            @endif
            @if (Auth::user()->coQuyen('don.dat_quay'))
                <a href="{{ route('quan-tri.dat-san-quay.index') }}" class="p-3.5 rounded-xl border border-gray-200 hover:border-emerald-400 hover:bg-emerald-50/40 transition">
                    <div class="text-[11px] font-bold text-emerald-700 uppercase">Bước 2 · Đặt / Duyệt</div>
                    <div class="font-semibold text-gray-900 mt-0.5">Đặt sân tại quầy</div>
                    <div class="text-xs text-gray-500 mt-0.5">Tạo đơn hộ khách gọi điện hoặc đến trực tiếp</div>
                </a>
            @endif
            @if (Auth::user()->coQuyen('don.van_hanh'))
                <a href="{{ route('quan-tri.check-in.index') }}" class="p-3.5 rounded-xl border border-gray-200 hover:border-emerald-400 hover:bg-emerald-50/40 transition">
                    <div class="text-[11px] font-bold text-emerald-700 uppercase">Bước 3 · Khách tới sân</div>
                    <div class="font-semibold text-gray-900 mt-0.5">QR Check-in</div>
                    <div class="text-xs text-gray-500 mt-0.5">Quét QR xác nhận nhận sân nhanh trong 3 giây</div>
                </a>
            @endif
            @if (Auth::user()->coQuyen('pos.ban_hang'))
                <a href="{{ route('quan-tri.pos.index') }}" class="p-3.5 rounded-xl border border-gray-200 hover:border-emerald-400 hover:bg-emerald-50/40 transition">
                    <div class="text-[11px] font-bold text-emerald-700 uppercase">Bước 4 · Phát sinh &amp; Chốt</div>
                    <div class="font-semibold text-gray-900 mt-0.5">Bán hàng POS</div>
                    <div class="text-xs text-gray-500 mt-0.5">Bán nước/cầu lẻ hoặc gộp thẳng vào đơn sân</div>
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
