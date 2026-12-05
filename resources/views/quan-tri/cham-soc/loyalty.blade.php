@extends('layouts.quan-tri')

@section('tieu-de', 'Khuyến Mãi & Tích Điểm - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $tabHienTai = request('tab', 'phan-thuong') === 'hang' ? 'hang' : 'phan-thuong';
@endphp
<div class="space-y-6">
    @include('quan-tri.partials.tabs-khuyen-mai-tich-diem')

    @if ($tabHienTai === 'phan-thuong')
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Phần thưởng đổi điểm</h2>
        <p class="text-sm text-gray-500 mt-1">Cấu hình voucher giảm giá sân và dịch vụ để khách dùng điểm tích lũy đổi thưởng.</p>
    </div>


    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Thêm phần thưởng đổi điểm --}}
        <form method="POST" action="{{ route('quan-tri.loyalty.phan-thuong.luu') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
            @csrf
            <h3 class="font-semibold text-gray-800">Thêm phần thưởng đổi điểm</h3>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Phạm vi cơ sở</label>
                <select name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @if (Auth::user()->isAdmin())
                        <option value="">Toàn hệ thống</option>
                    @endif
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}">{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Tên phần thưởng *</label>
                <input type="text" name="ten_phan_thuong" required placeholder="VD: Voucher giảm 30.000đ tiền sân" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Phạm vi áp dụng *</label>
                <select name="pham_vi_ap_dung" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="SAN">Voucher giảm giá sân</option>
                    <option value="DICH_VU">Voucher giảm giá dịch vụ</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Điểm cần đổi *</label>
                    <input type="number" name="so_diem_can" required min="1" value="50" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Hiệu lực (ngày) *</label>
                    <input type="number" name="so_ngay_hieu_luc" required min="1" max="365" value="30" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Loại giảm *</label>
                    <select name="loai_giam" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="SO_TIEN">Số tiền (đ)</option>
                        <option value="PHAN_TRAM">Phần trăm (%)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Giá trị giảm *</label>
                    <input type="number" name="gia_tri_giam" required min="1" step="1000" value="25000" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Giảm tối đa (nếu %)</label>
                    <input type="number" name="giam_toi_da" min="0" step="1000" placeholder="Không giới hạn" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Đơn tối thiểu (đ)</label>
                    <input type="number" name="don_hang_toi_thieu" min="0" step="10000" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">+ Tạo phần thưởng</button>
        </form>

        {{-- Danh sách phần thưởng --}}
        <div class="xl:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Danh mục phần thưởng đổi điểm ({{ $phanThuongs->count() }})</div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Phần thưởng</th>
                        <th class="px-4 py-2.5 text-right">Điểm cần</th>
                        <th class="px-4 py-2.5 text-right">Ưu đãi</th>
                        <th class="px-4 py-2.5 text-center">Trạng thái</th>
                        <th class="px-4 py-2.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($phanThuongs as $pt)
                        <tr class="hover:bg-gray-50 {{ ! $pt->dang_hoat_dong ? 'opacity-60' : '' }}">
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded {{ ($pt->pham_vi_ap_dung ?? 'SAN') === 'DICH_VU' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ ($pt->pham_vi_ap_dung ?? 'SAN') === 'DICH_VU' ? 'Dịch vụ' : 'Tiền sân' }}
                                    </span>
                                    <span class="font-medium text-gray-900">{{ $pt->ten_phan_thuong }}</span>
                                </div>
                                <div class="text-xs text-gray-500">{{ $pt->coSo?->ten_co_so ?? 'Toàn hệ thống' }} · HSD {{ $pt->so_ngay_hieu_luc }} ngày</div>
                            </td>
                            <td class="px-4 py-2.5 text-right font-semibold text-emerald-700">{{ number_format($pt->so_diem_can) }} điểm</td>
                            <td class="px-4 py-2.5 text-right font-medium">
                                {{ $pt->loai_giam === 'PHAN_TRAM' ? rtrim(rtrim(number_format((float) $pt->gia_tri_giam, 2, '.', ''), '0'), '.').'%' : $tien($pt->gia_tri_giam) }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $pt->dang_hoat_dong ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $pt->dang_hoat_dong ? 'Đang mở' : 'Tạm ẩn' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                @if (Auth::user()->isAdmin() || $pt->ma_co_so !== null)
                                    <details class="inline-block text-left">
                                        <summary class="cursor-pointer text-xs font-semibold text-emerald-700 hover:underline">Sửa</summary>
                                        <form method="POST" action="{{ route('quan-tri.loyalty.phan-thuong.cap-nhat', $pt) }}" class="mt-2 p-3 rounded-lg bg-gray-50 border border-gray-200 space-y-2 w-64">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="ten_phan_thuong" value="{{ $pt->ten_phan_thuong }}" required class="w-full px-2 py-1 border rounded text-xs">
                                            <div class="grid grid-cols-3 gap-1.5">
                                                <input type="number" name="so_diem_can" value="{{ $pt->so_diem_can }}" min="1" required class="px-2 py-1 border rounded text-xs" title="Điểm cần">
                                                <input type="number" name="gia_tri_giam" value="{{ (int) $pt->gia_tri_giam }}" min="1" required class="px-2 py-1 border rounded text-xs" title="Giá trị giảm">
                                                <input type="number" name="so_ngay_hieu_luc" value="{{ $pt->so_ngay_hieu_luc }}" min="1" required class="px-2 py-1 border rounded text-xs" title="Số ngày">
                                            </div>
                                            <label class="inline-flex items-center gap-1.5 text-xs text-gray-700">
                                                <input type="checkbox" name="dang_hoat_dong" value="1" @checked($pt->dang_hoat_dong)>
                                                <span>Đang mở đổi thưởng</span>
                                            </label>
                                            <button type="submit" class="w-full py-1 bg-slate-800 hover:bg-slate-900 text-white rounded text-xs font-semibold cursor-pointer">Lưu</button>
                                        </form>
                                    </details>
                                @else
                                    <span class="text-xs text-gray-400">Hệ thống</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Chưa có phần thưởng nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @else
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Hạng khách hàng</h2>
        <p class="text-sm text-gray-500 mt-1">Cấu hình mốc điểm tích lũy tự động thăng hạng (1 điểm / 10.000đ thanh toán hoàn tất).</p>
    </div>

    {{-- Mốc hạng khách hàng --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <span class="font-semibold text-gray-800">Mốc điểm thăng hạng tự động</span>
            <span class="text-xs text-gray-500">1 điểm / 10.000đ thanh toán hoàn tất (đơn sân & POS lẻ)</span>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-2.5 text-left">Mã hạng</th>
                    <th class="px-4 py-2.5 text-left">Tên hạng</th>
                    <th class="px-4 py-2.5 text-right">Điểm tích lũy tối thiểu</th>
                    <th class="px-4 py-2.5 text-left">Mô tả</th>
                    @if (Auth::user()->isAdmin())
                        <th class="px-4 py-2.5 text-right">Cập nhật</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($cacHang as $h)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2.5 font-mono text-xs font-bold text-gray-700">{{ $h->ma_code }}</td>
                        <td class="px-4 py-2.5 font-semibold text-gray-900">{{ $h->ten_hang }}</td>
                        <td class="px-4 py-2.5 text-right font-mono font-semibold text-emerald-700">{{ number_format($h->diem_toi_thieu) }} điểm</td>
                        <td class="px-4 py-2.5 text-xs text-gray-600">{{ $h->mo_ta ?: '—' }}</td>
                        @if (Auth::user()->isAdmin())
                            <td class="px-4 py-2.5 text-right">
                                <details class="inline-block text-left">
                                    <summary class="cursor-pointer text-xs font-semibold text-emerald-700 hover:underline">Sửa</summary>
                                    <form method="POST" action="{{ route('quan-tri.loyalty.hang.cap-nhat', $h) }}" class="mt-2 p-3 rounded-lg bg-gray-50 border border-gray-200 space-y-2 w-64">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="ten_hang" value="{{ $h->ten_hang }}" required class="w-full px-2 py-1 border rounded text-xs">
                                        <input type="number" name="diem_toi_thieu" value="{{ $h->diem_toi_thieu }}" min="0" required class="w-full px-2 py-1 border rounded text-xs">
                                        <input type="text" name="mo_ta" value="{{ $h->mo_ta }}" placeholder="Mô tả" class="w-full px-2 py-1 border rounded text-xs">
                                        <button type="submit" class="w-full py-1 bg-slate-800 hover:bg-slate-900 text-white rounded text-xs font-semibold cursor-pointer">Lưu hạng</button>
                                    </form>
                                </details>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
