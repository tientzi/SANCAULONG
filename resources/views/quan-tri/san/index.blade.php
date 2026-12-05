@extends('layouts.quan-tri')

@section('tieu-de', 'Quản Lý Sân - ' . $coSo->ten_co_so)

@section('noi-dung')
<div class="space-y-6">
    <!-- Breadcrumb điều hướng phân cấp chuẩn -->
    <nav class="flex flex-wrap items-center text-sm text-gray-500 gap-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span class="text-gray-300">&rsaquo;</span>
        <a href="{{ route('quan-tri.co-so.index') }}" class="hover:text-emerald-600 transition">Cơ sở sân</a>
        <span class="text-gray-300">&rsaquo;</span>
        <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="font-medium text-gray-700 hover:text-emerald-600 transition truncate max-w-xs">{{ $coSo->ten_co_so }}</a>
        <span class="text-gray-300">&rsaquo;</span>
        <span class="text-emerald-700 font-semibold">Danh sách sân</span>
    </nav>

    <!-- Tiêu đề trang & Nút hành động -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h2 class="text-2xl font-bold text-gray-800">Danh Sách Sân Cầu Lông</h2>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                    {{ $coSo->ten_co_so }}
                </span>
            </div>
            <p class="text-sm text-gray-500 mt-1">Quản lý các sân thi đấu thuộc cơ sở (Mã CS: <span class="font-mono">{{ $coSo->ma_co_so_code }}</span>).</p>
        </div>

        <div class="flex items-center space-x-3">
            <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Chi tiết cơ sở</span>
            </a>

            @if (Auth::user()->isAdmin() || (Auth::user()->isOwner() && (int)$coSo->ma_chu_san === (int)Auth::id()))
                <a href="{{ route('quan-tri.san.create', $coSo) }}" class="inline-flex items-center space-x-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2 rounded-lg shadow-sm transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Thêm sân mới</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Thanh tìm kiếm & lọc -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <form action="{{ route('quan-tri.san.index', $coSo) }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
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
                    placeholder="Tìm theo mã hoặc tên sân..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
            </div>

            <div>
                <select name="trang_thai" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="HOAT_DONG" {{ request('trang_thai') === 'HOAT_DONG' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="TAM_KHOA" {{ request('trang_thai') === 'TAM_KHOA' ? 'selected' : '' }}>Tạm khóa</option>
                    <option value="NGUNG_HOAT_DONG" {{ request('trang_thai') === 'NGUNG_HOAT_DONG' ? 'selected' : '' }}>Ngừng hoạt động</option>
                </select>
            </div>

            <div class="flex items-center space-x-2">
                <button type="submit" class="flex-1 bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition cursor-pointer">
                    Lọc
                </button>
                @if (request()->hasAny(['tu_khoa', 'trang_thai', 'loai_san']))
                    <a href="{{ route('quan-tri.san.index', $coSo) }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm font-medium transition">
                        Đặt lại
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Bảng danh sách sân -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase text-xs tracking-wider">
                        <th class="px-5 py-3.5 text-center w-20">Số sân</th>
                        <th class="px-5 py-3.5">Mã & Tên sân</th>
                        <th class="px-5 py-3.5">Loại sân</th>
                        <th class="px-5 py-3.5">Mặt sân</th>
                        <th class="px-5 py-3.5 text-center">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse ($danhSachSan as $san)
                        <tr class="hover:bg-gray-50/75 transition">
                            <!-- Số sân -->
                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 font-bold text-sm">
                                    {{ $san->so_san }}
                                </span>
                            </td>

                            <!-- Mã & Tên sân -->
                            <td class="px-5 py-4">
                                <div class="font-bold text-gray-900">{{ $san->ten_san }}</div>
                                <div class="text-xs text-gray-500 font-mono mt-0.5">{{ $san->ma_san_code }}</div>
                            </td>

                            <!-- Loại sân -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($san->loai_san === 'TRONG_NHA')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Trong nhà
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        Ngoài trời
                                    </span>
                                @endif
                            </td>

                            <!-- Loại mặt sân -->
                            <td class="px-5 py-4 text-gray-600">
                                {{ $san->loai_mat_san ?? '---' }}
                            </td>

                            <!-- Trạng thái -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($san->trang_thai === 'HOAT_DONG')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        Hoạt động
                                    </span>
                                @elseif ($san->trang_thai === 'TAM_KHOA')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>
                                        Tạm khóa
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                                        Ngừng hoạt động
                                    </span>
                                @endif
                            </td>

                            <!-- Thao tác -->
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center space-x-1.5">
                                    <!-- Xem chi tiết -->
                                    <a href="{{ route('quan-tri.san.show', [$coSo, $san]) }}" class="p-1.5 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Xem chi tiết">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>

                                    <!-- Bảng giá sân -->
                                    <a href="{{ route('quan-tri.bang-gia.index', [$coSo, $san]) }}" class="p-1.5 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Bảng giá sân">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </a>

                                    @if (Auth::user()->isAdmin() || (Auth::user()->isOwner() && (int)$coSo->ma_chu_san === (int)Auth::id()))
                                        <!-- Sửa -->
                                        <a href="{{ route('quan-tri.san.edit', [$coSo, $san]) }}" class="p-1.5 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Chỉnh sửa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>

                                        <!-- Bật / Tắt trạng thái sân -->
                                        <form
                                            action="{{ route('quan-tri.san.destroy', [$coSo, $san]) }}"
                                            method="POST"
                                            class="inline"
                                            data-confirm="Bạn có chắc chắn muốn {{ $san->trang_thai === 'HOAT_DONG' ? 'ngừng hoạt động' : 'kích hoạt lại hoạt động' }} sân '{{ $san->ten_san }}'?" data-confirm-title="Xác nhận đổi trạng thái sân" data-confirm-btn="{{ $san->trang_thai === 'HOAT_DONG' ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}" data-confirm-variant="{{ $san->trang_thai === 'HOAT_DONG' ? 'danger' : 'primary' }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 {{ $san->trang_thai === 'HOAT_DONG' ? 'text-gray-600 hover:text-rose-600 hover:bg-rose-50' : 'text-gray-600 hover:text-emerald-600 hover:bg-emerald-50' }} rounded-lg transition cursor-pointer"
                                                title="{{ $san->trang_thai === 'HOAT_DONG' ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}"
                                            >
                                                @if ($san->trang_thai === 'HOAT_DONG')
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
                            <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                </svg>
                                <p class="text-base font-medium text-gray-700">Cơ sở này chưa có sân nào.</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ request()->filled('tu_khoa') ? 'Không tìm thấy sân phù hợp với bộ lọc.' : 'Hãy thêm sân đầu tiên để bắt đầu đón khách đặt lịch.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($danhSachSan->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">
                {{ $danhSachSan->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
