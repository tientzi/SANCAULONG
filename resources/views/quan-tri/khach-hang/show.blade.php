@extends('layouts.quan-tri')

@section('tieu-de', 'Hồ Sơ Khách Hàng - ' . $khachHang->ho_ten)

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $tenHang = $hoSo->hang?->ten_hang ?? 'Thành viên Đồng';
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                <a href="{{ route('quan-tri.khach-hang.index') }}" class="hover:text-emerald-600 transition">Quản lý khách hàng</a>
                <span>/</span>
                <span class="text-gray-700 font-medium">{{ $khachHang->ho_ten }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-2xl font-bold text-gray-900">{{ $khachHang->ho_ten }}</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    {{ $tenHang }}
                </span>
                @if ($khachHang->trang_thai === 'ACTIVE')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Đang hoạt động</span>
                @elseif ($khachHang->trang_thai === 'LOCKED')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">Đã khóa</span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">Chờ kích hoạt</span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Ngày tham gia: {{ $khachHang->ngay_tao?->format('d/m/Y H:i') ?? '---' }}
                @if ($khachHang->lan_dang_nhap_cuoi)
                    | Đăng nhập gần nhất: {{ $khachHang->lan_dang_nhap_cuoi->format('d/m/Y H:i') }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('quan-tri.khach-hang.index') }}" class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm font-medium text-gray-700 transition">
                &larr; Danh sách
            </a>
            @if (in_array($khachHang->trang_thai, ['ACTIVE', 'LOCKED'], true))
                <form
                    method="POST"
                    action="{{ route('quan-tri.khach-hang.doi-trang-thai', $khachHang) }}"
                    data-confirm="{{ $khachHang->trang_thai === 'ACTIVE' ? 'Khóa tài khoản khách hàng '.$khachHang->ho_ten.'? Khách sẽ không thể đăng nhập hoặc đặt sân.' : 'Mở khóa tài khoản khách hàng '.$khachHang->ho_ten.'?' }}"
                    data-confirm-title="{{ $khachHang->trang_thai === 'ACTIVE' ? 'Xác nhận khóa tài khoản' : 'Xác nhận mở khóa' }}"
                    data-confirm-btn="{{ $khachHang->trang_thai === 'ACTIVE' ? 'Khóa tài khoản' : 'Mở khóa' }}"
                    data-confirm-variant="{{ $khachHang->trang_thai === 'ACTIVE' ? 'danger' : 'primary' }}"
                >
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-lg text-sm font-semibold cursor-pointer transition {{ $khachHang->trang_thai === 'ACTIVE' ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                        {{ $khachHang->trang_thai === 'ACTIVE' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- 4 chỉ số tổng quan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-gray-500">Tổng chi tiêu (hoàn thành)</div>
            <div class="text-xl font-bold text-emerald-700 mt-1">{{ $tien($thongKeDon->tong_chi_tieu ?? 0) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-gray-500">Đơn đặt sân</div>
            <div class="text-xl font-bold text-gray-900 mt-1">{{ (int) ($thongKeDon->don_hoan_thanh ?? 0) }} hoàn thành</div>
            <div class="text-xs text-gray-500 mt-0.5">Tổng {{ (int) ($thongKeDon->tong_don ?? 0) }} đơn, {{ (int) ($thongKeDon->don_huy ?? 0) }} hủy</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-gray-500">Điểm tích lũy (xét hạng)</div>
            <div class="text-xl font-bold text-gray-900 mt-1">{{ number_format($hoSo->diem_tich_luy) }} điểm</div>
            <div class="text-xs text-emerald-700 mt-0.5">{{ $tenHang }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-gray-500">Điểm khả dụng (đổi voucher)</div>
            <div class="text-xl font-bold text-gray-900 mt-1">{{ number_format($hoSo->diem_kha_dung) }} điểm</div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Cột trái: Form cập nhật hồ sơ & Điều chỉnh điểm --}}
        <div class="space-y-6">
            <form method="POST" action="{{ route('quan-tri.khach-hang.update', $khachHang) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
                @csrf
                @method('PUT')
                <h3 class="font-semibold text-gray-800 border-b border-gray-100 pb-2">Thông tin khách hàng</h3>

                <div>
                    <label for="ho_ten" class="block text-xs font-semibold text-gray-600 mb-1">Họ và tên <span class="text-rose-500">*</span></label>
                    <input id="ho_ten" name="ho_ten" value="{{ old('ho_ten', $khachHang->ho_ten) }}" required maxlength="150" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label for="so_dien_thoai" class="block text-xs font-semibold text-gray-600 mb-1">Số điện thoại</label>
                    <input id="so_dien_thoai" name="so_dien_thoai" type="tel" inputmode="numeric" maxlength="11" data-format="phone" value="{{ old('so_dien_thoai', $khachHang->so_dien_thoai) }}" placeholder="09xxxxxxxx" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
                    <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $khachHang->email) }}" placeholder="email@domain.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ngay_sinh" class="block text-xs font-semibold text-gray-600 mb-1">Ngày sinh</label>
                        <input id="ngay_sinh" name="ngay_sinh" type="date" max="{{ now()->subDay()->toDateString() }}" value="{{ old('ngay_sinh', $hoSo->ngay_sinh?->toDateString()) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label for="gioi_tinh" class="block text-xs font-semibold text-gray-600 mb-1">Giới tính</label>
                        <select id="gioi_tinh" name="gioi_tinh" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="">Chưa chọn</option>
                            <option value="NAM" @selected(old('gioi_tinh', $hoSo->gioi_tinh) === 'NAM')>Nam</option>
                            <option value="NU" @selected(old('gioi_tinh', $hoSo->gioi_tinh) === 'NU')>Nữ</option>
                            <option value="KHAC" @selected(old('gioi_tinh', $hoSo->gioi_tinh) === 'KHAC')>Khác</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="ghi_chu" class="block text-xs font-semibold text-gray-600 mb-1">Ghi chú chăm sóc nội bộ</label>
                    <textarea id="ghi_chu" name="ghi_chu" rows="3" maxlength="1000" placeholder="Thói quen chơi, yêu cầu đặc biệt..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">{{ old('ghi_chu', $hoSo->ghi_chu) }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer transition">
                    Lưu thông tin khách hàng
                </button>
            </form>

            {{-- Điều chỉnh điểm thưởng --}}
            <form method="POST" action="{{ route('quan-tri.khach-hang.dieu-chinh-diem', $khachHang) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-800 border-b border-gray-100 pb-2">Điều chỉnh điểm thưởng</h3>
                <p class="text-xs text-gray-500">Nhập số dương để cộng điểm (tự xét thăng hạng), nhập số âm để trừ điểm khả dụng.</p>

                <div>
                    <label for="so_diem" class="block text-xs font-semibold text-gray-600 mb-1">Số điểm cộng / trừ <span class="text-rose-500">*</span></label>
                    <input id="so_diem" name="so_diem" type="number" min="-10000" max="10000" required value="{{ old('so_diem') }}" placeholder="VD: 50 hoặc -20" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                </div>

                <div>
                    <label for="ly_do" class="block text-xs font-semibold text-gray-600 mb-1">Lý do điều chỉnh <span class="text-rose-500">*</span></label>
                    <input id="ly_do" name="ly_do" type="text" maxlength="400" required value="{{ old('ly_do') }}" placeholder="VD: Tặng điểm tri ân sinh nhật" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <button type="submit" class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg text-sm cursor-pointer transition">
                    Cập nhật điểm thưởng
                </button>
            </form>
        </div>

        {{-- Cột phải: Lịch sử đơn đặt sân & Lịch sử giao dịch điểm --}}
        <div class="xl:col-span-2 space-y-6">
            {{-- Lịch sử đơn đặt sân --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">Lịch sử đơn đặt sân</h3>
                    <span class="text-xs text-gray-500">{{ (int) ($thongKeDon->tong_don ?? 0) }} đơn</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-2.5">Mã đơn</th>
                                <th class="px-4 py-2.5">Sân / Thời gian</th>
                                <th class="px-4 py-2.5 text-right">Tổng tiền</th>
                                <th class="px-4 py-2.5 text-center">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($donGanDay as $don)
                                @php $tomTatCd = $don->tomTatLichCoDinh(); @endphp
                                <tr data-row-href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="hover:bg-emerald-50/40 cursor-pointer transition">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="font-mono font-semibold text-emerald-700 hover:underline">{{ $don->ma_don_code }}</a>
                                        <div class="text-[11px] text-gray-400">{{ $don->ngay_tao?->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-700">
                                        @if ($tomTatCd)
                                            <div class="font-medium text-gray-800">{{ $tomTatCd['ten_san'] }} ({{ $tomTatCd['gio_bat_dau'] }}–{{ $tomTatCd['gio_ket_thuc'] }})</div>
                                            <div class="text-gray-500">{{ $tomTatCd['tu_ngay']->format('d/m/Y') }} – {{ $tomTatCd['den_ngay']->format('d/m/Y') }} ({{ $tomTatCd['so_buoi'] }} buổi)</div>
                                        @else
                                            @foreach ($don->chiTietDatSans->take(2) as $ct)
                                                <div>{{ $ct->san?->ten_san }} - {{ $ct->ngay_choi->format('d/m/Y') }} {{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</div>
                                            @endforeach
                                            @if ($don->chiTietDatSans->count() > 2)
                                                <div class="text-gray-400">+{{ $don->chiTietDatSans->count() - 2 }} khung giờ khác</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900 whitespace-nowrap">{{ $tien($don->tong_thanh_toan) }}</td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        @include('partials.trang-thai-don', ['don' => $don])
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">Khách hàng chưa có đơn đặt sân nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($donGanDay->hasPages())
                    <div class="px-4 py-3 border-t border-gray-100">
                        {{ $donGanDay->links() }}
                    </div>
                @endif
            </div>

            {{-- Lịch sử tích điểm & đổi thưởng --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-800">Lịch sử giao dịch điểm (20 gần nhất)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-2.5">Thời gian</th>
                                <th class="px-4 py-2.5">Nội dung</th>
                                <th class="px-4 py-2.5 text-right">Điểm</th>
                                <th class="px-4 py-2.5 text-right">Số dư sau</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($lichSuDiem as $gd)
                                <tr>
                                    <td class="px-4 py-2.5 text-xs text-gray-500 whitespace-nowrap">{{ $gd->ngay_tao?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-2.5 text-xs text-gray-700">{{ $gd->mo_ta }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-semibold whitespace-nowrap {{ $gd->so_diem >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $gd->so_diem >= 0 ? '+' : '' }}{{ number_format($gd->so_diem) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono text-gray-700 whitespace-nowrap">{{ number_format($gd->so_du_sau) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">Chưa có giao dịch điểm nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
