@extends('layouts.quan-tri')

@section('tieu-de', 'Chỉnh Sửa Cơ Sở Sân - ' . $coSo->ten_co_so)

@section('noi-dung')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Tiêu đề & Điều hướng -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Chỉnh Sửa Cơ Sở Sân</h2>
            <p class="text-sm text-gray-500 mt-1">Cập nhật thông tin chi tiết cho cơ sở <span class="font-semibold text-gray-700">{{ $coSo->ten_co_so }}</span>.</p>
        </div>
        <a href="{{ route('quan-tri.co-so.index') }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Quay lại danh sách</span>
        </a>
    </div>

    <!-- Form chỉnh sửa -->
    <form action="{{ route('quan-tri.co-so.update', $coSo) }}" method="POST" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <!-- Mã code cơ sở -->
            <div>
                <label for="ma_co_so_code" class="block text-sm font-semibold text-gray-700 mb-1">
                    Mã cơ sở <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ma_co_so_code"
                    id="ma_co_so_code"
                    value="{{ old('ma_co_so_code', $coSo->ma_co_so_code) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ma_co_so_code') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                <p class="text-xs text-gray-500 mt-1">Chỉ gồm chữ cái, chữ số, gạch ngang (-) hoặc gạch dưới (_).</p>
                @error('ma_co_so_code')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tên cơ sở -->
            <div>
                <label for="ten_co_so" class="block text-sm font-semibold text-gray-700 mb-1">
                    Tên cơ sở sân <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ten_co_so"
                    id="ten_co_so"
                    value="{{ old('ten_co_so', $coSo->ten_co_so) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('ten_co_so') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('ten_co_so')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Chủ sân -->
            @if (Auth::user()->isAdmin())
                <div class="sm:col-span-2">
                    <label for="ma_chu_san" class="block text-sm font-semibold text-gray-700 mb-1">
                        Chủ sân sở hữu <span class="text-red-500">*</span>
                    </label>
                    <select
                        name="ma_chu_san"
                        id="ma_chu_san"
                        required
                        class="w-full px-3.5 py-2.5 border @error('ma_chu_san') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    >
                        @foreach ($danhSachChuSan as $chuSan)
                            <option value="{{ $chuSan->ma_nguoi_dung }}" {{ (string)old('ma_chu_san', $coSo->ma_chu_san) === (string)$chuSan->ma_nguoi_dung ? 'selected' : '' }}>
                                {{ $chuSan->ho_ten }} - {{ $chuSan->so_dien_thoai }} ({{ $chuSan->email ?? 'Chưa có email' }})
                            </option>
                        @endforeach
                    </select>
                    @error('ma_chu_san')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            @else
                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Chủ sân sở hữu</label>
                    <div class="px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-800 font-medium flex items-center justify-between">
                        <span>{{ $coSo->chuSan?->ho_ten ?? Auth::user()->ho_ten }} ({{ $coSo->chuSan?->so_dien_thoai ?? Auth::user()->so_dien_thoai }})</span>
                        <span class="text-xs text-emerald-600 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">Tài khoản của bạn</span>
                    </div>
                </div>
            @endif

            <!-- Địa chỉ -->
            <div class="sm:col-span-2">
                <label for="dia_chi" class="block text-sm font-semibold text-gray-700 mb-1">
                    Địa chỉ chi tiết <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="dia_chi"
                    id="dia_chi"
                    value="{{ old('dia_chi', $coSo->dia_chi) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('dia_chi') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('dia_chi')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Phường / Xã -->
            <div>
                <label for="phuong_xa" class="block text-sm font-semibold text-gray-700 mb-1">Phường / Xã</label>
                <input
                    type="text"
                    name="phuong_xa"
                    id="phuong_xa"
                    value="{{ old('phuong_xa', $coSo->phuong_xa) }}"
                    class="w-full px-3.5 py-2.5 border @error('phuong_xa') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('phuong_xa')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tỉnh / Thành phố -->
            <div>
                <label for="tinh_thanh" class="block text-sm font-semibold text-gray-700 mb-1">
                    Tỉnh / Thành phố <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="tinh_thanh"
                    id="tinh_thanh"
                    value="{{ old('tinh_thanh', $coSo->tinh_thanh) }}"
                    required
                    class="w-full px-3.5 py-2.5 border @error('tinh_thanh') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('tinh_thanh')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Số điện thoại liên hệ -->
            <div>
                <label for="so_dien_thoai" class="block text-sm font-semibold text-gray-700 mb-1">Số điện thoại liên hệ</label>
                <input
                    type="text"
                    name="so_dien_thoai"
                    id="so_dien_thoai"
                    value="{{ old('so_dien_thoai', $coSo->so_dien_thoai) }}"
                    class="w-full px-3.5 py-2.5 border @error('so_dien_thoai') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                @error('so_dien_thoai')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Trạng thái hoạt động -->
            <div class="flex items-center pt-6">
                <label class="relative flex items-center space-x-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="dang_hoat_dong"
                        value="1"
                        {{ old('dang_hoat_dong', $coSo->dang_hoat_dong ? '1' : '0') == '1' ? 'checked' : '' }}
                        class="w-5 h-5 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500"
                    >
                    <span class="text-sm font-medium text-gray-800">Đang hoạt động</span>
                </label>
            </div>

            @php
                $gioMoChon = old('gio_mo_cua', substr((string) $coSo->gio_mo_cua, 0, 5));
                $gioDongChon = old('gio_dong_cua', substr((string) $coSo->gio_dong_cua, 0, 5));
                $cacGioMo = [];
                for ($p = 0; $p <= 23 * 60 + 30; $p += 30) {
                    $cacGioMo[] = sprintf('%02d:%02d', intdiv($p, 60), $p % 60);
                }
                if ($gioMoChon && ! in_array($gioMoChon, $cacGioMo, true)) {
                    $cacGioMo[] = $gioMoChon;
                    sort($cacGioMo);
                }
                $cacGioDong = [];
                for ($p = 30; $p <= 24 * 60; $p += 30) {
                    $cacGioDong[] = sprintf('%02d:%02d', intdiv($p, 60), $p % 60);
                }
                if ($gioDongChon && ! in_array($gioDongChon, $cacGioDong, true)) {
                    $cacGioDong[] = $gioDongChon;
                    sort($cacGioDong);
                }
                $nhanGio24h = fn (string $g): string => match ($g) {
                    '00:00' => '00:00 (0h sáng)',
                    '12:00' => '12:00 (12h trưa)',
                    '24:00' => '24:00 (12h đêm)',
                    default => $g,
                };
            @endphp

            <!-- Giờ mở cửa (định dạng 24h) -->
            <div>
                <label for="gio_mo_cua" class="block text-sm font-semibold text-gray-700 mb-1">
                    Giờ mở cửa (24h) <span class="text-red-500">*</span>
                </label>
                <select
                    name="gio_mo_cua"
                    id="gio_mo_cua"
                    required
                    class="w-full px-3.5 py-2.5 border @error('gio_mo_cua') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-mono bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    @foreach ($cacGioMo as $g)
                        <option value="{{ $g }}" @selected($gioMoChon === $g)>{{ $nhanGio24h($g) }}</option>
                    @endforeach
                </select>
                @error('gio_mo_cua')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Giờ đóng cửa (định dạng 24h, hỗ trợ đến 24:00 đêm) -->
            <div>
                <label for="gio_dong_cua" class="block text-sm font-semibold text-gray-700 mb-1">
                    Giờ đóng cửa (24h) <span class="text-red-500">*</span>
                </label>
                <select
                    name="gio_dong_cua"
                    id="gio_dong_cua"
                    required
                    class="w-full px-3.5 py-2.5 border @error('gio_dong_cua') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm font-mono bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                    @foreach ($cacGioDong as $g)
                        <option value="{{ $g }}" @selected($gioDongChon === $g)>{{ $nhanGio24h($g) }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">Dùng giờ 24h (chọn 24:00 nếu mở đến 12 giờ đêm).</p>
                @error('gio_dong_cua')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Mô tả -->
            <div class="sm:col-span-2">
                <label for="mo_ta" class="block text-sm font-semibold text-gray-700 mb-1">Mô tả / Giới thiệu</label>
                <textarea
                    name="mo_ta"
                    id="mo_ta"
                    rows="4"
                    class="w-full px-3.5 py-2.5 border @error('mo_ta') border-red-300 ring-1 ring-red-300 @else border-gray-300 @enderror rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >{{ old('mo_ta', $coSo->mo_ta) }}</textarea>
                @error('mo_ta')
                    <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Nút hành động -->
        <div class="pt-4 border-t border-gray-200 flex items-center justify-end space-x-3">
            <a href="{{ route('quan-tri.co-so.index') }}" class="px-5 py-2.5 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-sm font-medium transition">
                Hủy bỏ
            </a>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2.5 rounded-lg text-sm font-semibold shadow-sm transition cursor-pointer">
                Cập nhật cơ sở sân
            </button>
        </div>
    </form>
</div>
@endsection
