@extends('layouts.quan-tri')

@section('tieu-de', 'Bán Hàng POS - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Bán hàng POS tại quầy</h2>
            <p class="text-sm text-gray-500 mt-1">Bán lẻ thu tiền ngay hoặc gộp hàng hóa trực tiếp vào hóa đơn sân đang mở; hỗ trợ đổi hàng ngang/cao giá.</p>
        </div>
        @if ($danhSachCoSo->count() > 1)
            <form method="GET" action="{{ route('quan-tri.pos.index') }}">
                <select name="ma_co_so" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected($coSo && $coSo->ma_co_so === $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if ($coSo)
        @if (! $caDangMo && Auth::user()->coQuyen('ca.quan_ly'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-900 flex flex-wrap items-center justify-between gap-2">
                <span>Bạn chưa mở <strong>Ca tiền mặt</strong> tại {{ $coSo->ten_co_so }}. Hãy mở ca để các giao dịch tiền mặt POS được tính vào két cuối ca.</span>
                <a href="{{ route('quan-tri.ca-thu-ngan.index', ['ma_co_so' => $coSo->ma_co_so]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Mở ca ngay</a>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            {{-- Chế độ 1: Bán lẻ thanh toán ngay --}}
            <form method="POST" action="{{ route('quan-tri.pos.ban-le') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
                @csrf
                <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
                <h3 class="font-semibold text-gray-800">Chế độ 1: Bán lẻ thanh toán ngay</h3>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @forelse ($sanPhams as $sp)
                        <div class="flex items-center justify-between border border-gray-100 rounded-lg px-3 py-2 text-sm">
                            <div>
                                <div class="font-medium text-gray-800">{{ $sp->ten_san_pham }}</div>
                                <div class="text-xs text-gray-500">{{ $tien($sp->gia_ban) }}/{{ $sp->don_vi }}, Tồn: <strong>{{ $sp->ton_kho }}</strong></div>
                            </div>
                            <input type="number" name="san_pham[{{ $sp->ma_san_pham }}]" value="0" min="0" max="{{ $sp->ton_kho }}" class="w-20 px-2 py-1 border border-gray-300 rounded-lg text-sm text-center">
                        </div>
                    @empty
                        <div class="text-sm text-gray-500">Chưa có sản phẩm bán lẻ. Hãy thêm ở mục Kho hàng.</div>
                    @endforelse
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <select name="phuong_thuc" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="TIEN_MAT">Tiền mặt</option>
                        <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                    </select>
                    <input type="text" name="ma_giao_dich" value="{{ old('ma_giao_dich') }}" placeholder="Mã giao dịch (nếu CK)" class="px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="so_dien_thoai_khach" value="{{ old('so_dien_thoai_khach') }}" placeholder="SĐT khách (tùy chọn để tích điểm)" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <input type="text" name="ghi_chu" value="{{ old('ghi_chu') }}" placeholder="Ghi chú (tùy chọn)" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Thanh toán & Xuất kho</button>
            </form>

            {{-- Chế độ 2: Gộp vào hóa đơn sân đang mở --}}
            <form method="POST" action="{{ route('quan-tri.pos.gop-don-san') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-800">Chế độ 2: Gộp vào hóa đơn sân đang mở</h3>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Chọn đơn sân đang mở</label>
                    <select name="ma_don_dat" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="">-- Chọn đơn sân --</option>
                        @foreach ($donSanDangMo as $ds)
                            <option value="{{ $ds->ma_don_dat }}">{{ $ds->ma_don_code }} — {{ $ds->khachHang?->ho_ten }} ({{ $ds->trang_thai }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @foreach ($sanPhams as $sp)
                        <div class="flex items-center justify-between border border-gray-100 rounded-lg px-3 py-2 text-sm">
                            <div>
                                <div class="font-medium text-gray-800">{{ $sp->ten_san_pham }}</div>
                                <div class="text-xs text-gray-500">{{ $tien($sp->gia_ban) }}/{{ $sp->don_vi }}, Tồn: <strong>{{ $sp->ton_kho }}</strong></div>
                            </div>
                            <input type="number" name="san_pham[{{ $sp->ma_san_pham }}]" value="0" min="0" max="{{ $sp->ton_kho }}" class="w-20 px-2 py-1 border border-gray-300 rounded-lg text-sm text-center">
                        </div>
                    @endforeach
                </div>
                <input type="text" name="ghi_chu" placeholder="Ghi chú (tùy chọn)" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Gộp vào hóa đơn sân</button>
            </form>
        </div>

        {{-- Đơn POS gần đây & Đổi hàng ngang/cao giá --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Đơn POS gần đây</div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Mã đơn</th>
                        <th class="px-4 py-2.5 text-left">Loại</th>
                        <th class="px-4 py-2.5 text-left">Chi tiết hàng</th>
                        <th class="px-4 py-2.5 text-right">Tổng tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($donBanGanDay as $db)
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold">{{ $db->ma_don_code }}<div class="text-[11px] font-sans text-gray-400">{{ $db->ngay_tao?->format('H:i d/m/Y') }}</div></td>
                            <td class="px-4 py-3 text-xs">
                                @if ($db->loai_ban === 'GOP_DON_SAN')
                                    <a href="{{ route('quan-tri.don-dat-san.show', $db->ma_don_dat) }}" class="text-blue-700 font-semibold underline">Gộp {{ $db->donDatSan?->ma_don_code }}</a>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 font-semibold">Bán lẻ</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-1 text-xs">
                                @foreach ($db->chiTiets as $ct)
                                    <div class="flex flex-wrap items-center justify-between gap-2 {{ $ct->da_go ? 'line-through text-gray-400' : '' }}">
                                        <span>{{ $ct->ten_san_pham }} × {{ $ct->so_luong }} ({{ $tien($ct->thanh_tien) }})</span>
                                        @if (! $ct->da_go && $db->loai_ban === 'BAN_LE')
                                            <details>
                                                <summary class="cursor-pointer text-amber-700 font-semibold">Đổi hàng</summary>
                                                <form method="POST" action="{{ route('quan-tri.pos.doi-hang', [$db, $ct]) }}" class="mt-1 flex flex-wrap gap-1 items-center bg-amber-50 p-2 rounded">
                                                    @csrf
                                                    <select name="ma_san_pham_moi" required class="px-2 py-1 border rounded text-xs bg-white">
                                                        @foreach ($sanPhams as $sp)
                                                            <option value="{{ $sp->ma_san_pham }}">{{ $sp->ten_san_pham }} ({{ $tien($sp->gia_ban) }})</option>
                                                        @endforeach
                                                    </select>
                                                    <input type="number" name="so_luong_moi" value="1" min="1" class="w-14 px-2 py-1 border rounded text-xs">
                                                    <select name="phuong_thuc" class="px-2 py-1 border rounded text-xs bg-white">
                                                        <option value="TIEN_MAT">Tiền mặt</option>
                                                        <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                                                    </select>
                                                    <button type="submit" class="px-2.5 py-1 bg-amber-600 text-white rounded text-xs cursor-pointer">Đổi</button>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">{{ $tien($db->tong_tien) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Chưa có đơn POS nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
