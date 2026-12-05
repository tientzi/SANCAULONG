@extends('layouts.khach')

@section('tieu-de', 'Tích điểm & Đổi thưởng')

@section('noi-dung')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Tích điểm & Đổi thưởng (Loyalty)</h1>
        <p class="text-sm text-gray-500 mt-1">Tích 1 điểm cho mỗi 10.000đ thanh toán khi hoàn thành đơn đặt sân hoặc mua hàng POS lẻ. Dùng điểm khả dụng để đổi voucher giảm giá riêng.</p>
    </div>

    @include('partials.thong-bao')

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-emerald-200 p-5 shadow-sm">
            <div class="text-xs uppercase font-semibold text-gray-500">Hạng hiện tại</div>
            <div class="text-xl font-bold text-emerald-700 mt-1">{{ $hoSo->hang?->ten_hang ?? 'Thành viên Đồng' }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="text-xs uppercase font-semibold text-gray-500">Điểm khả dụng (để đổi quà)</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($hoSo->diem_kha_dung) }} điểm</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="text-xs uppercase font-semibold text-gray-500">Tổng điểm tích lũy (xét hạng)</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($hoSo->diem_tich_luy) }} điểm</div>
        </div>
    </div>

    {{-- Phần thưởng có thể đổi --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-gray-800">Đổi điểm lấy mã voucher giảm giá</h2>
            <span class="text-xs text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full font-medium">Mỗi đơn đặt sân chỉ áp dụng tối đa 1 mã voucher</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($phanThuongs as $pt)
                @php
                    $laDv = ($pt->pham_vi_ap_dung ?? 'SAN') === \App\Models\PhanThuong::PHAM_VI_DICH_VU;
                @endphp
                <div class="border border-gray-200 rounded-xl p-4 flex items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ $laDv ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $laDv ? 'Giảm giá dịch vụ' : 'Giảm giá sân' }}
                            </span>
                        </div>
                        <div class="font-semibold text-gray-900 text-sm">{{ $pt->ten_phan_thuong }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            Cần <strong>{{ $pt->so_diem_can }} điểm</strong> · HSD {{ $pt->so_ngay_hieu_luc }} ngày
                            @if ((float) $pt->don_hang_toi_thieu > 0) · Đơn từ {{ number_format((float) $pt->don_hang_toi_thieu, 0, ',', '.') }} đ @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('tich-diem.doi-thuong', $pt) }}">
                        @csrf
                        <button type="submit" @disabled($hoSo->diem_kha_dung < $pt->so_diem_can) class="px-4 py-2 rounded-lg text-xs font-semibold cursor-pointer {{ $hoSo->diem_kha_dung >= $pt->so_diem_can ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }}">
                            Đổi ngay
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Voucher cá nhân đã đổi --}}
    @if ($vouchers->isNotEmpty())
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Mã voucher của bạn</div>
            <div class="divide-y divide-gray-100 text-sm">
                @foreach ($vouchers as $v)
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-emerald-700">{{ $v->ma_code }}</span>
                            <span class="text-[10px] font-semibold uppercase px-1.5 py-0.5 rounded ml-1.5 {{ ($v->pham_vi_ap_dung ?? 'SAN') === 'DICH_VU' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ ($v->pham_vi_ap_dung ?? 'SAN') === 'DICH_VU' ? 'Dịch vụ' : 'Tiền sân' }}
                            </span>
                            <span class="text-gray-600 ml-2">{{ $v->ten_khuyen_mai }}</span>
                        </div>
                        <div class="text-xs text-gray-500">
                            HSD: {{ $v->den_luc?->format('d/m/Y') }} ·
                            <strong>{{ $v->so_luong_da_dung >= $v->so_luong_toi_da ? 'Đã dùng' : 'Chưa dùng' }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Lịch sử giao dịch điểm --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Lịch sử điểm</div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-100">
                @forelse ($lichSuDiem as $gd)
                    <tr>
                        <td class="px-5 py-2.5 text-xs text-gray-500">{{ $gd->ngay_tao?->format('H:i d/m/Y') }}</td>
                        <td class="px-5 py-2.5">{{ $gd->mo_ta }}</td>
                        <td class="px-5 py-2.5 text-right font-semibold {{ $gd->so_diem > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $gd->so_diem > 0 ? '+'.$gd->so_diem : $gd->so_diem }}
                        </td>
                        <td class="px-5 py-2.5 text-right text-xs text-gray-500">Còn: {{ $gd->so_du_sau }}</td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-6 text-center text-gray-500">Chưa có giao dịch điểm nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $lichSuDiem->links() }}</div>
</div>
@endsection
