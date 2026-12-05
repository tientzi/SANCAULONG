@extends('layouts.quan-tri')

@section('tieu-de', 'Chi Tiết Cơ Sở Sân - ' . $coSo->ten_co_so)

@section('noi-dung')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb phân cấp chuẩn -->
    <nav class="flex flex-wrap items-center text-sm text-gray-500 gap-2">
        <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
        <span class="text-gray-300">&rsaquo;</span>
        <a href="{{ route('quan-tri.co-so.index') }}" class="hover:text-emerald-600 transition">Cơ sở sân</a>
        <span class="text-gray-300">&rsaquo;</span>
        <span class="text-emerald-700 font-semibold truncate max-w-xs">{{ $coSo->ten_co_so }}</span>
    </nav>

    <!-- Header thông tin & Điều hướng -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h2 class="text-2xl font-bold text-gray-800">{{ $coSo->ten_co_so }}</h2>
                @if ($coSo->dang_hoat_dong)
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
            <p class="text-sm text-gray-500 mt-1 font-mono">Mã cơ sở: {{ $coSo->ma_co_so_code }}</p>
        </div>

        <div class="flex items-center space-x-3">
            <a href="{{ route('quan-tri.co-so.index') }}" class="inline-flex items-center space-x-1.5 text-gray-600 hover:text-gray-900 bg-white hover:bg-gray-50 px-3.5 py-2 rounded-lg border border-gray-300 text-sm font-medium transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Danh sách cơ sở</span>
            </a>

            @if (Auth::user()->isAdmin() || (Auth::user()->isOwner() && (int)$coSo->ma_chu_san === (int)Auth::id()))
                <a href="{{ route('quan-tri.co-so.edit', $coSo) }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Chỉnh sửa</span>
                </a>

                <form
                    action="{{ route('quan-tri.co-so.destroy', $coSo) }}"
                    method="POST"
                    class="inline"
                    data-confirm="Bạn có chắc chắn muốn {{ $coSo->dang_hoat_dong ? 'ngừng hoạt động' : 'kích hoạt lại' }} cơ sở này?"
                    data-confirm-title="Xác nhận đổi trạng thái cơ sở"
                    data-confirm-btn="{{ $coSo->dang_hoat_dong ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}"
                    data-confirm-variant="{{ $coSo->dang_hoat_dong ? 'danger' : 'primary' }}"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex items-center space-x-1.5 {{ $coSo->dang_hoat_dong ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200' }} px-3.5 py-2 rounded-lg text-sm font-medium transition cursor-pointer"
                    >
                        <span>{{ $coSo->dang_hoat_dong ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Thanh kiểm tra tiến độ thiết lập cơ sở 4 bước -->
    @php
        $sanHoatDongs = $coSo->sans->where('trang_thai', 'HOAT_DONG');
        $sanChuaCoGia = $sanHoatDongs->filter(fn ($s) => (int) ($s->so_bang_gia_hieu_luc ?? 0) === 0);
        $sanDauThieuGia = $sanChuaCoGia->first();
        $sanDauTien = $sanHoatDongs->first() ?? $coSo->sans->first();
        $buocSetupCoSo = [
            [
                'so' => 1,
                'ten' => 'Thông tin cơ sở',
                'xong' => (bool) $coSo->dang_hoat_dong,
                'mo_ta' => $coSo->dang_hoat_dong ? 'Mở cửa '.substr($coSo->gio_mo_cua, 0, 5).'–'.substr($coSo->gio_dong_cua, 0, 5) : 'Cơ sở đang tạm ngừng',
                'url' => route('quan-tri.co-so.edit', $coSo),
                'nut' => 'Chỉnh sửa',
            ],
            [
                'so' => 2,
                'ten' => 'Tạo sân hoạt động',
                'xong' => $sanHoatDongs->isNotEmpty(),
                'mo_ta' => $sanHoatDongs->isNotEmpty() ? $sanHoatDongs->count().' sân đang hoạt động' : 'Chưa có sân hoạt động',
                'url' => route('quan-tri.san.index', $coSo),
                'nut' => $sanHoatDongs->isNotEmpty() ? 'Quản lý sân' : '+ Thêm sân',
            ],
            [
                'so' => 3,
                'ten' => 'Bảng giá cho từng sân',
                'xong' => $sanHoatDongs->isNotEmpty() && $sanChuaCoGia->isEmpty(),
                'mo_ta' => $sanHoatDongs->isEmpty()
                    ? 'Tạo sân ở bước 2 trước'
                    : ($sanChuaCoGia->isEmpty() ? 'Đủ bảng giá cho mọi sân' : 'Còn '.$sanChuaCoGia->count().' sân chưa có giá!'),
                'url' => $sanDauThieuGia
                    ? route('quan-tri.bang-gia.index', [$coSo, $sanDauThieuGia])
                    : ($sanDauTien ? route('quan-tri.bang-gia.index', [$coSo, $sanDauTien]) : route('quan-tri.san.index', $coSo)),
                'nut' => $sanChuaCoGia->isNotEmpty() ? 'Thiết lập giá →' : 'Xem bảng giá',
            ],
            [
                'so' => 4,
                'ten' => 'Dịch vụ đi kèm',
                'xong' => ($soDichVuHoatDong ?? 0) > 0,
                'mo_ta' => ($soDichVuHoatDong ?? 0) > 0 ? $soDichVuHoatDong.' dịch vụ đang bật' : 'Chưa cấu hình dịch vụ',
                'url' => route('quan-tri.dich-vu.index', ['ma_co_so' => $coSo->ma_co_so]),
                'nut' => 'Quản lý dịch vụ',
            ],
        ];
        $soXongCoSo = collect($buocSetupCoSo)->where('xong', true)->count();
    @endphp
    <div class="bg-white rounded-xl border {{ $soXongCoSo === 4 ? 'border-emerald-200' : 'border-amber-300' }} shadow-sm p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-gray-800">Tiến độ sẵn sàng nhận đặt sân ({{ $soXongCoSo }}/4 bước)</h3>
                <p class="text-xs text-gray-500">Thiết lập theo trình tự từ trái sang phải để khách hàng đặt sân không bị lỗi thiếu bảng giá.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $soXongCoSo === 4 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $soXongCoSo === 4 ? '✓ Sẵn sàng vận hành' : 'Còn bước chưa xong' }}
            </span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ($buocSetupCoSo as $b)
                <div class="rounded-lg border p-3 flex flex-col justify-between gap-2 {{ $b['xong'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }}">
                    <div>
                        <div class="flex items-center justify-between text-[11px] font-bold {{ $b['xong'] ? 'text-emerald-700' : 'text-amber-700' }}">
                            <span>Bước {{ $b['so'] }}</span>
                            <span>{{ $b['xong'] ? '✓ Xong' : '● Cần làm' }}</span>
                        </div>
                        <div class="text-sm font-semibold text-gray-900 mt-0.5">{{ $b['ten'] }}</div>
                        <div class="text-xs text-gray-600 mt-0.5">{{ $b['mo_ta'] }}</div>
                    </div>
                    <a href="{{ $b['url'] }}" class="text-xs font-semibold {{ $b['xong'] ? 'text-emerald-700 hover:underline' : 'text-amber-800 hover:underline' }}">{{ $b['nut'] }}</a>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Thông tin chi tiết dạng Card -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Cột thông tin chính -->
        <div class="md:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
            <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-3">Thông Tin Chung</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="text-gray-500 block text-xs">Địa chỉ chi tiết:</span>
                    <span class="font-medium text-gray-800">{{ $coSo->dia_chi }}</span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Khu vực:</span>
                    <span class="font-medium text-gray-800">{{ $coSo->phuong_xa ? $coSo->phuong_xa . ', ' : '' }}{{ $coSo->tinh_thanh }}</span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Thời gian hoạt động mỗi ngày:</span>
                    <span class="font-mono font-medium text-gray-900 bg-gray-100 px-2 py-0.5 rounded inline-block mt-0.5">
                        {{ substr($coSo->gio_mo_cua, 0, 5) }} &rarr; {{ substr($coSo->gio_dong_cua, 0, 5) }}
                    </span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Số điện thoại liên hệ:</span>
                    <span class="font-medium text-gray-800">{{ $coSo->so_dien_thoai ?? 'Chưa cập nhật' }}</span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Ngày khởi tạo:</span>
                    <span class="font-medium text-gray-800">{{ $coSo->ngay_tao ? $coSo->ngay_tao->format('d/m/Y H:i') : '---' }}</span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs">Cập nhật lần cuối:</span>
                    <span class="font-medium text-gray-800">{{ $coSo->ngay_cap_nhat ? $coSo->ngay_cap_nhat->format('d/m/Y H:i') : '---' }}</span>
                </div>
            </div>

            @if ($coSo->mo_ta)
                <div class="pt-4 border-t border-gray-100">
                    <span class="text-gray-500 block text-xs mb-1">Mô tả / Ghi chú cơ sở:</span>
                    <p class="text-sm text-gray-700 whitespace-pre-line bg-gray-50 p-3.5 rounded-lg border border-gray-200">
                        {{ $coSo->mo_ta }}
                    </p>
                </div>
            @endif
        </div>

        <!-- Cột thông tin Chủ sân & Thống kê -->
        <div class="space-y-6">
            <!-- Thẻ Chủ sân -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-3 mb-4">Chủ Sân</h3>
                <div class="flex items-center space-x-3">
                    <div class="w-11 h-11 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($coSo->chuSan?->ho_ten ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-gray-900 truncate">{{ $coSo->chuSan?->ho_ten ?? '---' }}</div>
                        <div class="text-xs text-gray-500">{{ $coSo->chuSan?->so_dien_thoai }}</div>
                        <div class="text-xs text-gray-400 truncate">{{ $coSo->chuSan?->email ?? 'Không có email' }}</div>
                    </div>
                </div>
            </div>

            <!-- Thống kê sân con -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 text-center">
                <div class="text-3xl font-extrabold text-emerald-600">{{ $coSo->sans_count }}</div>
                <div class="text-sm font-medium text-gray-600 mt-1">Sân trực thuộc</div>
            </div>
        </div>
    </div>

    <!-- Danh sách sân con thuộc cơ sở này -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <h3 class="font-bold text-gray-800 text-base">Danh Sách Sân Trực Thuộc</h3>
                <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-2.5 py-1 rounded-full">
                    Tổng cộng: {{ $coSo->sans->count() }} sân
                </span>
            </div>
            <a href="{{ route('quan-tri.san.index', $coSo) }}" class="inline-flex items-center space-x-1.5 text-xs font-semibold text-emerald-600 hover:text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg border border-emerald-200 transition">
                <span>Quản lý chi tiết các sân &rarr;</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase text-xs">
                        <th class="px-5 py-3">Mã sân</th>
                        <th class="px-5 py-3">Tên sân</th>
                        <th class="px-5 py-3 text-center">Số thứ tự</th>
                        <th class="px-5 py-3">Loại sân</th>
                        <th class="px-5 py-3">Mặt sân</th>
                        <th class="px-5 py-3 text-center">Trạng thái</th>
                        <th class="px-5 py-3 text-right">Bảng giá</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse ($coSo->sans as $san)
                        <tr data-row-href="{{ route('quan-tri.bang-gia.index', [$coSo, $san]) }}" class="hover:bg-emerald-50/40 cursor-pointer transition">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-gray-900">{{ $san->ma_san_code }}</td>
                            <td class="px-5 py-3.5 font-medium text-gray-800">{{ $san->ten_san }}</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-gray-700">Sân {{ $san->so_san }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">
                                {{ $san->loai_san === 'TRONG_NHA' ? 'Trong nhà' : 'Ngoài trời' }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">{{ $san->loai_mat_san ?? '---' }}</td>
                            <td class="px-5 py-3.5 text-center">
                                @if ($san->trang_thai === 'HOAT_DONG')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                        Hoạt động
                                    </span>
                                @elseif ($san->trang_thai === 'TAM_KHOA')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                        Tạm khóa
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-rose-50 text-rose-700">
                                        Ngừng HĐ
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ((int) ($san->so_bang_gia_hieu_luc ?? 0) > 0)
                                    <a href="{{ route('quan-tri.bang-gia.index', [$coSo, $san]) }}" class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition">
                                        ✓ {{ $san->so_bang_gia_hieu_luc }} khung giá
                                    </a>
                                @else
                                    <a href="{{ route('quan-tri.bang-gia.index', [$coSo, $san]) }}" class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-semibold transition">
                                        Chưa có giá &rarr;
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-gray-500 text-xs">
                                Cơ sở này hiện chưa có sân nào được tạo.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
