@extends('layouts.quan-tri')

@section('tieu-de', 'Tạo Mã Khuyến Mãi Mới - Quản Trị')

@section('noi-dung')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb điều hướng -->
    <nav class="flex items-center text-sm text-gray-500 space-x-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span>&bull;</span>
        <a href="{{ route('quan-tri.khuyen-mai.index') }}" class="hover:text-emerald-600 transition">Khuyến mãi</a>
        <span>&bull;</span>
        <span class="text-emerald-600 font-semibold">Thêm mã mới</span>
    </nav>

    <!-- Tiêu đề & Điều hướng -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Tạo Mã Khuyến Mãi Mới</h2>
            <p class="text-sm text-gray-500 mt-1">Thiết lập chương trình giảm giá và điều kiện áp dụng khi đặt sân.</p>
        </div>
        <a href="{{ route('quan-tri.khuyen-mai.index') }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Quay lại danh sách</span>
        </a>
    </div>

    <!-- Form thêm mới -->
    <form action="{{ route('quan-tri.khuyen-mai.store') }}" method="POST" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6">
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
                Mã riêng của một cơ sở chỉ dùng được khi đặt sân ở cơ sở đó. Mã toàn hệ thống do quản trị viên tạo và dùng được ở mọi cơ sở.
            </p>
            @error('ma_co_so')
                <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <!-- Mã code khuyến mãi -->
            <div>
                <label for="ma_code" class="block text-sm font-semibold text-gray-700 mb-1">
                    Mã khuyến mãi (Code) <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ma_code"
                    id="ma_code"
                    value="{{ old('ma_code') }}"
                    placeholder="VD: HE2026, BANMOI50K"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ma_code') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-mono uppercase font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Hệ thống sẽ tự động chuyển thành chữ IN HOA và bỏ khoảng trắng.</p>
                @error('ma_code')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tên khuyến mãi -->
            <div>
                <label for="ten_khuyen_mai" class="block text-sm font-semibold text-gray-700 mb-1">
                    Tên chương trình khuyến mãi <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ten_khuyen_mai"
                    id="ten_khuyen_mai"
                    value="{{ old('ten_khuyen_mai') }}"
                    placeholder="VD: Chào hè sôi động - Giảm giá giờ vàng"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ten_khuyen_mai') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('ten_khuyen_mai')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Loại giảm giá -->
            <div>
                <label for="loai_giam" class="block text-sm font-semibold text-gray-700 mb-1">
                    Loại giảm giá <span class="text-red-500">*</span>
                </label>
                <select
                    name="loai_giam"
                    id="loai_giam"
                    required
                    onchange="capNhatGiaoDienLoaiGiam()"
                    class="w-full px-3.5 py-2.5 border @error('loai_giam') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    <option value="PHAN_TRAM" {{ old('loai_giam', 'PHAN_TRAM') === 'PHAN_TRAM' ? 'selected' : '' }}>Giảm theo Phần trăm (%)</option>
                    <option value="SO_TIEN" {{ old('loai_giam') === 'SO_TIEN' ? 'selected' : '' }}>Giảm theo Số tiền cố định (VNĐ)</option>
                </select>
                @error('loai_giam')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Giá trị giảm -->
            <div>
                <label for="gia_tri_giam" class="block text-sm font-semibold text-gray-700 mb-1">
                    Mức giảm <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input
                        type="number"
                        name="gia_tri_giam"
                        id="gia_tri_giam"
                        step="any"
                        min="0"
                        value="{{ old('gia_tri_giam') }}"
                        placeholder="VD: 10 (nếu %) hoặc 50000 (nếu VNĐ)"
                        required
                        class="w-full px-3.5 py-2.5 border @error('gia_tri_giam') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    >
                    <span id="don_vi_giam" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-sm font-bold text-gray-500 pointer-events-none">
                        %
                    </span>
                </div>
                <p id="ghi_chu_gia_tri_giam" class="text-xs text-gray-500 mt-1">Từ 0 đến 100%.</p>
                @error('gia_tri_giam')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Giảm tối đa (Chỉ cho phần trăm) -->
            <div id="khoi_giam_toi_da">
                <label for="giam_toi_da" class="block text-sm font-semibold text-gray-700 mb-1">
                    Số tiền giảm tối đa (VNĐ)
                </label>
                <input
                    type="number"
                    name="giam_toi_da"
                    id="giam_toi_da"
                    step="1000"
                    min="0"
                    value="{{ old('giam_toi_da') }}"
                    placeholder="VD: 50000 (Để trống nếu không giới hạn trần)"
                    class="w-full px-3.5 py-2.5 border @error('giam_toi_da') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Chỉ áp dụng khi giảm theo %. Với giảm tiền cố định, hệ thống sẽ tự lưu trống.</p>
                @error('giam_toi_da')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Giá trị đơn hàng tối thiểu -->
            <div>
                <label for="don_hang_toi_thieu" class="block text-sm font-semibold text-gray-700 mb-1">
                    Giá trị đơn hàng tối thiểu (VNĐ) <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    name="don_hang_toi_thieu"
                    id="don_hang_toi_thieu"
                    step="1000"
                    min="0"
                    value="{{ old('don_hang_toi_thieu', '0') }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('don_hang_toi_thieu') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Đơn đặt sân phải có tổng tiền bằng hoặc lớn hơn mức này mới được dùng mã.</p>
                @error('don_hang_toi_thieu')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Đối tượng áp dụng -->
            <div>
                <label for="ap_dung_cho" class="block text-sm font-semibold text-gray-700 mb-1">
                    Đối tượng khách hàng áp dụng <span class="text-red-500">*</span>
                </label>
                <select
                    name="ap_dung_cho"
                    id="ap_dung_cho"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ap_dung_cho') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    <option value="TAT_CA" {{ old('ap_dung_cho', 'TAT_CA') === 'TAT_CA' ? 'selected' : '' }}>Mọi loại khách hàng</option>
                    <option value="VANG_LAI" {{ old('ap_dung_cho') === 'VANG_LAI' ? 'selected' : '' }}>Khách vãng lai</option>
                    <option value="CO_DINH" {{ old('ap_dung_cho') === 'CO_DINH' ? 'selected' : '' }}>Khách đặt lịch cố định</option>
                </select>
                @error('ap_dung_cho')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Số lượng tối đa -->
            <div>
                <label for="so_luong_toi_da" class="block text-sm font-semibold text-gray-700 mb-1">
                    Tổng số lượt sử dụng tối đa
                </label>
                <input
                    type="number"
                    name="so_luong_toi_da"
                    id="so_luong_toi_da"
                    min="1"
                    value="{{ old('so_luong_toi_da') }}"
                    placeholder="Để trống nếu không giới hạn"
                    class="w-full px-3.5 py-2.5 border @error('so_luong_toi_da') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Khi đạt số lượt này, mã sẽ tự động hết lượt.</p>
                @error('so_luong_toi_da')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Thời gian bắt đầu (tu_luc) -->
            <div>
                <label for="tu_luc" class="block text-sm font-semibold text-gray-700 mb-1">
                    Thời gian bắt đầu <span class="text-red-500">*</span>
                </label>
                <input
                    type="datetime-local"
                    name="tu_luc"
                    id="tu_luc"
                    value="{{ old('tu_luc', now()->format('Y-m-d\TH:i')) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('tu_luc') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('tu_luc')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Thời gian kết thúc (den_luc) -->
            <div>
                <label for="den_luc" class="block text-sm font-semibold text-gray-700 mb-1">
                    Thời gian kết thúc <span class="text-red-500">*</span>
                </label>
                <input
                    type="datetime-local"
                    name="den_luc"
                    id="den_luc"
                    value="{{ old('den_luc', now()->addDays(30)->format('Y-m-d\TH:i')) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('den_luc') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Thời gian kết thúc phải sau thời gian bắt đầu.</p>
                @error('den_luc')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Trạng thái hoạt động -->
            <div class="sm:col-span-2 pt-2">
                <label class="relative flex items-center space-x-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="dang_hoat_dong"
                        value="1"
                        {{ old('dang_hoat_dong', '1') == '1' ? 'checked' : '' }}
                        class="w-5 h-5 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500"
                    >
                    <span class="text-sm font-semibold text-gray-800">Đang hoạt động (Khách hàng có thể nhập mã ngay)</span>
                </label>
            </div>
        </div>

        <!-- Nút hành động -->
        <div class="pt-4 border-t border-gray-200 flex items-center justify-end space-x-3">
            <a href="{{ route('quan-tri.khuyen-mai.index') }}" class="px-5 py-2.5 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-sm font-medium transition">
                Hủy bỏ
            </a>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2.5 rounded-lg text-sm font-semibold shadow-sm transition cursor-pointer">
                Lưu mã khuyến mãi
            </button>
        </div>
    </form>
</div>

<script>
function capNhatGiaoDienLoaiGiam() {
    const loaiGiam = document.getElementById('loai_giam').value;
    const donViGiam = document.getElementById('don_vi_giam');
    const ghiChu = document.getElementById('ghi_chu_gia_tri_giam');
    const inputGiaTri = document.getElementById('gia_tri_giam');
    const khoiGiamToiDa = document.getElementById('khoi_giam_toi_da');
    const inputGiamToiDa = document.getElementById('giam_toi_da');

    if (loaiGiam === 'PHAN_TRAM') {
        donViGiam.textContent = '%';
        ghiChu.textContent = 'Từ 0 đến 100%.';
        inputGiaTri.setAttribute('max', '100');
        khoiGiamToiDa.style.display = 'block';
    } else {
        donViGiam.textContent = 'đ';
        ghiChu.textContent = 'Số tiền giảm trực tiếp (VNĐ).';
        inputGiaTri.removeAttribute('max');
        khoiGiamToiDa.style.display = 'none';
        if (inputGiamToiDa) {
            inputGiamToiDa.value = '';
        }
    }
}
document.addEventListener('DOMContentLoaded', capNhatGiaoDienLoaiGiam);
</script>
@endsection
