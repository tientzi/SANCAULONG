@extends('layouts.khach')

@section('tieu-de', ($coSoChinh?->ten_co_so ?? 'Sân Cầu Lông Ngôi Sao').' - Đặt sân trực tuyến')

@section('noi-dung')
@php
    $homNayStr = now()->toDateString();
    $ngayToiDaStr = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $diaChiChinh = $coSoChinh
        ? collect([$coSoChinh->dia_chi, $coSoChinh->phuong_xa, $coSoChinh->tinh_thanh])->filter(fn ($v) => filled($v))->implode(', ')
        : null;
@endphp

{{-- 1. Phần mở đầu gọn: Giới thiệu cơ sở (trái) + Tra lịch nhanh (phải) --}}
<section class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-4">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                    @if ($coSoChinh)
                        <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Mở cửa {{ substr((string) $coSoChinh->gio_mo_cua, 0, 5) }} – {{ substr((string) $coSoChinh->gio_dong_cua, 0, 5) }}
                        </span>
                    @endif
                    <span>{{ $tongSanHoatDong }} sân đang hoạt động</span>
                    @if ($tongDanhGia > 0)
                        <span>· <strong class="text-amber-600">★ {{ number_format($diemTrungBinh, 1) }}/5</strong> ({{ $tongDanhGia }} đánh giá)</span>
                    @endif
                </div>

                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-gray-900">
                    {{ $coSoChinh?->ten_co_so ?? 'Sân Cầu Lông Ngôi Sao' }}
                </h1>

                <p class="text-sm sm:text-base text-gray-600 max-w-xl leading-relaxed">
                    Đặt sân cầu lông trực tuyến theo khung 30 phút, xem tình trạng sân trống theo thời gian thực và thanh toán giữ chỗ nhanh chóng.
                </p>

                @if ($diaChiChinh || $coSoChinh?->so_dien_thoai)
                    <div class="text-xs sm:text-sm text-gray-500 space-y-1">
                        @if ($diaChiChinh)
                            <div>{{ $diaChiChinh }}</div>
                        @endif
                        @if ($coSoChinh?->so_dien_thoai)
                            <div>
                                Hotline:
                                <a href="tel:{{ $coSoChinh->so_dien_thoai }}" class="text-gray-800 font-medium hover:text-emerald-700 hover:underline">
                                    {{ $coSoChinh->so_dien_thoai }}
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('dat-san.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                        Đặt sân ngay
                    </a>
                    <a href="{{ route('lich-co-dinh.index') }}" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium transition">
                        Đăng ký lịch cố định (-10%)
                    </a>
                </div>
            </div>

            {{-- Khung chọn nhanh cơ sở & ngày chơi --}}
            <div class="lg:col-span-5">
                @if ($danhSachCoSo->isNotEmpty())
                    <form method="GET" action="{{ route('dat-san.index') }}" class="bg-gray-50 rounded-xl border border-gray-200 p-5 space-y-4">
                        <div class="text-sm font-semibold text-gray-900">Kiểm tra lịch trống nhanh</div>

                        @if ($danhSachCoSo->count() > 1)
                            <div>
                                <label for="home_co_so" class="block text-xs font-medium text-gray-600 mb-1">Cơ sở</label>
                                <select id="home_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                                    @foreach ($danhSachCoSo as $cs)
                                        <option value="{{ $cs->ma_co_so }}">{{ $cs->ten_co_so }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="ma_co_so" value="{{ $coSoChinh->ma_co_so }}">
                        @endif

                        <div>
                            <label for="home_ngay" class="block text-xs font-medium text-gray-600 mb-1">Chọn ngày chơi</label>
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

                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-sm font-semibold transition cursor-pointer">
                            Xem lịch trống &rarr;
                        </button>

                        @if ($dongGiaChinh)
                            <div class="pt-3 border-t border-gray-200 flex items-center justify-between text-xs text-gray-600">
                                <span>Giờ thường: <strong class="text-gray-900">{{ $tien($dongGiaChinh['gia_gio_thuong']) }}/g</strong></span>
                                <span>Cao điểm: <strong class="text-gray-900">{{ $tien($dongGiaChinh['gia_gio_cao_diem']) }}/g</strong></span>
                            </div>
                        @endif
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
    {{-- 2. Danh sách sân (trọng tâm chính, bấm trực tiếp vào từng sân) --}}
    <section id="thong-tin-san" class="space-y-4">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Danh sách sân</h2>
                <p class="text-sm text-gray-500 mt-0.5">Chọn sân để mở lịch trống và đặt khung giờ phù hợp.</p>
            </div>
            <a href="{{ route('dat-san.index') }}" class="text-sm font-medium text-emerald-700 hover:underline whitespace-nowrap">
                Xem ma trận lịch &rarr;
            </a>
        </div>

        @forelse ($danhSachCoSo as $coSo)
            <div class="space-y-3">
                @if ($danhSachCoSo->count() > 1)
                    <div class="flex flex-wrap items-baseline justify-between gap-2 pt-2">
                        <h3 class="text-sm font-bold text-gray-800">{{ $coSo->ten_co_so }}</h3>
                        <span class="text-xs text-gray-500">{{ $coSo->dia_chi }} · {{ substr((string) $coSo->gio_mo_cua, 0, 5) }}–{{ substr((string) $coSo->gio_dong_cua, 0, 5) }}</span>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($coSo->sans as $san)
                        @php
                            $sanHoatDong = $san->trang_thai === \App\Models\San::TRANG_THAI_HOAT_DONG;
                            $soTrong = $soKhungTrongHomNay[$san->ma_san] ?? 0;
                            $urlDatSan = route('dat-san.index', ['ma_co_so' => $coSo->ma_co_so, 'ngay' => $homNayStr]);
                        @endphp
                        @if ($sanHoatDong)
                            <a href="{{ $urlDatSan }}" class="group bg-white rounded-xl border border-gray-200 hover:border-emerald-500 shadow-xs hover:shadow-sm p-5 flex flex-col justify-between gap-4 transition">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-base font-bold text-gray-900 group-hover:text-emerald-700 transition">{{ $san->ten_san }}</h3>
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-700">
                                            {{ $san->loai_san === 'TRONG_NHA' ? 'Trong nhà' : 'Ngoài trời' }}
                                        </span>
                                    </div>

                                    <div class="text-xs text-gray-600 space-y-1.5">
                                        <div class="flex justify-between gap-2">
                                            <span class="text-gray-500">Mặt sân</span>
                                            <span class="font-medium text-gray-800 text-right">{{ $san->loai_mat_san ?: 'Tiêu chuẩn' }}</span>
                                        </div>
                                        <div class="flex justify-between gap-2">
                                            <span class="text-gray-500">Hôm nay</span>
                                            @if ($soTrong > 0)
                                                <span class="font-medium text-emerald-700">Còn {{ $soTrong }} khung trống</span>
                                            @else
                                                <span class="text-gray-500">Hết khung hôm nay</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($san->ghi_chu)
                                        <p class="text-xs text-gray-500 line-clamp-2">{{ $san->ghi_chu }}</p>
                                    @endif
                                </div>

                                <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs font-semibold text-emerald-700">
                                    <span>Xem lịch &amp; Đặt sân</span>
                                    <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                                </div>
                            </a>
                        @else
                            <div class="bg-gray-50 rounded-xl border border-gray-200 p-5 flex flex-col justify-between gap-4 opacity-75">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-base font-bold text-gray-700">{{ $san->ten_san }}</h3>
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-gray-200 text-gray-600">
                                            {{ $san->loai_san === 'TRONG_NHA' ? 'Trong nhà' : 'Ngoài trời' }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-500 space-y-1.5">
                                        <div class="flex justify-between gap-2">
                                            <span>Mặt sân</span>
                                            <span class="text-gray-700">{{ $san->loai_mat_san ?: 'Tiêu chuẩn' }}</span>
                                        </div>
                                        <div class="flex justify-between gap-2">
                                            <span>Trạng thái</span>
                                            <span class="text-amber-700 font-medium">{{ $san->trang_thai === 'TAM_KHOA' ? 'Tạm bảo trì' : 'Ngừng hoạt động' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="pt-3 border-t border-gray-200 text-xs text-gray-500">Tạm ngưng nhận đặt</div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-sm text-gray-500">
                Hiện chưa có cơ sở sân nào đang mở đặt trực tuyến.
            </div>
        @endforelse
    </section>

    {{-- 3. Bảng giá niêm yết 2 mức & Dịch vụ đi kèm (song song 2 cột gọn gàng) --}}
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="text-base font-bold text-gray-900">Bảng giá niêm yết</h2>
                    <span class="text-xs text-gray-500">Áp dụng chung tất cả các sân</span>
                </div>
                @if ($dongGiaChinh)
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            <tr>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-gray-900">Giờ thường</div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $dongGiaChinh['gio_mo_cua'] }} – {{ $dongGiaChinh['gio_bat_dau_cao_diem'] }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-emerald-700 whitespace-nowrap">
                                    {{ $tien($dongGiaChinh['gia_gio_thuong']) }} / giờ
                                </td>
                            </tr>
                            <tr>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-gray-900">Giờ cao điểm</div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $dongGiaChinh['gio_bat_dau_cao_diem'] }} – {{ $dongGiaChinh['gio_dong_cua'] }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-gray-900 whitespace-nowrap">
                                    {{ $tien($dongGiaChinh['gia_gio_cao_diem']) }} / giờ
                                </td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </div>
            <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-100 text-xs text-gray-600 space-y-1">
                <div>· Ngày thường và cuối tuần áp dụng cùng mức giá; ngày lễ phụ thu +20%.</div>
                <div>
                    · Lịch cố định tính giá ngày thường kể cả ngày lễ và giảm 10% tổng hóa đơn.
                    <a href="{{ route('lich-co-dinh.index') }}" class="text-emerald-700 font-medium hover:underline">Đăng ký &rarr;</a>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="text-base font-bold text-gray-900">Dịch vụ tại sân</h2>
                    <span class="text-xs text-gray-500">Đặt kèm hoặc gọi trực tiếp tại quầy</span>
                </div>
                @if ($dichVus->isNotEmpty())
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($dichVus as $dv)
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-gray-900">{{ $dv->ten_dich_vu }}</div>
                                        @if ($dv->mo_ta)
                                            <div class="text-xs text-gray-500">{{ $dv->mo_ta }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right font-semibold text-gray-800 whitespace-nowrap">
                                        {{ $tien($dv->don_gia) }} / {{ $dv->don_vi }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="px-5 py-8 text-center text-sm text-gray-500">
                        Chưa có dịch vụ đi kèm nào được cấu hình.
                    </div>
                @endif
            </div>
            <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between text-xs text-gray-600">
                <span>Có thể thanh toán kèm tiền sân hoặc trả khi tới sân.</span>
                <a href="{{ route('dat-san.index') }}" class="text-emerald-700 font-medium hover:underline whitespace-nowrap">Đặt sân &rarr;</a>
            </div>
        </div>
    </section>

    {{-- 4. Đánh giá gần đây từ người chơi thật (chỉ hiển thị khi đã có đánh giá) --}}
    @if ($danhGiaMoi->isNotEmpty())
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-gray-900">Đánh giá từ người chơi</h2>
                <span class="text-xs text-gray-500">★ {{ number_format($diemTrungBinh, 1) }}/5 từ {{ $tongDanhGia }} lượt</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($danhGiaMoi as $dg)
                    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-gray-900 truncate">{{ $dg->khachHang?->ho_ten ?? 'Người chơi' }}</span>
                            <span class="text-xs font-bold text-amber-500 shrink-0">{{ str_repeat('★', $dg->so_sao) }}{{ str_repeat('☆', 5 - $dg->so_sao) }}</span>
                        </div>
                        @if ($dg->nhan_xet)
                            <p class="text-xs text-gray-600 leading-relaxed line-clamp-3">{{ $dg->nhan_xet }}</p>
                        @endif
                        <div class="text-[11px] text-gray-400">{{ $dg->ngay_tao?->format('d/m/Y') }}</div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
