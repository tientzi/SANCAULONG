@extends('layouts.quan-tri')

@section('tieu-de', 'Quản Lý Khuyến Mãi - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <!-- Tiêu đề & Nút thêm mới -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Quản Lý Mã Khuyến Mãi</h2>
            <p class="text-sm text-gray-500 mt-1">Danh sách các chương trình và mã giảm giá áp dụng khi khách đặt sân.</p>
        </div>

        @if (Auth::user()->isAdmin() || Auth::user()->isOwner())
            <a href="{{ route('quan-tri.khuyen-mai.create') }}" class="inline-flex items-center justify-center space-x-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2.5 rounded-lg shadow-sm transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Thêm mã mới</span>
            </a>
        @endif
    </div>

    <!-- Thanh tìm kiếm & lọc -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <form action="{{ route('quan-tri.khuyen-mai.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <input
                    type="text"
                    name="tu_khoa"
                    value="{{ request('tu_khoa') }}"
                    placeholder="Tìm theo mã hoặc tên khuyến mãi..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
            </div>

            <div>
                <select name="ap_dung_cho" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">-- Tất cả đối tượng --</option>
                    <option value="TAT_CA" {{ request('ap_dung_cho') === 'TAT_CA' ? 'selected' : '' }}>Mọi loại khách</option>
                    <option value="VANG_LAI" {{ request('ap_dung_cho') === 'VANG_LAI' ? 'selected' : '' }}>Khách vãng lai</option>
                    <option value="THANH_VIEN" {{ request('ap_dung_cho') === 'THANH_VIEN' ? 'selected' : '' }}>Thành viên</option>
                    <option value="CO_DINH" {{ request('ap_dung_cho') === 'CO_DINH' ? 'selected' : '' }}>Đặt cố định</option>
                </select>
            </div>

            <div class="flex items-center space-x-2">
                <button type="submit" class="flex-1 bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition cursor-pointer">
                    Lọc
                </button>
                @if (request()->hasAny(['tu_khoa', 'ap_dung_cho', 'loai_giam', 'dang_hoat_dong']))
                    <a href="{{ route('quan-tri.khuyen-mai.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm font-medium transition">
                        Đặt lại
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Bảng danh sách khuyến mãi -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase text-xs tracking-wider">
                        <th class="px-5 py-3.5">Mã & Tên khuyến mãi</th>
                        <th class="px-5 py-3.5">Phạm vi</th>
                        <th class="px-5 py-3.5">Mức giảm</th>
                        <th class="px-5 py-3.5">Áp dụng cho</th>
                        <th class="px-5 py-3.5">Thời gian hiệu lực</th>
                        <th class="px-5 py-3.5 text-center">Đã dùng / Tối đa</th>
                        <th class="px-5 py-3.5 text-center">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse ($danhSachKhuyenMai as $km)
                        @php
                            $trangThai = $km->nhan_trang_thai;
                        @endphp
                        <tr data-row-href="{{ route('quan-tri.khuyen-mai.show', $km) }}" class="{{ ! $km->dang_hoat_dong ? 'opacity-60 bg-gray-50/75 hover:bg-emerald-50/30' : 'hover:bg-emerald-50/40' }} cursor-pointer transition">
                            <!-- Mã & Tên -->
                            <td class="px-5 py-4">
                                <div class="font-bold text-gray-900 font-mono tracking-wide text-base text-emerald-700">
                                    {{ $km->ma_code }}
                                </div>
                                <div class="text-xs text-gray-600 font-medium mt-0.5">{{ $km->ten_khuyen_mai }}</div>
                            </td>

                            <!-- Phạm vi -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($km->laToanHeThong())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Toàn hệ thống
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200">
                                        {{ $km->ten_pham_vi }}
                                    </span>
                                @endif
                            </td>

                            <!-- Mức giảm -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-bold text-gray-900 font-mono bg-gray-100 px-2 py-1 rounded">
                                    {{ $km->mo_ta_giam_gia }}
                                </span>
                                @if ($km->loai_giam === 'PHAN_TRAM' && $km->giam_toi_da)
                                    <div class="text-[11px] text-gray-500 mt-1">
                                        Tối đa {{ number_format((float)$km->giam_toi_da, 0, ',', '.') }} đ
                                    </div>
                                @endif
                            </td>

                            <!-- Áp dụng cho -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($km->ap_dung_cho === 'TAT_CA')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                        Mọi loại khách
                                    </span>
                                @elseif ($km->ap_dung_cho === 'THANH_VIEN')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-50 text-purple-700 border border-purple-200">
                                        Thành viên
                                    </span>
                                @elseif ($km->ap_dung_cho === 'CO_DINH')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        Đặt cố định
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700 border border-gray-300">
                                        Vãng lai
                                    </span>
                                @endif
                            </td>

                            <!-- Thời gian -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                <div class="font-mono text-gray-800">
                                    {{ $km->tu_luc ? $km->tu_luc->format('d/m/Y H:i') : '---' }} &rarr;
                                </div>
                                <div class="font-mono text-gray-800">
                                    {{ $km->den_luc ? $km->den_luc->format('d/m/Y H:i') : '---' }}
                                </div>
                            </td>

                            <!-- Số lượng -->
                            <td class="px-5 py-4 text-center whitespace-nowrap font-mono text-xs">
                                <span class="font-bold text-gray-900">{{ $km->so_luong_da_dung }}</span> /
                                <span>{{ $km->so_luong_toi_da !== null ? $km->so_luong_toi_da : 'Không giới hạn' }}</span>
                            </td>

                            <!-- Trạng thái -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $trangThai['class'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $trangThai['dot'] }} mr-1.5"></span>
                                    {{ $trangThai['nhan'] }}
                                </span>
                            </td>

                            <!-- Thao tác -->
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center space-x-1.5">
                                    <!-- Xem chi tiết -->
                                    <a href="{{ route('quan-tri.khuyen-mai.show', $km) }}" class="p-1.5 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Xem chi tiết">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>

                                    @if (Auth::user()->coQuyenSuaKhuyenMai($km))
                                        <!-- Sửa -->
                                        <a href="{{ route('quan-tri.khuyen-mai.edit', $km) }}" class="p-1.5 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Chỉnh sửa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>

                                        <!-- Bật / Tắt trạng thái -->
                                        <form
                                            action="{{ route('quan-tri.khuyen-mai.destroy', $km) }}"
                                            method="POST"
                                            class="inline"
                                            data-confirm="Bạn có chắc chắn muốn {{ $km->dang_hoat_dong ? 'ngừng hoạt động' : 'kích hoạt lại' }} mã '{{ $km->ma_code }}'?" data-confirm-title="Xác nhận đổi trạng thái khuyến mãi" data-confirm-btn="{{ $km->dang_hoat_dong ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}" data-confirm-variant="{{ $km->dang_hoat_dong ? 'warning' : 'primary' }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 {{ $km->dang_hoat_dong ? 'text-gray-600 hover:text-rose-600 hover:bg-rose-50' : 'text-gray-600 hover:text-emerald-600 hover:bg-emerald-50' }} rounded-lg transition cursor-pointer"
                                                title="{{ $km->dang_hoat_dong ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}"
                                            >
                                                @if ($km->dang_hoat_dong)
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                                    </svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                @endif
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-500">
                                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                                <p class="text-base font-medium text-gray-700">Chưa có mã khuyến mãi nào.</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ request()->filled('tu_khoa') ? 'Không tìm thấy khuyến mãi phù hợp với từ khóa.' : 'Hãy tạo mã khuyến mãi đầu tiên để kích cầu đặt sân.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($danhSachKhuyenMai->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">
                {{ $danhSachKhuyenMai->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
