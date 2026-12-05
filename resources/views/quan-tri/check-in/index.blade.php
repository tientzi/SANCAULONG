@extends('layouts.quan-tri')

@section('tieu-de', 'QR Check-in Tại Quầy - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">QR Check-in tại quầy</h2>
        <p class="text-sm text-gray-500 mt-1">Quét mã QR nhận sân của khách hoặc nhập mã đơn để xác nhận nhận sân nhanh.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Quét QR bằng camera --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gray-800">Quét mã QR bằng camera</h3>
                <div class="space-x-2">
                    <button type="button" id="btn-bat-camera" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg cursor-pointer">
                        Bật camera quét QR
                    </button>
                    <button type="button" id="btn-tat-camera" class="hidden px-3.5 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-800 text-xs font-semibold rounded-lg cursor-pointer">
                        Tắt camera
                    </button>
                </div>
            </div>
            <div id="vung-quet-qr" class="hidden rounded-lg overflow-hidden border border-gray-200 bg-black"></div>
            <p id="trang-thai-camera" class="text-xs text-gray-500">Bấm "Bật camera quét QR" để quét mã trên điện thoại của khách.</p>
        </div>

        {{-- Tra cứu thủ công bằng mã đơn --}}
        <form method="GET" action="{{ route('quan-tri.check-in.index') }}" id="form-tra-cuu-qr" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
            <h3 class="font-semibold text-gray-800">Hoặc nhập mã đơn thủ công</h3>
            <div class="flex gap-2">
                <input
                    type="text"
                    id="input-ma-don"
                    name="ma_don"
                    value="{{ $maDonNhap }}"
                    placeholder="VD: DS261204XXXXXX"
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase"
                >
                <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg text-sm cursor-pointer">
                    Tra cứu
                </button>
            </div>
            @if ($loiTraCuu)
                <p class="text-sm text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">{{ $loiTraCuu }}</p>
            @endif
        </form>
    </div>

    {{-- Kết quả đơn cần Check-in --}}
    @if ($don)
        @php
            $daTra = $don->soTienDaTra();
            $conLai = $don->soTienConLai();
        @endphp
        <div class="bg-white rounded-xl border-2 border-emerald-300 shadow-sm p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="text-xl font-bold font-mono text-gray-900">{{ $don->ma_don_code }}</span>
                        @include('partials.trang-thai-don', ['don' => $don])
                    </div>
                    <p class="text-sm text-gray-600 mt-1">
                        Khách: <strong>{{ $don->khachHang?->ho_ten }}</strong> ({{ $don->khachHang?->so_dien_thoai }})
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($don->trang_thai === 'DA_XAC_NHAN')
                        <form method="POST" action="{{ route('quan-tri.check-in.xac-nhan', $don) }}">
                            @csrf
                            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm cursor-pointer">
                                Xác nhận nhận sân
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="px-4 py-2.5 border border-gray-200 hover:bg-gray-50 text-gray-700 rounded-lg text-sm font-medium">
                        Mở chi tiết đơn
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="space-y-1.5">
                    <div class="text-xs font-semibold text-gray-500 uppercase">Khung giờ đặt</div>
                    @foreach ($don->chiTietDatSans as $ct)
                        <div class="flex justify-between bg-gray-50 px-3 py-2 rounded-lg">
                            <span><strong>{{ $ct->san->ten_san }}</strong> - {{ $ct->ngay_choi->format('d/m/Y') }}</span>
                            <span class="font-mono">{{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="space-y-1.5 bg-gray-50 p-3 rounded-lg">
                    <div class="flex justify-between"><span class="text-gray-600">Tổng đơn</span><strong>{{ $tien($don->tong_thanh_toan) }}</strong></div>
                    <div class="flex justify-between text-emerald-700"><span>Đã thanh toán</span><strong>{{ $tien($daTra) }}</strong></div>
                    <div class="flex justify-between {{ $conLai > 0 ? 'text-amber-700 font-semibold' : 'text-gray-600' }}"><span>Còn phải thu</span><span>{{ $tien($conLai) }}</span></div>
                    @if ($don->donDichVus->isNotEmpty())
                        <div class="pt-2 border-t border-gray-200 text-xs text-gray-600">
                            Dịch vụ đi kèm: {{ $don->donDichVus->map(fn ($d) => $d->ten_dich_vu.' (x'.rtrim(rtrim(number_format((float) $d->so_luong, 2, '.', ''), '0'), '.').')')->implode(', ') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Danh sách đơn chờ nhận sân hôm nay --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Đơn chờ nhận sân hôm nay ({{ now()->format('d/m/Y') }})</div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-100">
                @forelse ($donChoHomNay as $d)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-mono font-semibold text-gray-900">{{ $d->ma_don_code }}</td>
                        <td class="px-5 py-3">{{ $d->khachHang?->ho_ten }} <span class="text-xs text-gray-500">({{ $d->khachHang?->so_dien_thoai }})</span></td>
                        <td class="px-5 py-3 text-xs text-gray-600">
                            @foreach ($d->chiTietDatSans as $ct)
                                <span class="inline-block mr-2">{{ $ct->san->ten_san }} ({{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }})</span>
                            @endforeach
                        </td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('quan-tri.check-in.index', ['ma_don' => $d->ma_don_code]) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-xs">
                                Chọn check-in
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-6 text-center text-gray-500">Không có đơn nào chờ nhận sân hôm nay.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@vite(['resources/js/check-in-qr.js'])
@endsection
