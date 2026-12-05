@extends('layouts.quan-tri')

@section('tieu-de', 'Quản Lý Ngày Đặc Biệt & Ngày Lễ')

@section('noi-dung')
<div class="space-y-6">
    <!-- Tiêu đề trang & Nút thêm mới -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Quản Lý Ngày Đặc Biệt & Ngày Lễ</h2>
            <p class="text-sm text-gray-500 mt-1">Các ngày áp dụng biểu phí riêng hoặc bảng giá ngày lễ cho toàn hệ thống.</p>
        </div>

        @if (Auth::user()->isAdmin() || Auth::user()->isOwner())
            <a href="{{ route('quan-tri.ngay-dac-biet.create') }}" class="inline-flex items-center justify-center space-x-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2.5 rounded-lg shadow-sm transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Thêm ngày mới</span>
            </a>
        @endif
    </div>

    <!-- Thanh chuyển đổi chế độ xem & Tìm kiếm -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
        <!-- Tab chuyển đổi phạm vi ngày -->
        <div class="inline-flex p-1 bg-gray-100 rounded-lg text-xs font-semibold">
            <a
                href="{{ route('quan-tri.ngay-dac-biet.index') }}"
                class="px-3.5 py-1.5 rounded-md transition {{ ! $xemTatCa ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}"
            >
                Hôm nay trở đi
            </a>
            <a
                href="{{ route('quan-tri.ngay-dac-biet.index', ['tat_ca' => 1]) }}"
                class="px-3.5 py-1.5 rounded-md transition {{ $xemTatCa ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}"
            >
                Xem cả ngày đã qua
            </a>
        </div>

        <!-- Bộ lọc & Tìm kiếm -->
        <form action="{{ route('quan-tri.ngay-dac-biet.index') }}" method="GET" class="flex flex-1 sm:max-w-md gap-2 w-full">
            @if ($xemTatCa)
                <input type="hidden" name="tat_ca" value="1">
            @endif

            <input
                type="text"
                name="tu_khoa"
                value="{{ request('tu_khoa') }}"
                placeholder="Tìm theo tên ngày..."
                class="w-full px-3.5 py-1.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
            >

            <select name="loai_ngay" class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <option value="">-- Tất cả loại --</option>
                <option value="NGAY_LE" {{ request('loai_ngay') === 'NGAY_LE' ? 'selected' : '' }}>Ngày lễ</option>
                <option value="NGAY_DAC_BIET" {{ request('loai_ngay') === 'NGAY_DAC_BIET' ? 'selected' : '' }}>Ngày đặc biệt</option>
            </select>

            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-3.5 py-1.5 rounded-lg text-sm font-medium transition cursor-pointer">
                Lọc
            </button>
        </form>
    </div>

    <!-- Bảng dữ liệu ngày đặc biệt -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase text-xs tracking-wider">
                        <th class="px-5 py-3.5">Ngày</th>
                        <th class="px-5 py-3.5">Tên ngày</th>
                        <th class="px-5 py-3.5">Phạm vi</th>
                        <th class="px-5 py-3.5 text-center">Phân loại</th>
                        <th class="px-5 py-3.5 text-center">Áp dụng giá lễ</th>
                        <th class="px-5 py-3.5">Ghi chú</th>
                        <th class="px-5 py-3.5 text-center">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse ($danhSachNgay as $ngayItem)
                        @php
                            $chuoiNgay = $ngayItem->getRawOriginal('ngay');
                            $laNgayDaQua = $chuoiNgay < $homNay;
                            $carbonNgay = \Carbon\Carbon::parse($chuoiNgay)->locale('vi');
                        @endphp
                        <tr class="{{ $laNgayDaQua ? 'opacity-60 bg-gray-50/75' : 'hover:bg-gray-50/75' }} transition">
                            <!-- Ngày & Thứ trong tuần -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 flex items-center space-x-2">
                                    <span class="font-mono">{{ $carbonNgay->format('d/m/Y') }}</span>
                                    @if ($laNgayDaQua)
                                        <span class="text-[10px] font-semibold uppercase bg-gray-200 text-gray-600 px-1.5 py-0.5 rounded">Đã qua</span>
                                    @elseif ($chuoiNgay === $homNay)
                                        <span class="text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded">Hôm nay</span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500 capitalize mt-0.5">
                                    {{ $carbonNgay->isoFormat('dddd') }}
                                </div>
                            </td>

                            <!-- Tên ngày -->
                            <td class="px-5 py-4 font-semibold text-gray-900">
                                {{ $ngayItem->ten_ngay }}
                            </td>

                            <!-- Phạm vi -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($ngayItem->laToanHeThong())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Toàn hệ thống
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200">
                                        {{ $ngayItem->ten_pham_vi }}
                                    </span>
                                @endif
                            </td>

                            <!-- Loại ngày -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($ngayItem->loai_ngay === 'NGAY_LE')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                        Ngày lễ
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                        Ngày đặc biệt
                                    </span>
                                @endif
                            </td>

                            <!-- Áp dụng giá lễ -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($ngayItem->ap_dung_gia_ngay_le)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Có (Giá lễ)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                        Không
                                    </span>
                                @endif
                            </td>

                            <!-- Ghi chú -->
                            <td class="px-5 py-4 max-w-xs truncate text-xs text-gray-500" title="{{ $ngayItem->ghi_chu }}">
                                {{ $ngayItem->ghi_chu ?? '---' }}
                            </td>

                            <!-- Trạng thái -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($ngayItem->dang_hoat_dong)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        Hoạt động
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                                        Ngừng HĐ
                                    </span>
                                @endif
                            </td>

                            <!-- Thao tác -->
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center space-x-1.5">
                                    <!-- Xem chi tiết -->
                                    <a href="{{ route('quan-tri.ngay-dac-biet.show', $ngayItem) }}" class="p-1.5 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Xem chi tiết">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>

                                    @if (Auth::user()->coQuyenSuaNgayDacBiet($ngayItem))
                                        <!-- Chỉnh sửa -->
                                        <a href="{{ route('quan-tri.ngay-dac-biet.edit', $ngayItem) }}" class="p-1.5 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Chỉnh sửa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>

                                        <!-- Xóa hoặc Ngừng hoạt động -->
                                        <form
                                            action="{{ route('quan-tri.ngay-dac-biet.destroy', $ngayItem) }}"
                                            method="POST"
                                            class="inline"
                                            data-confirm="{{ $laNgayDaQua ? 'Ngày này đã qua trong quá khứ. Bạn có chắc muốn NGỪNG HOẠT ĐỘNG để bảo toàn dữ liệu?' : 'Bạn có chắc chắn muốn XÓA HẲN ngày đặc biệt này? Thao tác không thể hoàn tác.' }}" data-confirm-title="{{ $laNgayDaQua ? 'Xác nhận ngừng hoạt động' : 'Xác nhận xóa ngày đặc biệt' }}" data-confirm-btn="{{ $laNgayDaQua ? 'Ngừng hoạt động' : 'Xóa hẳn' }}" data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 {{ $laNgayDaQua ? 'text-gray-500 hover:text-amber-600 hover:bg-amber-50' : 'text-gray-600 hover:text-rose-600 hover:bg-rose-50' }} rounded-lg transition cursor-pointer"
                                                title="{{ $laNgayDaQua ? 'Ngừng hoạt động' : 'Xóa ngày đặc biệt' }}"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <p class="text-base font-medium text-gray-700">Chưa có ngày đặc biệt nào.</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ ! $xemTatCa ? 'Không có ngày lễ/đặc biệt nào sắp tới. Bạn có thể bấm "Xem cả ngày đã qua" hoặc thêm ngày mới.' : 'Không tìm thấy ngày nào phù hợp.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($danhSachNgay->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">
                {{ $danhSachNgay->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
