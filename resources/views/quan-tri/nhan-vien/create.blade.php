@extends('layouts.quan-tri')

@section('tieu-de', 'Thêm nhân viên - Quản Trị')

@section('noi-dung')
<div class="max-w-2xl space-y-6">
    <div>
        <a href="{{ route('quan-tri.nhan-vien.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Danh sách nhân viên</a>
        <h2 class="text-2xl font-bold text-gray-800 mt-1">Thêm nhân viên mới</h2>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
            @foreach ($errors->all() as $loi)
                <div>{{ $loi }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('quan-tri.nhan-vien.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-4">
        @csrf

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Họ và tên <span class="text-rose-600">*</span></label>
            <input type="text" name="ho_ten" value="{{ old('ho_ten') }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Số điện thoại <span class="text-rose-600">*</span></label>
                <input type="text" name="so_dien_thoai" value="{{ old('so_dien_thoai') }}" required placeholder="09xxxxxxxx" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email (tùy chọn)</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="nhanvien@caulong.vn" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Vai trò <span class="text-rose-600">*</span></label>
            <select name="vai_tro_code" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="STAFF" @selected(old('vai_tro_code', 'STAFF') === 'STAFF')>Nhân viên sân (STAFF)</option>
                <option value="CASHIER" @selected(old('vai_tro_code') === 'CASHIER')>Thu ngân (CASHIER)</option>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cơ sở phụ trách (có thể chọn nhiều cơ sở) <span class="text-rose-600">*</span></label>
            <div class="space-y-1.5 border border-gray-200 rounded-lg p-3 max-h-40 overflow-y-auto">
                @foreach ($danhSachCoSo as $coSo)
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="ma_co_sos[]" value="{{ $coSo->ma_co_so }}" @checked(in_array($coSo->ma_co_so, (array) old('ma_co_sos', [$danhSachCoSo->first()?->ma_co_so]))) class="accent-emerald-600">
                        <span>{{ $coSo->ten_co_so }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mật khẩu ban đầu <span class="text-rose-600">*</span></label>
                <input type="password" name="mat_khau" required minlength="8" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Xác nhận mật khẩu <span class="text-rose-600">*</span></label>
                <input type="password" name="mat_khau_confirmation" required minlength="8" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
        </div>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">
                Tạo tài khoản nhân viên
            </button>
            <a href="{{ route('quan-tri.nhan-vien.index') }}" class="px-4 py-2.5 border border-gray-200 hover:bg-gray-50 text-gray-700 rounded-lg text-sm">Hủy</a>
        </div>
    </form>
</div>
@endsection
