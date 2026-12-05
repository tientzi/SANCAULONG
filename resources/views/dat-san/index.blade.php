@extends('layouts.khach')

@section('tieu-de', 'Đặt Sân Cầu Lông')

@section('noi-dung')
@php
    $daChon = collect(old('o', []));
    $homNayStr = now()->toDateString();
    $ngayToiDaStr = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Đặt sân cầu lông</h1>
        <p class="text-sm text-gray-500 mt-1">Chọn cơ sở và ngày chơi, chọn các khung giờ trống trên ma trận lịch sân rồi giữ chỗ. Sân được giữ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút để bạn thanh toán.</p>
    </div>

    @include('partials.thong-bao')

    @if (! $coSo)
        <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-gray-500">Hiện chưa có cơ sở nào nhận đặt sân.</div>
    @else
        {{-- Chọn cơ sở + ngày bằng lịch Calendar --}}
        <form method="GET" action="{{ route('dat-san.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 border-b border-gray-100 pb-2">
                <span class="font-semibold text-gray-800">{{ $coSo->ten_co_so }}</span>
                <span>{{ $coSo->dia_chi }} | Mở cửa {{ substr($coSo->gio_mo_cua, 0, 5) }}–{{ substr($coSo->gio_dong_cua, 0, 5) }}</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <label for="ma_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở</label>
                    <select id="ma_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="this.form.submit()">
                        @foreach ($danhSachCoSo as $cs)
                            <option value="{{ $cs->ma_co_so }}" @selected($cs->ma_co_so === $coSo->ma_co_so)>{{ $cs->ten_co_so }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-5">
                    <label for="ngay" class="block text-xs font-semibold text-gray-600 mb-1">Ngày chơi</label>
                    <input
                        type="date"
                        id="ngay"
                        name="ngay"
                        value="{{ $ngay }}"
                        min="{{ $homNayStr }}"
                        max="{{ $ngayToiDaStr }}"
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white"
                        onchange="this.form.submit()"
                    >
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Xem lịch</button>
                </div>
            </div>
        </form>

        <form method="POST" action="{{ route('dat-san.store') }}" id="form-dat-san" class="space-y-4">
            @csrf
            <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
            <input type="hidden" name="ngay" value="{{ $ngay }}">

            @include('partials.luoi-gio', ['luoi' => $luoi, 'daChon' => $daChon])

            @include('partials.chon-dich-vu', ['danhSachDichVu' => $danhSachDichVu])

            <div class="bg-white rounded-xl border-2 border-emerald-200 shadow-sm p-5 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="ma_khuyen_mai" class="block text-xs font-semibold text-gray-600 mb-1">Mã voucher / khuyến mãi (tối đa 1 mã/đơn)</label>
                    <input id="ma_khuyen_mai" name="ma_khuyen_mai" value="{{ old('ma_khuyen_mai') }}" maxlength="50" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase" placeholder="VD: CHAOMUNG2026">
                </div>
                <div>
                    <label for="ghi_chu" class="block text-xs font-semibold text-gray-600 mb-1">Ghi chú cho sân</label>
                    <input id="ghi_chu" name="ghi_chu" value="{{ old('ghi_chu') }}" maxlength="500" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="VD: Mượn thêm 2 vợt khi đến...">
                </div>
                <div class="space-y-2 bg-emerald-50/60 border border-emerald-200 rounded-xl p-3.5">
                    <div class="flex justify-between text-xs text-gray-700">
                        <span>Thời lượng đã chọn:</span>
                        <strong><span data-so-o>0</span> ô (<span data-so-gio>0</span> giờ)</strong>
                    </div>
                    <div class="flex justify-between text-xs text-gray-700">
                        <span>Tiền sân niêm yết:</span>
                        <strong id="tam-tinh-san" data-tong-tien-san class="text-emerald-800">0 đ</strong>
                    </div>
                    <div id="dong-tam-tinh-dv" class="hidden flex justify-between text-xs text-gray-700">
                        <span>Tiền dịch vụ:</span>
                        <strong id="tam-tinh-dv" class="text-emerald-800">0 đ</strong>
                    </div>
                    <div class="flex justify-between text-sm font-bold text-gray-900 border-t border-emerald-200 pt-1.5">
                        <span>Tổng tạm tính:</span>
                        <span id="tam-tinh-tong" class="text-emerald-700">0 đ</span>
                    </div>
                    @guest
                        <a href="{{ route('dang-nhap') }}" class="block text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm mt-1">Đăng nhập để đặt sân</a>
                    @else
                        @if (Auth::user()->isCustomer())
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer shadow-sm mt-1">Giữ chỗ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút</button>
                        @else
                            <p class="text-xs text-gray-700 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2">Tài khoản quản trị chỉ xem lịch. Hãy dùng trang <a href="{{ route('quan-tri.dat-san-quay.index') }}" class="font-semibold text-emerald-700 underline">Đặt sân tại quầy</a> để đặt hộ khách.</p>
                        @endif
                    @endguest
                </div>
            </div>
        </form>
        <script>
            (function () {
                const elDv = document.getElementById('tam-tinh-dv');
                const dongDv = document.getElementById('dong-tam-tinh-dv');
                const elTong = document.getElementById('tam-tinh-tong');
                const dinhDangTien = (n) => Math.round(n).toLocaleString('vi-VN') + ' đ';

                const capNhatTamTinh = () => {
                    let tongSan = 0;
                    document.querySelectorAll('.o-gio:checked').forEach((cb) => {
                        tongSan += parseFloat(cb.dataset.giaO) || 0;
                    });

                    let tongDv = 0;
                    document.querySelectorAll('.input-dich-vu').forEach((inp) => {
                        const maxVal = parseFloat(inp.max) || 100;
                        let sl = parseFloat(inp.value) || 0;
                        if (sl < 0) sl = 0;
                        if (sl > maxVal) sl = maxVal;
                        const dg = parseFloat(inp.dataset.donGia) || 0;
                        if (sl > 0 && dg > 0) tongDv += sl * dg;
                    });

                    if (elDv && dongDv) {
                        elDv.textContent = dinhDangTien(tongDv);
                        dongDv.classList.toggle('hidden', tongDv <= 0);
                    }
                    if (elTong) {
                        elTong.textContent = dinhDangTien(tongSan + tongDv);
                    }
                };

                window.addEventListener('luoi-gio:updated', capNhatTamTinh);
                document.addEventListener('change', (e) => {
                    if (e.target.matches('.o-gio, .input-dich-vu')) capNhatTamTinh();
                });
                document.addEventListener('input', (e) => {
                    if (e.target.matches('.input-dich-vu')) capNhatTamTinh();
                });
                capNhatTamTinh();
            })();
        </script>

        {{-- Đánh giá công khai của khách hàng về cơ sở --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                <div>
                    <h2 class="font-semibold text-gray-800">Đánh giá từ người chơi tại {{ $coSo->ten_co_so }}</h2>
                    <p class="text-xs text-gray-500">Chỉ khách hàng đã hoàn thành buổi chơi mới được gửi đánh giá.</p>
                </div>
                @if ($tongDanhGia > 0)
                    <div class="flex items-center gap-2 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">
                        <span class="text-amber-500 font-bold text-base">★ {{ number_format($diemTrungBinh, 1) }}/5</span>
                        <span class="text-xs text-gray-600">({{ $tongDanhGia }} đánh giá)</span>
                    </div>
                @endif
            </div>
            @forelse ($danhGiaCongKhai as $dg)
                <div class="border-b border-gray-100 last:border-b-0 pb-3 last:pb-0 space-y-1.5 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <strong class="text-gray-900">{{ $dg->khachHang?->ho_ten ?? 'Khách hàng' }}</strong>
                            <span class="text-amber-500 font-bold text-xs">{{ str_repeat('★', $dg->so_sao) }}{{ str_repeat('☆', 5 - $dg->so_sao) }}</span>
                        </div>
                        <span class="text-xs text-gray-400">{{ $dg->ngay_tao?->format('d/m/Y') }}</span>
                    </div>
                    @if ($dg->nhan_xet)
                        <p class="text-gray-700">{{ $dg->nhan_xet }}</p>
                    @endif
                    @if (! empty($dg->hinh_anhs))
                        <div class="flex flex-wrap gap-2 pt-1">
                            @foreach ($dg->hinh_anhs as $anh)
                                <img src="{{ asset('storage/'.$anh) }}" alt="Ảnh đánh giá" class="w-16 h-16 object-cover rounded-lg border border-gray-200">
                            @endforeach
                        </div>
                    @endif
                    @if ($dg->phan_hoi)
                        <div class="bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2 text-xs text-emerald-900">
                            <strong>Phản hồi của cơ sở:</strong> {{ $dg->phan_hoi }}
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">Chưa có đánh giá nào cho cơ sở này.</p>
            @endforelse
        </div>
    @endif
</div>

@endsection
