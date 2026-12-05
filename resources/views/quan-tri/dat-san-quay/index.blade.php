@extends('layouts.quan-tri')

@section('tieu-de', 'Đặt Sân Tại Quầy - Quản Trị')

@section('noi-dung')
@php
    $daChon = collect(old('o', []));
    $homNayStr = now()->toDateString();
    $ngayMaiStr = now()->addDay()->toDateString();
    $ngayToiDaStr = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
@endphp
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Đặt sân tại quầy</h2>
        <p class="text-sm text-gray-500 mt-1">Cho khách gọi điện hoặc đến trực tiếp. Đơn được giữ chỗ; thu tiền (cọc tối thiểu 50%) ở trang chi tiết đơn để chốt.</p>
    </div>

    @if (! $coSo)
        <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-gray-500">
            Bạn chưa được gắn với cơ sở nào đang hoạt động. Liên hệ chủ sân / quản trị viên.
        </div>
    @else
        <form method="GET" action="{{ route('quan-tri.dat-san-quay.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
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

        <form method="POST" action="{{ route('quan-tri.dat-san-quay.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
            <input type="hidden" name="ngay" value="{{ $ngay }}">

            @include('partials.luoi-gio', ['luoi' => $luoi, 'daChon' => $daChon])

            @include('partials.chon-dich-vu', ['danhSachDichVu' => $danhSachDichVu])

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div>
                    <label for="so_dien_thoai" class="block text-xs font-semibold text-gray-600 mb-1">SĐT khách <span class="text-red-500">*</span></label>
                    <input id="so_dien_thoai" name="so_dien_thoai" type="tel" required inputmode="numeric" maxlength="11" pattern="0[0-9]{9,10}" data-format="phone" data-format-msg="Số điện thoại khách phải gồm 10–11 chữ số và bắt đầu bằng số 0." value="{{ old('so_dien_thoai') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono" placeholder="09xxxxxxxx">
                </div>
                <div>
                    <label for="ho_ten" class="block text-xs font-semibold text-gray-600 mb-1">Họ tên (bắt buộc nếu khách mới)</label>
                    <input id="ho_ten" name="ho_ten" maxlength="150" value="{{ old('ho_ten') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label for="kieu_giu_cho" class="block text-xs font-semibold text-gray-600 mb-1">Giữ chỗ</label>
                    <select id="kieu_giu_cho" name="kieu_giu_cho" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="{{ \App\Services\DatSan\DatSanService::GIU_CHO_15_PHUT }}" @selected(old('kieu_giu_cho') === \App\Services\DatSan\DatSanService::GIU_CHO_15_PHUT)>Khách đang ở quầy (giữ 15 phút)</option>
                        <option value="{{ \App\Services\DatSan\DatSanService::GIU_CHO_DEN_GIO_CHOI }}" @selected(old('kieu_giu_cho') === \App\Services\DatSan\DatSanService::GIU_CHO_DEN_GIO_CHOI)>Khách đặt trước, trả sau (giữ đến giờ chơi)</option>
                    </select>
                </div>
                <div>
                    <label for="ma_khuyen_mai" class="block text-xs font-semibold text-gray-600 mb-1">Mã khuyến mãi</label>
                    <input id="ma_khuyen_mai" name="ma_khuyen_mai" maxlength="50" value="{{ old('ma_khuyen_mai') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase">
                </div>
                <div class="md:col-span-2 xl:col-span-3">
                    <label for="ghi_chu" class="block text-xs font-semibold text-gray-600 mb-1">Ghi chú</label>
                    <input id="ghi_chu" name="ghi_chu" maxlength="500" value="{{ old('ghi_chu') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div class="flex flex-col justify-end gap-2">
                    <p class="text-sm text-gray-600">Đã chọn: <strong data-so-o>0</strong> ô (<strong data-so-gio>0</strong> giờ)</p>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Tạo đơn giữ chỗ</button>
                </div>
            </div>
            <p class="text-xs text-gray-500">Khách mới sẽ được tạo tài khoản chưa kích hoạt theo số điện thoại; sau này khách đăng ký bằng đúng số này sẽ dùng lại tài khoản và thấy các đơn cũ.</p>
        </form>
    @endif
</div>
@endsection
