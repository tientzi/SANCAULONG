@extends('layouts.khach')

@section('tieu-de', ($coSoChinh?->ten_co_so ?? 'Sân Cầu Lông Ngôi Sao').' - Đặt sân trực tuyến')

@section('noi-dung')
@php
    $homNayStr = now()->toDateString();
    $ngayToiDaStr = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    {{-- Khối đầu trang: thông tin cơ sở + tìm lịch nhanh --}}
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium">
                        Đặt sân trực tuyến
                    </span>
                    @if ($coSoChinh)
                        <span>Mở cửa {{ substr((string) $coSoChinh->gio_mo_cua, 0, 5) }} – {{ substr((string) $coSoChinh->gio_dong_cua, 0, 5) }} hằng ngày</span>
                    @endif
                    @if ($tongDanhGia > 0)
                        <span>· <strong class="text-amber-600">★ {{ number_format($diemTrungBinh, 1) }}/5</strong> ({{ $tongDanhGia }} đánh giá)</span>
                    @endif
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">
                    {{ $coSoChinh?->ten_co_so ?? 'Sân Cầu Lông Ngôi Sao' }}
                </h1>
                <p class="text-sm text-gray-600 leading-relaxed">
                    Hệ thống {{ $tongSanHoatDong }} sân cầu lông đang hoạt động, xem lịch trống theo khung 30 phút, giữ chỗ trực tuyến và check-in nhanh bằng mã QR.
                </p>
                @if ($coSoChinh)
                    @php
                        $diaChiDayDu = collect([$coSoChinh->dia_chi, $coSoChinh->phuong_xa, $coSoChinh->tinh_thanh])
                            ->filter(fn ($v) => filled($v))
                            ->implode(', ');
                    @endphp
                    <p class="text-xs text-gray-500">
                        Địa chỉ: {{ $diaChiDayDu }}
                        @if ($coSoChinh->so_dien_thoai)
                            · Hotline: <a href="tel:{{ $coSoChinh->so_dien_thoai }}" class="text-emerald-700 font-medium hover:underline">{{ $coSoChinh->so_dien_thoai }}</a>
                        @endif
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap gap-2.5 shrink-0">
                <a href="{{ route('dat-san.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                    Đặt sân ngay
                </a>
                <a href="{{ route('lich-co-dinh.index') }}" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-800 text-sm font-medium transition">
                    Đăng ký Lịch cố định (-10%)
                </a>
            </div>
        </div>

        {{-- Thanh chọn cơ sở & ngày nhảy thẳng vào ma trận đặt sân --}}
        @if ($danhSachCoSo->isNotEmpty())
            <form method="GET" action="{{ route('dat-san.index') }}" class="pt-5 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label for="home_co_so" class="block text-xs font-medium text-gray-600 mb-1">Cơ sở</label>
                    <select id="home_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        @foreach ($danhSachCoSo as $cs)
                            <option value="{{ $cs->ma_co_so }}">{{ $cs->ten_co_so }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label for="home_ngay" class="block text-xs font-medium text-gray-600 mb-1">Ngày muốn chơi</label>
                    <input
                        type="date"
                        id="home_ngay"
                        name="ngay"
                        value="{{ $homNayStr }}"
                        min="{{ $homNayStr }}"
                        max="{{ $ngayToiDaStr }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white"
                    >
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="w-full px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-sm font-medium transition cursor-pointer">
                        Xem lịch trống &rarr;
                    </button>
                </div>
            </form>
        @endif
    </section>

    {{-- Bảng giá niêm yết 2 khung & Lối tắt tính năng --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-gray-900">Bảng giá niêm yết</h2>
                    <a href="{{ route('dat-san.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Xem lịch sân &rarr;</a>
                </div>
                @if ($dongGiaChinh)
                    <div class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between px-3.5 py-3 rounded-lg border border-gray-200 bg-gray-50">
                            <div>
                                <div class="font-medium text-gray-900">Giờ thường</div>
                                <div class="text-xs text-gray-500 font-mono">{{ $dongGiaChinh['gio_mo_cua'] }} – {{ $dongGiaChinh['gio_bat_dau_cao_diem'] }}</div>
                            </div>
                            <span class="font-bold text-emerald-700">{{ $tien($dongGiaChinh['gia_gio_thuong']) }}/giờ</span>
                        </div>
                        <div class="flex items-center justify-between px-3.5 py-3 rounded-lg border border-gray-200 bg-gray-50">
                            <div>
                                <div class="font-medium text-gray-900">Giờ cao điểm</div>
                                <div class="text-xs text-gray-500 font-mono">{{ $dongGiaChinh['gio_bat_dau_cao_diem'] }} – {{ $dongGiaChinh['gio_dong_cua'] }}</div>
                            </div>
                            <span class="font-bold text-gray-900">{{ $tien($dongGiaChinh['gia_gio_cao_diem']) }}/giờ</span>
                        </div>
                    </div>
                @endif
            </div>
            <p class="text-xs text-gray-500 pt-2 border-t border-gray-100">
                Đồng giá toàn bộ sân (ngày thường &amp; cuối tuần như nhau). Ngày lễ tăng 20%. Lịch cố định tính giá ngày thường cả ngày lễ và giảm 10%.
            </p>
        </div>

        <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <a href="{{ route('dat-san.index') }}" class="bg-white rounded-xl border border-gray-200 hover:border-emerald-400 shadow-sm p-5 flex flex-col justify-between gap-3 transition group">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 group-hover:text-emerald-700">Đặt sân theo khung giờ</h3>
                    <p class="text-xs text-gray-500 mt-1">Chọn trực tiếp các ô 30 phút trên ma trận, xem ngay tổng tiền và nhận mã VietQR.</p>
                </div>
                <span class="text-xs font-semibold text-emerald-700">Mở lịch đặt sân &rarr;</span>
            </a>

            <a href="{{ route('lich-co-dinh.index') }}" class="bg-white rounded-xl border border-gray-200 hover:border-emerald-400 shadow-sm p-5 flex flex-col justify-between gap-3 transition group">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 group-hover:text-emerald-700">Đăng ký Lịch cố định</h3>
                    <p class="text-xs text-gray-500 mt-1">Giữ sân cố định theo tuần/tháng, giảm 10% tổng hóa đơn và đồng giá ngày thường cả dịp lễ.</p>
                </div>
                <span class="text-xs font-semibold text-emerald-700">Đăng ký lịch cố định &rarr;</span>
            </a>

            <a href="{{ route('tich-diem.index') }}" class="bg-white rounded-xl border border-gray-200 hover:border-emerald-400 shadow-sm p-5 flex flex-col justify-between gap-3 transition group">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 group-hover:text-emerald-700">Tích điểm &amp; Đổi voucher</h3>
                    <p class="text-xs text-gray-500 mt-1">Tích điểm sau mỗi buổi chơi hoàn thành để đổi voucher giảm giá sân và dịch vụ.</p>
                </div>
                <span class="text-xs font-semibold text-emerald-700">Xem điểm &amp; voucher &rarr;</span>
            </a>

            <a href="{{ route('don-cua-toi.index') }}" class="bg-white rounded-xl border border-gray-200 hover:border-emerald-400 shadow-sm p-5 flex flex-col justify-between gap-3 transition group">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 group-hover:text-emerald-700">Đơn của tôi &amp; QR Check-in</h3>
                    <p class="text-xs text-gray-500 mt-1">Theo dõi trạng thái đơn, lấy mã QR check-in, đổi lịch hoặc tải hóa đơn PDF.</p>
                </div>
                <span class="text-xs font-semibold text-emerald-700">Mở danh sách đơn &rarr;</span>
            </a>
        </div>
    </section>

    {{-- Danh sách sân thực tế từ CSDL (bấm để đặt ngay) --}}
    <section id="thong-tin-san" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Danh sách sân</h2>
                <p class="text-xs text-gray-500 mt-0.5">Chọn cơ sở hoặc sân để xem khung giờ trống và đặt trực tuyến.</p>
            </div>
            <a href="{{ route('dat-san.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">Xem tất cả lịch trống &rarr;</a>
        </div>

        @forelse ($danhSachCoSo as $coSo)
            <div class="space-y-3">
                @if ($danhSachCoSo->count() > 1)
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <strong class="text-gray-800">{{ $coSo->ten_co_so }}</strong>
                        <span class="text-xs text-gray-500">{{ $coSo->dia_chi }} · {{ substr((string) $coSo->gio_mo_cua, 0, 5) }}–{{ substr((string) $coSo->gio_dong_cua, 0, 5) }}</span>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($coSo->sans as $san)
                        @php
                            $sanHoatDong = $san->trang_thai === \App\Models\San::TRANG_THAI_HOAT_DONG;
                            $urlDatSan = route('dat-san.index', ['ma_co_so' => $coSo->ma_co_so]);
                        @endphp
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex flex-col justify-between gap-4 {{ $sanHoatDong ? 'hover:border-emerald-400 transition' : 'opacity-70' }}">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-base font-bold text-gray-900">{{ $san->ten_san }}</h3>
                                    <span class="px-2 py-0.5 rounded text-[11px] font-medium {{ $san->loai_san === 'TRONG_NHA' ? 'bg-gray-100 text-gray-700' : 'bg-amber-50 text-amber-800' }}">
                                        {{ $san->loai_san === 'TRONG_NHA' ? 'Trong nhà' : 'Ngoài trời' }}
                                    </span>
                                </div>
                                <dl class="text-xs text-gray-600 space-y-1">
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-gray-500">Mặt sân:</dt>
                                        <dd class="font-medium text-gray-800 text-right">{{ $san->loai_mat_san ?: 'Tiêu chuẩn' }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-gray-500">Trạng thái:</dt>
                                        <dd class="font-medium {{ $sanHoatDong ? 'text-emerald-700' : 'text-amber-700' }}">
                                            {{ $sanHoatDong ? 'Đang hoạt động' : ($san->trang_thai === 'TAM_KHOA' ? 'Tạm bảo trì' : 'Ngừng hoạt động') }}
                                        </dd>
                                    </div>
                                </dl>
                                @if ($san->ghi_chu)
                                    <p class="text-xs text-gray-500 line-clamp-2">{{ $san->ghi_chu }}</p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-gray-100">
                                @if ($sanHoatDong)
                                    <a href="{{ $urlDatSan }}" class="block w-full text-center px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 hover:border-emerald-600 text-xs font-semibold transition">
                                        Xem lịch &amp; Đặt sân &rarr;
                                    </a>
                                @else
                                    <span class="block w-full text-center px-3 py-2 rounded-lg bg-gray-100 text-gray-500 text-xs font-medium">
                                        Tạm ngưng nhận đặt
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-sm text-gray-500">
                Hiện chưa có cơ sở sân nào đang mở đặt trực tuyến.
            </div>
        @endforelse
    </section>

    {{-- Dịch vụ đi kèm tại sân (đọc thật từ DB) --}}
    @if ($dichVus->isNotEmpty())
        <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Dịch vụ đi kèm tại sân</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Có thể chọn kèm ngay khi đặt sân hoặc gọi thêm trực tiếp tại quầy.</p>
                </div>
                <a href="{{ route('dat-san.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Đặt kèm khi đặt sân &rarr;</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($dichVus as $dv)
                    <div class="rounded-lg border border-gray-200 px-4 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-gray-900 truncate">{{ $dv->ten_dich_vu }}</div>
                            @if ($dv->mo_ta)
                                <div class="text-xs text-gray-500 truncate">{{ $dv->mo_ta }}</div>
                            @endif
                        </div>
                        <div class="text-xs font-semibold text-emerald-700 whitespace-nowrap">
                            {{ $tien($dv->don_gia) }}/{{ $dv->don_vi }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
