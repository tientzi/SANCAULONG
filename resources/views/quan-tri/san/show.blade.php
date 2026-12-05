@extends('layouts.quan-tri')

@section('tieu-de', 'Chi Tiết Sân - ' . $san->ten_san)

@section('noi-dung')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb điều hướng -->
    <nav class="flex items-center text-sm text-gray-500 space-x-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span>&bull;</span>
        <a href="{{ route('quan-tri.co-so.index') }}" class="hover:text-emerald-600 transition">Cơ sở sân</a>
        <span>&bull;</span>
        <a href="{{ route('quan-tri.san.index', $coSo) }}" class="hover:text-emerald-600 transition">{{ $coSo->ten_co_so }}</a>
        <span>&bull;</span>
        <span class="text-emerald-600 font-semibold">{{ $san->ten_san }}</span>
    </nav>

    <!-- Header thông tin & Điều hướng -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 font-extrabold text-base">
                    {{ $san->so_san }}
                </span>
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">{{ $san->ten_san }}</h2>
                    <p class="text-xs text-gray-500 font-mono mt-0.5">Mã sân: {{ $san->ma_san_code }} &bull; Cơ sở: {{ $coSo->ten_co_so }}</p>
                </div>
            </div>
        </div>

        <div class="flex items-center space-x-3">
            <a href="{{ route('quan-tri.san.index', $coSo) }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Danh sách sân</span>
            </a>

            @if (Auth::user()->isAdmin() || (Auth::user()->isOwner() && (int)$coSo->ma_chu_san === (int)Auth::id()))
                <a href="{{ route('quan-tri.san.edit', [$coSo, $san]) }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Chỉnh sửa</span>
                </a>

                <form
                    action="{{ route('quan-tri.san.destroy', [$coSo, $san]) }}"
                    method="POST"
                    class="inline"
                    data-confirm="Bạn có chắc chắn muốn {{ $san->trang_thai === 'HOAT_DONG' ? 'ngừng hoạt động' : 'kích hoạt lại hoạt động' }} sân này?" data-confirm-title="Xác nhận đổi trạng thái sân" data-confirm-btn="{{ $san->trang_thai === 'HOAT_DONG' ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}" data-confirm-variant="{{ $san->trang_thai === 'HOAT_DONG' ? 'danger' : 'primary' }}"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex items-center space-x-1.5 {{ $san->trang_thai === 'HOAT_DONG' ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200' }} px-3.5 py-2 rounded-lg text-sm font-medium transition cursor-pointer"
                    >
                        <span>{{ $san->trang_thai === 'HOAT_DONG' ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Thông tin chi tiết -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Thông tin sân chính -->
        <div class="md:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
            <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-3">Chi Tiết Sân Thi Đấu</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="text-gray-500 block text-xs">Trạng thái:</span>
                    <div class="mt-1">
                        @if ($san->trang_thai === 'HOAT_DONG')
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                Đang hoạt động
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
                    </div>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Loại sân:</span>
                    <span class="font-medium text-gray-800 mt-1 inline-block">
                        {{ $san->loai_san === 'TRONG_NHA' ? 'Trong nhà (Tiêu chuẩn)' : 'Ngoài trời' }}
                    </span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Chất liệu mặt sân:</span>
                    <span class="font-medium text-gray-800 mt-1 inline-block">
                        {{ $san->loai_mat_san ?? 'Chưa cập nhật' }}
                    </span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Số thứ tự:</span>
                    <span class="font-semibold text-gray-800 mt-1 inline-block">Sân {{ $san->so_san }}</span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Ngày khởi tạo:</span>
                    <span class="font-medium text-gray-800 mt-1 inline-block">
                        {{ $san->ngay_tao ? $san->ngay_tao->format('d/m/Y H:i') : '---' }}
                    </span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Cập nhật lần cuối:</span>
                    <span class="font-medium text-gray-800 mt-1 inline-block">
                        {{ $san->ngay_cap_nhat ? $san->ngay_cap_nhat->format('d/m/Y H:i') : '---' }}
                    </span>
                </div>
            </div>

            @if ($san->mo_ta)
                <div class="pt-4 border-t border-gray-100">
                    <span class="text-gray-500 block text-xs mb-1">Mô tả / Ghi chú riêng của sân:</span>
                    <p class="text-sm text-gray-700 whitespace-pre-line bg-gray-50 p-3.5 rounded-lg border border-gray-200">
                        {{ $san->mo_ta }}
                    </p>
                </div>
            @endif
        </div>

        <!-- Thẻ tóm tắt Cơ sở trực thuộc -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-3 mb-4">Cơ Sở Trực Thuộc</h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <span class="text-gray-500 block text-xs">Tên cơ sở:</span>
                        <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="font-bold text-emerald-600 hover:text-emerald-700 hover:underline">
                            {{ $coSo->ten_co_so }}
                        </a>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Địa chỉ:</span>
                        <span class="text-gray-700">{{ $coSo->dia_chi }}, {{ $coSo->tinh_thanh }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Giờ hoạt động:</span>
                        <span class="font-mono text-xs font-semibold text-gray-800 bg-gray-100 px-2 py-0.5 rounded inline-block mt-0.5">
                            {{ substr($coSo->gio_mo_cua, 0, 5) }} &rarr; {{ substr($coSo->gio_dong_cua, 0, 5) }}
                        </span>
                    </div>
                    @if ($coSo->so_dien_thoai)
                        <div>
                            <span class="text-gray-500 block text-xs">Hotline:</span>
                            <span class="text-gray-700">{{ $coSo->so_dien_thoai }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Bảng giá sân (Gợi ý giai đoạn sau) -->
            <div class="bg-slate-50 rounded-xl border border-slate-200 p-5 text-center">
                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h4 class="text-sm font-bold text-gray-800">Cấu Hình Bảng Giá</h4>
                <p class="text-xs text-gray-500 mt-1">Cấu hình khung giờ và giá tiền cho sân này sẽ được kích hoạt ở giai đoạn Quản lý Bảng giá.</p>
            </div>
        </div>
    </div>
</div>
@endsection
