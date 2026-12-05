@extends('layouts.quan-tri')

@section('tieu-de', 'Chỉnh Sửa Ngày Đặc Biệt - ' . $ngayDacBiet->ten_ngay)

@section('noi-dung')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb điều hướng -->
    <nav class="flex items-center text-sm text-gray-500 space-x-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span>/</span>
        <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="hover:text-emerald-600 transition">Ngày đặc biệt</a>
        <span>/</span>
        <span class="text-emerald-600 font-semibold">Chỉnh sửa</span>
    </nav>

    <!-- Tiêu đề & Điều hướng -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Chỉnh Sửa Ngày Đặc Biệt</h2>
            <p class="text-sm text-gray-500 mt-1">
                Cập nhật thông tin cho ngày <span class="font-bold text-gray-700 font-mono">{{ \Carbon\Carbon::parse($ngayDacBiet->ngay)->format('d/m/Y') }}</span>
                ({{ \Carbon\Carbon::parse($ngayDacBiet->ngay)->locale('vi')->isoFormat('dddd') }})
            </p>
        </div>
        <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Quay lại danh sách</span>
        </a>
    </div>

    <!-- Form chỉnh sửa -->
    <form action="{{ route('quan-tri.ngay-dac-biet.update', $ngayDacBiet) }}" method="POST" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')

        <!-- Phạm vi (không đổi được khi sửa) -->
        <div class="rounded-lg bg-gray-50 border border-gray-200 px-4 py-3 text-sm text-gray-700">
            <span class="font-semibold">Phạm vi áp dụng:</span>
            {{ $ngayDacBiet->ten_pham_vi }}
            <span class="text-xs text-gray-500">(không thể đổi sau khi tạo)</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <!-- Ngày (Khóa chính - Không cho đổi) -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">
                    Ngày đặc biệt
                </label>
                <div class="px-3.5 py-2.5 bg-gray-100 border border-gray-300 rounded-lg text-sm font-mono text-gray-700 font-bold flex items-center justify-between">
                    <span>{{ \Carbon\Carbon::parse($ngayDacBiet->ngay)->format('d/m/Y') }} ({{ $ngayDacBiet->getRawOriginal('ngay') }})</span>
                    <span class="text-xs font-semibold text-gray-500 bg-white border border-gray-200 px-2 py-0.5 rounded">Cố định</span>
                </div>
                <p class="text-xs text-gray-500 mt-1">Ngày không được phép thay đổi sau khi đã lưu.</p>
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
                    <option value="NGAY_LE" {{ old('loai_ngay', $ngayDacBiet->loai_ngay) === 'NGAY_LE' ? 'selected' : '' }}>Ngày lễ (Tết, Giỗ tổ, Quốc khánh...)</option>
                    <option value="NGAY_DAC_BIET" {{ old('loai_ngay', $ngayDacBiet->loai_ngay) === 'NGAY_DAC_BIET' ? 'selected' : '' }}>Ngày đặc biệt (Sự kiện nội bộ, giải đấu...)</option>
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
                    value="{{ old('ten_ngay', $ngayDacBiet->ten_ngay) }}"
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
                        {{ old('ap_dung_gia_ngay_le', $ngayDacBiet->ap_dung_gia_ngay_le ? '1' : '0') == '1' ? 'checked' : '' }}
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
                        {{ old('dang_hoat_dong', $ngayDacBiet->dang_hoat_dong ? '1' : '0') == '1' ? 'checked' : '' }}
                        class="w-5 h-5 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500"
                    >
                    <span class="text-sm font-medium text-gray-800">Đang hoạt động</span>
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
                    class="w-full px-3.5 py-2.5 border @error('ghi_chu') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >{{ old('ghi_chu', $ngayDacBiet->ghi_chu) }}</textarea>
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
                Cập nhật ngày đặc biệt
            </button>
        </div>
    </form>
</div>
@endsection
