@extends('layouts.khach')

@section('tieu-de', 'Đặt Sân Cầu Lông')

@section('noi-dung')
@php
    $daChon = collect(old('o', []));
    $homNayStr = now()->toDateString();
    $ngayMaiStr = now()->addDay()->toDateString();
    $ngayToiDaStr = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Đặt sân cầu lông</h1>
        <p class="text-sm text-gray-500 mt-1">Thực hiện theo 3 bước đơn giản bên dưới. Sân được giữ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút để bạn thanh toán hoặc đặt cọc.</p>
    </div>

    {{-- Thanh tiến trình 3 bước đặt sân --}}
    <ol class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 bg-white rounded-xl border border-gray-200 p-3 shadow-sm text-xs">
        <li class="flex items-center gap-2.5 p-2 rounded-lg bg-emerald-50 border border-emerald-200">
            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white font-bold inline-flex items-center justify-center shrink-0">1</span>
            <div>
                <div class="font-bold text-emerald-900">Chọn cơ sở &amp; Ngày</div>
                <div class="text-emerald-700">{{ $coSo?->ten_co_so ?? 'Chưa chọn' }} · {{ \Carbon\Carbon::parse($ngay)->format('d/m/Y') }}</div>
            </div>
        </li>
        <li class="flex items-center gap-2.5 p-2 rounded-lg bg-emerald-50/70 border border-emerald-300 ring-1 ring-emerald-200">
            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white font-bold inline-flex items-center justify-center shrink-0">2</span>
            <div>
                <div class="font-bold text-gray-900">Chọn khung giờ &amp; Dịch vụ</div>
                <div class="text-gray-600">Đang chọn <strong data-so-o>0</strong> ô (<strong data-so-gio>0</strong> giờ)</div>
            </div>
        </li>
        <li class="flex items-center gap-2.5 p-2 rounded-lg bg-gray-50 border border-gray-200">
            <span class="w-6 h-6 rounded-full bg-gray-300 text-gray-600 font-bold inline-flex items-center justify-center shrink-0">3</span>
            <div>
                <div class="font-bold text-gray-600">Giữ chỗ &amp; Thanh toán</div>
                <div class="text-gray-500">Nhận mã VietQR &amp; QR Check-in</div>
            </div>
        </li>
    </ol>

    @include('partials.thong-bao')

    @if (! $coSo)
        <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-gray-500">Hiện chưa có cơ sở nào nhận đặt sân.</div>
    @else
        {{-- Bước 1: Chọn cơ sở + ngày bằng lịch Calendar --}}
        <form method="GET" action="{{ route('dat-san.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Bước 1 · Chọn cơ sở &amp; ngày chơi</span>
                <span class="text-xs text-gray-500">{{ $coSo->dia_chi }} · Mở cửa {{ substr($coSo->gio_mo_cua, 0, 5) }}–{{ substr($coSo->gio_dong_cua, 0, 5) }}</span>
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
                <div class="flex items-center justify-between mb-1">
                    <label for="ngay" class="block text-xs font-semibold text-gray-600">Ngày chơi</label>
                    <div class="flex items-center gap-1.5 text-[11px]">
                        <button type="button" onclick="const el=document.getElementById('ngay'); el.value='{{ $homNayStr }}'; el.form.submit();" class="px-2 py-0.5 rounded border {{ $ngay === $homNayStr ? 'bg-emerald-600 text-white border-emerald-600 font-semibold' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }} cursor-pointer">Hôm nay</button>
                        <button type="button" onclick="const el=document.getElementById('ngay'); el.value='{{ $ngayMaiStr }}'; el.form.submit();" class="px-2 py-0.5 rounded border {{ $ngay === $ngayMaiStr ? 'bg-emerald-600 text-white border-emerald-600 font-semibold' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }} cursor-pointer">Ngày mai</button>
                    </div>
                </div>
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

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Bước 2 · Chọn sân &amp; khung giờ chơi</span>
                @if (! empty($khoangGiaSan))
                    <span class="text-xs text-gray-600 bg-white border border-gray-200 rounded-full px-3 py-1">
                        Giá tham khảo:
                        <strong class="text-emerald-700">
                            @if ($khoangGiaSan['min'] === $khoangGiaSan['max'])
                                {{ number_format($khoangGiaSan['min'], 0, ',', '.') }} đ/giờ
                            @else
                                {{ number_format($khoangGiaSan['min'], 0, ',', '.') }} – {{ number_format($khoangGiaSan['max'], 0, ',', '.') }} đ/giờ
                            @endif
                        </strong>
                    </span>
                @endif
            </div>

            @include('partials.luoi-gio', ['luoi' => $luoi, 'daChon' => $daChon])

            <div class="pt-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Bước 3 · Dịch vụ đi kèm, ưu đãi &amp; xác nhận giữ chỗ</span>
            </div>

            @include('partials.chon-dich-vu', ['danhSachDichVu' => $danhSachDichVu])

            <div class="bg-white rounded-xl border-2 border-emerald-200 shadow-sm p-5 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="ma_khuyen_mai" class="block text-xs font-semibold text-gray-600 mb-1">Mã khuyến mãi (nếu có)</label>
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
                        <span>Tạm tính tiền sân:</span>
                        <strong id="tam-tinh-san" class="text-emerald-800">0 đ</strong>
                    </div>
                    <div id="dong-tam-tinh-dv" class="hidden flex justify-between text-xs text-gray-700">
                        <span>Tạm tính dịch vụ:</span>
                        <strong id="tam-tinh-dv" class="text-emerald-800">0 đ</strong>
                    </div>
                    @guest
                        <a href="{{ route('dang-nhap') }}" class="block text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm mt-1">Đăng nhập để đặt sân</a>
                    @else
                        @if (Auth::user()->isCustomer())
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer shadow-sm mt-1">Tiếp tục: Giữ chỗ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút &rarr;</button>
                        @else
                            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Tài khoản quản trị chỉ xem lịch. Hãy dùng trang <a href="{{ route('quan-tri.dat-san-quay.index') }}" class="font-semibold underline">Đặt sân tại quầy</a> để đặt hộ khách.</p>
                        @endif
                    @endguest
                    <p class="text-[11px] text-gray-500">Giá chính xác theo khung giờ &amp; mã khuyến mãi được chốt ở bước tiếp theo.</p>
                </div>
            </div>
        </form>
        <script>
            (function () {
                const giaMin = {{ (float) ($khoangGiaSan['min'] ?? 0) }};
                const giaMax = {{ (float) ($khoangGiaSan['max'] ?? 0) }};
                const elSan = document.getElementById('tam-tinh-san');
                const elDv = document.getElementById('tam-tinh-dv');
                const dongDv = document.getElementById('dong-tam-tinh-dv');
                const dinhDangTien = (n) => Math.round(n).toLocaleString('vi-VN') + ' đ';

                const capNhatTamTinh = () => {
                    const soO = document.querySelectorAll('.o-gio:checked').length;
                    const soGio = soO / 2;
                    if (elSan) {
                        if (soGio <= 0 || giaMin <= 0) {
                            elSan.textContent = '0 đ';
                        } else if (giaMin === giaMax) {
                            elSan.textContent = dinhDangTien(giaMin * soGio);
                        } else {
                            elSan.textContent = `${dinhDangTien(giaMin * soGio)} – ${dinhDangTien(giaMax * soGio)}`;
                        }
                    }

                    let tongDv = 0;
                    document.querySelectorAll('.input-dich-vu').forEach((inp) => {
                        const sl = parseFloat(inp.value) || 0;
                        const dg = parseFloat(inp.dataset.donGia) || 0;
                        if (sl > 0 && dg > 0) tongDv += sl * dg;
                    });
                    if (elDv && dongDv) {
                        elDv.textContent = dinhDangTien(tongDv);
                        dongDv.classList.toggle('hidden', tongDv <= 0);
                    }
                };

                document.addEventListener('change', (e) => {
                    if (e.target.matches('.o-gio, .input-dich-vu')) capNhatTamTinh();
                });
                document.addEventListener('input', (e) => {
                    if (e.target.matches('.input-dich-vu')) capNhatTamTinh();
                });
                document.getElementById('btn-them-khung-gio')?.addEventListener('click', () => setTimeout(capNhatTamTinh, 0));
                document.getElementById('btn-xoa-tat-ca-gio')?.addEventListener('click', () => setTimeout(capNhatTamTinh, 0));
                document.getElementById('luoi-gio-wrapper')?.addEventListener('mouseup', () => setTimeout(capNhatTamTinh, 0));
                document.getElementById('danh-sach-chip-gio')?.addEventListener('click', () => setTimeout(capNhatTamTinh, 0));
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
