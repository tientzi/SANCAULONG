@extends('layouts.quan-tri')

@section('tieu-de', 'Thêm Sân Mới - ' . $coSo->ten_co_so)

@section('noi-dung')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb điều hướng -->
    <nav class="flex items-center text-sm text-gray-500 space-x-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span>/</span>
        <a href="{{ route('quan-tri.co-so.index') }}" class="hover:text-emerald-600 transition">Cơ sở sân</a>
        <span>/</span>
        <a href="{{ route('quan-tri.san.index', $coSo) }}" class="hover:text-emerald-600 transition">{{ $coSo->ten_co_so }}</a>
        <span>/</span>
        <span class="text-emerald-600 font-semibold">Thêm sân mới</span>
    </nav>

    <!-- Tiêu đề & Điều hướng -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Thêm Sân Thi Đấu Mới</h2>
            <p class="text-sm text-gray-500 mt-1">Cơ sở trực thuộc: <span class="font-semibold text-gray-700">{{ $coSo->ten_co_so }}</span></p>
        </div>
        <a href="{{ route('quan-tri.san.index', $coSo) }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Quay lại danh sách sân</span>
        </a>
    </div>

    <!-- Form thêm mới -->
    <form action="{{ route('quan-tri.san.store', $coSo) }}" method="POST" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <!-- Số thứ tự sân (so_san) -->
            <div>
                <label for="so_san" class="block text-sm font-semibold text-gray-700 mb-1">
                    Số thứ tự sân <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    name="so_san"
                    id="so_san"
                    min="1"
                    value="{{ old('so_san', $soSanGoiY) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('so_san') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Số nguyên dương (1, 2, 3...) duy nhất trong cơ sở này.</p>
                @error('so_san')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Mã code sân (ma_san_code) -->
            <div>
                <label for="ma_san_code" class="block text-sm font-semibold text-gray-700 mb-1">
                    Mã sân <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ma_san_code"
                    id="ma_san_code"
                    value="{{ old('ma_san_code', 'SAN_' . $soSanGoiY) }}"
                    placeholder="VD: SAN_01, SAN_A1"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ma_san_code') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Chữ, số, gạch ngang (-) hoặc gạch dưới (_).</p>
                @error('ma_san_code')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tên sân -->
            <div class="sm:col-span-2">
                <label for="ten_san" class="block text-sm font-semibold text-gray-700 mb-1">
                    Tên sân <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ten_san"
                    id="ten_san"
                    value="{{ old('ten_san', 'Sân số ' . $soSanGoiY) }}"
                    placeholder="VD: Sân 1 - Thảm PVC tiêu chuẩn"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ten_san') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('ten_san')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Loại sân (loai_san) -->
            <div>
                <label for="loai_san" class="block text-sm font-semibold text-gray-700 mb-1">
                    Loại sân thi đấu <span class="text-red-500">*</span>
                </label>
                <select
                    name="loai_san"
                    id="loai_san"
                    required
                    class="w-full px-3.5 py-2.5 border @error('loai_san') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    <option value="TRONG_NHA" {{ old('loai_san', 'TRONG_NHA') === 'TRONG_NHA' ? 'selected' : '' }}>Trong nhà (Tiêu chuẩn)</option>
                    <option value="NGOAI_TROI" {{ old('loai_san') === 'NGOAI_TROI' ? 'selected' : '' }}>Ngoài trời</option>
                </select>
                @error('loai_san')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Loại mặt sân (loai_mat_san) -->
            <div>
                <label for="loai_mat_san" class="block text-sm font-semibold text-gray-700 mb-1">
                    Chất liệu mặt sân
                </label>
                <input
                    type="text"
                    name="loai_mat_san"
                    id="loai_mat_san"
                    value="{{ old('loai_mat_san', 'Thảm PVC chuyên dụng') }}"
                    placeholder="VD: Thảm PVC, Sàn gỗ Parquet, Silicon PU..."
                    class="w-full px-3.5 py-2.5 border @error('loai_mat_san') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('loai_mat_san')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Trạng thái khởi tạo -->
            <div class="sm:col-span-2">
                <label for="trang_thai" class="block text-sm font-semibold text-gray-700 mb-1">
                    Trạng thái hoạt động ban đầu <span class="text-red-500">*</span>
                </label>
                <select
                    name="trang_thai"
                    id="trang_thai"
                    required
                    class="w-full px-3.5 py-2.5 border @error('trang_thai') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    <option value="HOAT_DONG" {{ old('trang_thai', 'HOAT_DONG') === 'HOAT_DONG' ? 'selected' : '' }}>Hoạt động (Sẵn sàng mở lịch đặt)</option>
                    <option value="TAM_KHOA" {{ old('trang_thai') === 'TAM_KHOA' ? 'selected' : '' }}>Tạm khóa (Bảo dưỡng, vệ sinh...)</option>
                    <option value="NGUNG_HOAT_DONG" {{ old('trang_thai') === 'NGUNG_HOAT_DONG' ? 'selected' : '' }}>Ngừng hoạt động</option>
                </select>
                @error('trang_thai')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Mô tả -->
            <div class="sm:col-span-2">
                <label for="mo_ta" class="block text-sm font-semibold text-gray-700 mb-1">Ghi chú / Mô tả sân</label>
                <textarea
                    name="mo_ta"
                    id="mo_ta"
                    rows="3"
                    placeholder="Mô tả vị trí sân (gần cửa ra vào, khu vực khán đài...), đặc điểm riêng..."
                    class="w-full px-3.5 py-2.5 border @error('mo_ta') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >{{ old('mo_ta') }}</textarea>
                @error('mo_ta')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Nút hành động -->
        <div class="pt-4 border-t border-gray-200 flex items-center justify-end space-x-3">
            <a href="{{ route('quan-tri.san.index', $coSo) }}" class="px-5 py-2.5 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-sm font-medium transition">
                Hủy bỏ
            </a>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2.5 rounded-lg text-sm font-semibold shadow-sm transition cursor-pointer">
                Lưu sân mới
            </button>
        </div>
    </form>
</div>
@endsection
