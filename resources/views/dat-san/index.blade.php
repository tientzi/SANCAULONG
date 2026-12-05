@extends('layouts.khach')

@section('tieu-de', 'Đặt Sân Cầu Lông')

@section('noi-dung')
@php
    $daChon = collect(old('o', []));
    $homNayStr = now()->toDateString();
    $ngayMaiStr = now()->addDay()->toDateString();
    $ngayToiDaStr = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Đặt sân cầu lông</h1>
        <p class="text-sm text-gray-500 mt-1">Chọn cơ sở và ngày chơi, chọn khung giờ (có thể chọn nhiều khung giờ trong ngày) rồi giữ chỗ. Sân được giữ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút để bạn thanh toán.</p>
    </div>

    @include('partials.thong-bao')

    @if (! $coSo)
        <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-gray-500">Hiện chưa có cơ sở nào nhận đặt sân.</div>
    @else
        {{-- Chọn cơ sở + ngày bằng lịch Calendar --}}
        <form method="GET" action="{{ route('dat-san.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label for="ma_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở</label>
                <select id="ma_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="this.form.submit()">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected($cs->ma_co_so === $coSo->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-5">
                <div class="flex items-center justify-between mb-1">
                    <label for="ngay" class="block text-xs font-semibold text-gray-600">Ngày chơi</label>
                    <div class="flex items-center gap-1.5 text-[11px]">
                        <button type="button" onclick="const el=document.getElementById('ngay'); el.value='{{ $homNayStr }}'; el.form.submit();" class="px-2 py-0.5 rounded border {{ $ngay === $homNayStr ? 'bg-emerald-600 text-white border-emerald-600 font-semibold' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }} cursor-pointer">Hôm nay</button>
                        <button type="button" onclick="const el=document.getElementById('ngay'); el.value='{{ $ngayMaiStr }}'; el.form.submit();" class="px-2 py-0.5 rounded border {{ $ngay === $ngayMaiStr ? 'bg-emerald-600 text-white border-emerald-600 font-semibold' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }} cursor-pointer">Ngày mai</button>
                    </div>
                </div>
                <input
                    type="date"
                    id="ngay"
                    name="ngay"
                    value="{{ $ngay }}"
                    min="{{ $homNayStr }}"
                    max="{{ $ngayToiDaStr }}"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white"
                    onchange="this.form.submit()"
                >
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Xem lịch</button>
            </div>
        </form>

        <div class="text-sm text-gray-600">
            <span class="font-semibold text-gray-800">{{ $coSo->ten_co_so }}</span> — {{ $coSo->dia_chi }} · Mở cửa {{ substr($coSo->gio_mo_cua, 0, 5) }}–{{ substr($coSo->gio_dong_cua, 0, 5) }}
        </div>


        <form method="POST" action="{{ route('dat-san.store') }}" id="form-dat-san" class="space-y-4">
            @csrf
            <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
            <input type="hidden" name="ngay" value="{{ $ngay }}">

            @include('partials.luoi-gio', ['luoi' => $luoi, 'daChon' => $daChon])

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-900">
                <span>Khung giờ bạn muốn đang bận (đã có người đặt)? Đăng ký danh sách chờ để nhận thông báo ngay khi có sân trống.</span>
                @auth
                    @if (Auth::user()->isCustomer())
                        <a href="{{ route('danh-sach-cho.index', ['ma_co_so' => $coSo->ma_co_so, 'ngay_choi' => $ngay]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Đăng ký danh sách chờ</a>
                    @endif
                @else
                    <a href="{{ route('dang-nhap') }}" class="font-semibold underline">Đăng nhập để đăng ký chờ</a>
                @endauth
            </div>

            @include('partials.chon-dich-vu', ['danhSachDichVu' => $danhSachDichVu])

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="ma_khuyen_mai" class="block text-xs font-semibold text-gray-600 mb-1">Mã khuyến mãi (nếu có)</label>
                    <input id="ma_khuyen_mai" name="ma_khuyen_mai" value="{{ old('ma_khuyen_mai') }}" maxlength="50" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase" placeholder="VD: CHAOMUNG2026">
                </div>
                <div>
                    <label for="ghi_chu" class="block text-xs font-semibold text-gray-600 mb-1">Ghi chú cho sân</label>
                    <input id="ghi_chu" name="ghi_chu" value="{{ old('ghi_chu') }}" maxlength="500" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div class="space-y-2">
                    <p class="text-sm text-gray-600">Đã chọn: <strong data-so-o>0</strong> ô (<strong data-so-gio>0</strong> giờ)</p>
                    @guest
                        <a href="{{ route('dang-nhap') }}" class="block text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm">Đăng nhập để đặt sân</a>
                    @else
                        @if (Auth::user()->isCustomer())
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Giữ chỗ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút</button>
                        @else
                            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Tài khoản quản trị chỉ xem lịch. Đặt sân cho khách sẽ có ở trang đặt sân tại quầy.</p>
                        @endif
                    @endguest
                    <p class="text-xs text-gray-500">Giá chính xác (theo giờ thường / cao điểm / ngày lễ) được tính khi giữ chỗ và hiện ở trang đơn.</p>
                </div>
            </div>
        </form>

        {{-- Đánh giá công khai của khách hàng về cơ sở --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                <div>
                    <h2 class="font-semibold text-gray-800">Đánh giá từ người chơi tại {{ $coSo->ten_co_so }}</h2>
                    <p class="text-xs text-gray-500">Chỉ khách hàng đã hoàn thành buổi chơi mới được gửi đánh giá.</p>
                </div>
                @if ($tongDanhGia > 0)
                    <div class="flex items-center gap-2 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">
                        <span class="text-amber-500 font-bold text-base">★ {{ number_format($diemTrungBinh, 1) }}/5</span>
                        <span class="text-xs text-gray-600">({{ $tongDanhGia }} đánh giá)</span>
                    </div>
                @endif
            </div>
            @forelse ($danhGiaCongKhai as $dg)
                <div class="border-b border-gray-100 last:border-b-0 pb-3 last:pb-0 space-y-1.5 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <strong class="text-gray-900">{{ $dg->khachHang?->ho_ten ?? 'Khách hàng' }}</strong>
                            <span class="text-amber-500 font-bold text-xs">{{ str_repeat('★', $dg->so_sao) }}{{ str_repeat('☆', 5 - $dg->so_sao) }}</span>
                        </div>
                        <span class="text-xs text-gray-400">{{ $dg->ngay_tao?->format('d/m/Y') }}</span>
                    </div>
                    @if ($dg->nhan_xet)
                        <p class="text-gray-700">{{ $dg->nhan_xet }}</p>
                    @endif
                    @if (! empty($dg->hinh_anhs))
                        <div class="flex flex-wrap gap-2 pt-1">
                            @foreach ($dg->hinh_anhs as $anh)
                                <img src="{{ asset('storage/'.$anh) }}" alt="Ảnh đánh giá" class="w-16 h-16 object-cover rounded-lg border border-gray-200">
                            @endforeach
                        </div>
                    @endif
                    @if ($dg->phan_hoi)
                        <div class="bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2 text-xs text-emerald-900">
                            <strong>Phản hồi của cơ sở:</strong> {{ $dg->phan_hoi }}
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">Chưa có đánh giá nào cho cơ sở này.</p>
            @endforelse
        </div>
    @endif
</div>

@endsection
