@extends('layouts.quan-tri')

@section('tieu-de', 'Bảng giá sân: ' . $san->ten_san . ' - ' . $coSo->ten_co_so)

@section('noi-dung')
@php
    $nguoiDung = auth()->user();
    $coQuyenSua = $nguoiDung->isAdmin()
        || ($nguoiDung->isOwner() && (int) $coSo->ma_chu_san === (int) $nguoiDung->ma_nguoi_dung);
@endphp
<div class="space-y-6">
    {{-- Breadcrumb & Tiêu đề --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
                <span>/</span>
                <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="hover:text-emerald-600 transition">{{ $coSo->ten_co_so }}</a>
                <span>/</span>
                <a href="{{ route('quan-tri.san.index', $coSo) }}" class="hover:text-emerald-600 transition">Danh sách sân</a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Bảng giá: {{ $san->ten_san }}</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-3">
                <span>Bảng giá sân {{ $san->ten_san }}</span>
                <span class="text-xs px-2.5 py-1 rounded-full font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                    {{ $san->ma_san_code }}
                </span>
                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $san->loai_san === 'TRONG_NHA' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    {{ $san->loai_san === 'TRONG_NHA' ? 'Trong nhà' : 'Ngoài trời' }}
                </span>
            </h1>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('quan-tri.san.index', $coSo) }}" 
               class="inline-flex items-center px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm">
                Quay lại danh sách sân
            </a>
            @if($coQuyenSua)
                <a href="{{ route('quan-tri.bang-gia.create', [$coSo, $san]) }}" 
                   class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition shadow-sm">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Thêm khung giá
                </a>
            @endif
        </div>
    </div>

    {{-- Thông báo session flash --}}
    @if(session('thanh_cong'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span>{{ session('thanh_cong') }}</span>
            </div>
        </div>
    @endif

    @if(session('loi'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('loi') }}</span>
            </div>
        </div>
    @endif

    {{-- Cảnh báo độ phủ giờ của bảng giá --}}
    @if(!empty($canhBaoDoPhu))
        <div class="p-5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 shadow-sm space-y-3">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <div>
                    <h3 class="font-bold text-sm text-amber-900">
                        Cảnh báo độ phủ bảng giá (Thời gian cơ sở hoạt động: {{ substr((string)$coSo->gio_mo_cua, 0, 5) }} - {{ substr((string)$coSo->gio_dong_cua, 0, 5) }})
                    </h3>
                    <p class="text-xs text-amber-800 mt-0.5">
                        Bảng giá đang có khoảng hở so với giờ mở/đóng cửa của cơ sở. Khoảng hở chỉ gây lỗi khi khách đặt đúng khung giờ chưa có giá.
                    </p>
                </div>
            </div>

            <ul class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-1.5 pl-8 list-disc text-xs text-amber-900 font-medium">
                @foreach($canhBaoDoPhu as $canhBao)
                    <li>{{ $canhBao }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            <span>Bảng giá đã phủ kín toàn bộ thời gian hoạt động của cơ sở ({{ substr((string)$coSo->gio_mo_cua, 0, 5) }} - {{ substr((string)$coSo->gio_dong_cua, 0, 5) }}).</span>
        </div>
    @endif

    {{-- Lặp qua 3 loại ngày theo danh sách hằng số --}}
    @foreach ($danhSachLoaiNgay as $maLoaiNgay => $tenLoaiNgay)
        @php
            $nhomTheoNgay = $bangGiaNhom->get($maLoaiNgay);
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            {{-- Header loại ngày --}}
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="w-3 h-3 rounded-full {{ $maLoaiNgay === 'NGAY_THUONG' ? 'bg-blue-500' : ($maLoaiNgay === 'CUOI_TUAN' ? 'bg-emerald-500' : 'bg-rose-500') }}"></span>
                    <h2 class="text-base font-bold text-slate-800">{{ $tenLoaiNgay }}</h2>
                    <span class="text-xs text-slate-500 font-mono">({{ $maLoaiNgay }})</span>
                </div>
            </div>

            {{-- Nội dung 3 loại khách --}}
            <div class="p-6 divide-y divide-slate-100 space-y-6">
                @foreach ($danhSachLoaiKhach as $maLoaiKhach => $tenLoaiKhach)
                    @php
                        $danhSachGia = $nhomTheoNgay ? $nhomTheoNgay->get($maLoaiKhach) : null;
                    @endphp

                    <div class="{{ !$loop->first ? 'pt-6' : '' }}">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $maLoaiKhach === 'VANG_LAI' ? 'bg-amber-50 text-amber-800 border border-amber-200' : ($maLoaiKhach === 'THANH_VIEN' ? 'bg-blue-50 text-blue-800 border border-blue-200' : 'bg-purple-50 text-purple-800 border border-purple-200') }}">
                                    {{ $tenLoaiKhach }}
                                </span>
                                <span class="text-xs text-slate-400">({{ $maLoaiKhach }})</span>
                            </h3>
                        </div>

                        {{-- Bảng hiển thị khung giờ --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                            @if ($danhSachGia && $danhSachGia->isNotEmpty())
                                <table class="w-full text-left border-collapse text-sm">
                                    <thead>
                                        <tr class="bg-slate-50 text-slate-600 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                                            <th class="px-5 py-3">Khung giờ</th>
                                            <th class="px-5 py-3">Đơn giá</th>
                                            <th class="px-5 py-3">Hiệu lực áp dụng</th>
                                            <th class="px-5 py-3 text-center">Trạng thái</th>
                                            @if($coQuyenSua)
                                                <th class="px-5 py-3 text-right">Thao tác</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-slate-700">
                                        @foreach ($danhSachGia as $gia)
                                            <tr class="transition {{ !$gia->dang_hoat_dong ? 'opacity-60 bg-slate-50/50' : 'hover:bg-slate-50/75' }}">
                                                {{-- Khung giờ --}}
                                                <td class="px-5 py-3.5 whitespace-nowrap font-medium text-slate-900 font-mono">
                                                    {{ $gia->gio_bat_dau_hien_thi }} - {{ $gia->gio_ket_thuc_hien_thi }}
                                                </td>

                                                {{-- Đơn giá --}}
                                                <td class="px-5 py-3.5 whitespace-nowrap">
                                                    <span class="text-base font-bold text-emerald-600">
                                                        {{ number_format($gia->gia_moi_gio, 0, ',', '.') }} đ
                                                    </span>
                                                    <span class="text-xs text-slate-500">/giờ</span>
                                                </td>

                                                {{-- Hiệu lực --}}
                                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                                    @if ($gia->tu_ngay || $gia->den_ngay)
                                                        <span>{{ optional($gia->tu_ngay)->format('d/m/Y') ?? '...' }}</span>
                                                        <span class="text-slate-400 mx-1">đến</span>
                                                        <span>{{ optional($gia->den_ngay)->format('d/m/Y') ?? '...' }}</span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">
                                                            Vô thời hạn
                                                        </span>
                                                    @endif
                                                </td>

                                                {{-- Trạng thái --}}
                                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                                    @if ($gia->dang_hoat_dong)
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                                            Hoạt động
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                                            Ngừng áp dụng
                                                        </span>
                                                    @endif
                                                </td>

                                                {{-- Thao tác (ADMIN & OWNER) --}}
                                                @if($coQuyenSua)
                                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center space-x-1.5">
                                                            {{-- Sửa --}}
                                                            <a href="{{ route('quan-tri.bang-gia.edit', [$coSo, $san, $gia]) }}" 
                                                               class="p-1.5 text-slate-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" 
                                                               title="Chỉnh sửa khung giá">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                                </svg>
                                                            </a>

                                                            {{-- Bật / Tắt trạng thái --}}
                                                            <form action="{{ route('quan-tri.bang-gia.destroy', [$coSo, $san, $gia]) }}" 
                                                                  method="POST" 
                                                                  class="inline"
                                                                  data-confirm="Bạn có chắc muốn {{ $gia->dang_hoat_dong ? 'tạm ngừng' : 'kích hoạt lại' }} khung giá {{ $gia->gio_bat_dau_hien_thi }} - {{ $gia->gio_ket_thuc_hien_thi }}?" data-confirm-title="Xác nhận đổi trạng thái khung giá" data-confirm-btn="{{ $gia->dang_hoat_dong ? 'Tạm ngừng' : 'Kích hoạt lại' }}" data-confirm-variant="{{ $gia->dang_hoat_dong ? 'warning' : 'primary' }}">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" 
                                                                        class="p-1.5 {{ $gia->dang_hoat_dong ? 'text-slate-600 hover:text-rose-600 hover:bg-rose-50' : 'text-slate-600 hover:text-emerald-600 hover:bg-emerald-50' }} rounded-lg transition cursor-pointer"
                                                                        title="{{ $gia->dang_hoat_dong ? 'Tạm ngừng áp dụng' : 'Kích hoạt lại' }}">
                                                                    @if ($gia->dang_hoat_dong)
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
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="px-6 py-4 text-center text-sm text-slate-400 italic bg-slate-50/30">
                                    Chưa có khung giá
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection
