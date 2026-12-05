@extends('layouts.quan-tri')

@section('tieu-de', 'Thêm Ngày Đặc Biệt Mới - Quản Trị')

@section('noi-dung')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb điều hướng -->
    <nav class="flex items-center text-sm text-gray-500 space-x-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span>/</span>
        <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="hover:text-emerald-600 transition">Ngày đặc biệt</a>
        <span>/</span>
        <span class="text-emerald-600 font-semibold">Thêm ngày mới</span>
    </nav>

    <!-- Tiêu đề & Điều hướng -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Thêm Ngày Đặc Biệt / Ngày Lễ</h2>
            <p class="text-sm text-gray-500 mt-1">Khai báo ngày áp dụng mức giá đặc biệt hoặc biểu phí ngày lễ cho hệ thống.</p>
        </div>
        <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Quay lại danh sách</span>
        </a>
    </div>

    <!-- Form thêm mới -->
    <form action="{{ route('quan-tri.ngay-dac-biet.store') }}" method="POST" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6">
        @csrf

        <!-- Phạm vi áp dụng -->
        <div>
            <label for="ma_co_so" class="block text-sm font-semibold text-gray-700 mb-1">
                Phạm vi áp dụng @if (Auth::user()->isOwner())<span class="text-red-500">*</span>@endif
            </label>
            <select
                name="ma_co_so"
                id="ma_co_so"
                @if (Auth::user()->isOwner()) required @endif
                class="w-full px-3.5 py-2.5 border @error('ma_co_so') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
            >
                @if (Auth::user()->isAdmin())
                    <option value="">Toàn hệ thống (mọi cơ sở)</option>
                @else
                    <option value="">-- Chọn cơ sở --</option>
                @endif
                @foreach ($danhSachCoSo as $coSo)
                    <option value="{{ $coSo->ma_co_so }}" {{ (string) old('ma_co_so') === (string) $coSo->ma_co_so ? 'selected' : '' }}>
                        {{ $coSo->ten_co_so }}
                    </option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">
                Ngày riêng của một cơ sở chỉ tính giá lễ cho cơ sở đó và được ưu tiên hơn ngày chung cùng ngày
                (ví dụ: cơ sở muốn không tính giá lễ vào ngày chung thì tạo ngày riêng và bỏ chọn "Áp dụng giá lễ").
                Ngày chung do quản trị viên tạo và áp dụng cho mọi cơ sở.
            </p>
            @error('ma_co_so')
                <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <!-- Ngày (DATE, duy nhất) -->
            <div>
                <label for="ngay" class="block text-sm font-semibold text-gray-700 mb-1">
                    Ngày đặc biệt <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    name="ngay"
                    id="ngay"
                    value="{{ old('ngay', now()->toDateString()) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ngay') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Không thể thay đổi ngày sau khi tạo.</p>
                @error('ngay')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Loại ngày -->
            <div>
                <label for="loai_ngay" class="block text-sm font-semibold text-gray-700 mb-1">
                    Loại ngày <span class="text-red-500">*</span>
                </label>
                <select
                    name="loai_ngay"
                    id="loai_ngay"
                    required
                    class="w-full px-3.5 py-2.5 border @error('loai_ngay') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    <option value="NGAY_LE" {{ old('loai_ngay', 'NGAY_LE') === 'NGAY_LE' ? 'selected' : '' }}>Ngày lễ (Tết, Giỗ tổ, Quốc khánh...)</option>
                    <option value="NGAY_DAC_BIET" {{ old('loai_ngay') === 'NGAY_DAC_BIET' ? 'selected' : '' }}>Ngày đặc biệt (Sự kiện nội bộ, giải đấu...)</option>
                </select>
                @error('loai_ngay')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tên ngày -->
            <div class="sm:col-span-2">
                <label for="ten_ngay" class="block text-sm font-semibold text-gray-700 mb-1">
                    Tên ngày lễ / ngày đặc biệt <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ten_ngay"
                    id="ten_ngay"
                    value="{{ old('ten_ngay') }}"
                    placeholder="VD: Tết Dương Lịch, Quốc Khánh 2/9, Giải Vô Địch Mùa Hè..."
                    required
                    class="w-full px-3.5 py-2.5 border @error('ten_ngay') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('ten_ngay')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Checkbox Áp dụng giá ngày lễ -->
            <div>
                <label class="relative flex items-center space-x-3 cursor-pointer pt-2">
                    <input
                        type="checkbox"
                        name="ap_dung_gia_ngay_le"
                        value="1"
                        {{ old('ap_dung_gia_ngay_le', '1') == '1' ? 'checked' : '' }}
                        class="w-5 h-5 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500"
                    >
                    <span class="text-sm font-medium text-gray-800">Áp dụng giá ngày lễ</span>
                </label>
                <p class="text-xs text-gray-500 mt-1 ml-8">Khách đặt sân trong ngày này sẽ tính theo giá NGAY_LE.</p>
            </div>

            <!-- Checkbox Đang hoạt động -->
            <div>
                <label class="relative flex items-center space-x-3 cursor-pointer pt-2">
                    <input
                        type="checkbox"
                        name="dang_hoat_dong"
                        value="1"
                        {{ old('dang_hoat_dong', '1') == '1' ? 'checked' : '' }}
                        class="w-5 h-5 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500"
                    >
                    <span class="text-sm font-medium text-gray-800">Đang hoạt động ngay</span>
                </label>
                <p class="text-xs text-gray-500 mt-1 ml-8">Bỏ tick nếu muốn tạm tắt quy tắc của ngày này.</p>
            </div>

            <!-- Ghi chú -->
            <div class="sm:col-span-2">
                <label for="ghi_chu" class="block text-sm font-semibold text-gray-700 mb-1">Ghi chú thêm</label>
                <textarea
                    name="ghi_chu"
                    id="ghi_chu"
                    rows="3"
                    placeholder="Ghi chú quy định đặt sân riêng, thời gian mở bán lịch trước..."
                    class="w-full px-3.5 py-2.5 border @error('ghi_chu') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >{{ old('ghi_chu') }}</textarea>
                @error('ghi_chu')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Nút hành động -->
        <div class="pt-4 border-t border-gray-200 flex items-center justify-end space-x-3">
            <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="px-5 py-2.5 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-sm font-medium transition">
                Hủy bỏ
            </a>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2.5 rounded-lg text-sm font-semibold shadow-sm transition cursor-pointer">
                Lưu ngày đặc biệt
            </button>
        </div>
    </form>
</div>
@endsection
