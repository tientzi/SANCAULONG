@extends('layouts.khach')

@section('tieu-de', 'Gói Thành Viên')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $laKhach = Auth::check() && Auth::user()->isCustomer();
    $tenTrangThai = ['CHO_THANH_TOAN' => 'Chờ thanh toán', 'HOAT_DONG' => 'Đang hiệu lực', 'HET_HAN' => 'Hết hạn', 'DA_HUY' => 'Đã hủy'];
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Gói thành viên</h1>
        <p class="text-sm text-gray-500 mt-1">Mỗi cơ sở có gói riêng. Khi gói còn hiệu lực, bạn được giá thành viên lúc đặt sân ở cơ sở đó nếu đặt trước giờ chơi đủ số giờ quy định. Mua tối thiểu 1 tháng.</p>
    </div>

    @include('partials.thong-bao')

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse ($danhSachGoi as $goi)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                <div>
                    <div class="text-xs font-semibold text-emerald-700 uppercase">{{ $goi->coSo?->ten_co_so }}</div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $goi->ten_goi }}</h2>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ $tien($goi->phi_hang_thang) }}<span class="text-sm font-normal text-gray-500"> / tháng</span></div>
                    <p class="text-sm text-gray-600 mt-1">Giá thành viên khi đặt trước ít nhất {{ $goi->so_gio_dat_truoc_toi_thieu }} giờ.</p>
                    @if ($goi->mo_ta)
                        <p class="text-sm text-gray-500 mt-1">{{ $goi->mo_ta }}</p>
                    @endif
                </div>
                @if ($laKhach)
                    <form method="POST" action="{{ route('thanh-vien.store') }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="ma_goi" value="{{ $goi->ma_goi }}">
                        <select name="so_thang" aria-label="Số tháng" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            @foreach ([1, 3, 6, 12] as $n)
                                <option value="{{ $n }}">{{ $n }} tháng — {{ $tien($goi->phi_hang_thang * $n) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-sm cursor-pointer">Đăng ký</button>
                    </form>
                @elseif (! Auth::check())
                    <a href="{{ route('dang-nhap') }}" class="block text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-sm">Đăng nhập để đăng ký</a>
                @endif
            </div>
        @empty
            <div class="md:col-span-2 rounded-xl border border-gray-200 bg-white p-8 text-center text-gray-500">Hiện chưa có gói thành viên nào.</div>
        @endforelse
    </div>

    @if ($laKhach && $dangKyCuaToi->isNotEmpty())
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Đăng ký của tôi</div>
            <div class="divide-y divide-gray-100">
                @foreach ($dangKyCuaToi as $dk)
                    <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2 space-y-1">
                            <div class="font-semibold text-gray-900">{{ $dk->goiThanhVien?->ten_goi }} <span class="text-gray-500 font-normal">· {{ $dk->goiThanhVien?->coSo?->ten_co_so }}</span></div>
                            <div class="text-sm text-gray-600">{{ $dk->soThang() }} tháng · {{ $tien($dk->muc_phi_da_chot) }} · <strong>{{ $tenTrangThai[$dk->trang_thai] ?? $dk->trang_thai }}</strong></div>
                            @if ($dk->trang_thai === 'HOAT_DONG')
                                <div class="text-sm text-emerald-700">Hiệu lực {{ $dk->tu_ngay->format('d/m/Y') }} → {{ $dk->den_ngay->format('d/m/Y') }}</div>
                            @elseif ($dk->trang_thai === 'CHO_THANH_TOAN')
                                <div class="text-sm text-gray-500">Gói được kích hoạt khi sân xác nhận đã nhận đủ phí (chuyển khoản hoặc trả tại quầy).</div>
                                <form method="POST" action="{{ route('thanh-vien.huy', $dk) }}" data-confirm="Bạn chắc chắn muốn hủy yêu cầu đăng ký gói thành viên này?" data-confirm-title="Xác nhận hủy đăng ký" data-confirm-btn="Hủy đăng ký" data-confirm-variant="danger">
                                    @csrf
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-sm font-medium cursor-pointer">Hủy đăng ký</button>
                                </form>
                            @endif
                        </div>
                        @if ($dk->trang_thai === 'CHO_THANH_TOAN' && ($qr = $maQr[$dk->ma_dang_ky] ?? null))
                            <div class="text-sm space-y-1">
                                <img src="{{ $qr['url'] }}" alt="Mã VietQR phí thành viên" class="w-full max-w-[14rem] rounded-lg border border-gray-100" loading="lazy">
                                <div>Nội dung: <span class="font-mono font-semibold">{{ $qr['noiDung'] }}</span></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
