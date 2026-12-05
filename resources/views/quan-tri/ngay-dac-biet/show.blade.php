@extends('layouts.quan-tri')

@section('tieu-de', 'Chi Tiết Ngày Đặc Biệt - ' . $ngayDacBiet->ten_ngay)

@section('noi-dung')
@php
    $chuoiNgay = $ngayDacBiet->getRawOriginal('ngay');
    $homNay = now()->toDateString();
    $laNgayDaQua = $chuoiNgay < $homNay;
    $carbonNgay = \Carbon\Carbon::parse($chuoiNgay)->locale('vi');
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb điều hướng -->
    <nav class="flex items-center text-sm text-gray-500 space-x-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span>&bull;</span>
        <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="hover:text-emerald-600 transition">Ngày đặc biệt</a>
        <span>&bull;</span>
        <span class="text-emerald-600 font-semibold">{{ $ngayDacBiet->ten_ngay }}</span>
    </nav>

    <!-- Header thông tin & Điều hướng -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h2 class="text-2xl font-bold text-gray-800">{{ $ngayDacBiet->ten_ngay }}</h2>
                <p class="text-sm text-gray-500 mt-1">Phạm vi: <span class="font-semibold text-gray-700">{{ $ngayDacBiet->ten_pham_vi }}</span></p>
                @if ($ngayDacBiet->dang_hoat_dong)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                        Đang hoạt động
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                        Tạm ngừng hoạt động
                    </span>
                @endif
            </div>
            <p class="text-sm text-gray-500 mt-1">
                Ngày: <span class="font-bold text-gray-800 font-mono">{{ $carbonNgay->format('d/m/Y') }}</span>
                &bull; <span class="capitalize">{{ $carbonNgay->isoFormat('dddd') }}</span>
                @if ($laNgayDaQua)
                    <span class="text-xs text-gray-500 ml-1 font-semibold">(Đã qua)</span>
                @elseif ($chuoiNgay === $homNay)
                    <span class="text-xs text-emerald-600 font-bold ml-1">(Hôm nay)</span>
                @endif
            </p>
        </div>

        <div class="flex items-center space-x-3">
            <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Danh sách ngày</span>
            </a>

            @if (Auth::user()->coQuyenSuaNgayDacBiet($ngayDacBiet))
                <a href="{{ route('quan-tri.ngay-dac-biet.edit', $ngayDacBiet) }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Chỉnh sửa</span>
                </a>

                <form
                    action="{{ route('quan-tri.ngay-dac-biet.destroy', $ngayDacBiet) }}"
                    method="POST"
                    class="inline"
                    data-confirm="{{ $laNgayDaQua ? 'Ngày này đã qua trong quá khứ. Bạn có chắc muốn NGỪNG HOẠT ĐỘNG để bảo toàn dữ liệu?' : 'Bạn có chắc chắn muốn XÓA HẲN ngày đặc biệt này? Thao tác không thể hoàn tác.' }}" data-confirm-title="{{ $laNgayDaQua ? 'Xác nhận ngừng hoạt động' : 'Xác nhận xóa ngày đặc biệt' }}" data-confirm-btn="{{ $laNgayDaQua ? 'Ngừng hoạt động' : 'Xóa hẳn' }}" data-confirm-variant="danger"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex items-center space-x-1.5 {{ $laNgayDaQua ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200' : 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200' }} px-3.5 py-2 rounded-lg text-sm font-medium transition cursor-pointer"
                    >
                        <span>{{ $laNgayDaQua ? 'Ngừng hoạt động' : 'Xóa ngày đặc biệt' }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Thông tin chi tiết -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
        <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-3">Chi Tiết Cấu Hình</h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-sm">
            <div>
                <span class="text-gray-500 block text-xs">Ngày diễn ra:</span>
                <span class="font-bold text-gray-900 font-mono text-base">{{ $carbonNgay->format('d/m/Y') }}</span>
                <span class="text-xs text-gray-500 block capitalize">{{ $carbonNgay->isoFormat('dddd') }}</span>
            </div>

            <div>
                <span class="text-gray-500 block text-xs">Phân loại ngày:</span>
                <div class="mt-1">
                    @if ($ngayDacBiet->loai_ngay === 'NGAY_LE')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                            Ngày lễ
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                            Ngày đặc biệt
                        </span>
                    @endif
                </div>
            </div>

            <div>
                <span class="text-gray-500 block text-xs">Cơ chế áp dụng giá lễ:</span>
                <div class="mt-1">
                    @if ($ngayDacBiet->ap_dung_gia_ngay_le)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Có &bull; Tính theo biểu phí NGAY_LE
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                            Không áp dụng giá lễ
                        </span>
                    @endif
                </div>
            </div>

            <div>
                <span class="text-gray-500 block text-xs">Thời điểm tạo trên hệ thống:</span>
                <span class="font-medium text-gray-800 mt-1 inline-block">
                    {{ $ngayDacBiet->ngay_tao ? $ngayDacBiet->ngay_tao->format('d/m/Y H:i:s') : '---' }}
                </span>
            </div>
        </div>

        @if ($ngayDacBiet->ghi_chu)
            <div class="pt-4 border-t border-gray-100">
                <span class="text-gray-500 block text-xs mb-1">Ghi chú:</span>
                <p class="text-sm text-gray-700 whitespace-pre-line bg-gray-50 p-3.5 rounded-lg border border-gray-200">
                    {{ $ngayDacBiet->ghi_chu }}
                </p>
            </div>
        @endif
    </div>
</div>
@endsection
