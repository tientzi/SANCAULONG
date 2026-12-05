@extends('layouts.quan-tri')

@section('tieu-de', 'Quản Lý Khách Hàng - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $maHangLoc = request('ma_hang');
    $trangThaiLoc = request('trang_thai');
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Quản lý khách hàng</h2>
            <p class="text-sm text-gray-500 mt-1">Theo dõi hồ sơ, hạng thành viên, điểm tích lũy và lịch sử đặt sân của khách hàng.</p>
        </div>
    </div>

    {{-- Thống kê tổng quan & lọc nhanh theo hạng --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
        <a href="{{ route('quan-tri.khach-hang.index') }}" class="bg-white rounded-xl border {{ ! $maHangLoc && ! $trangThaiLoc ? 'border-emerald-500 bg-emerald-50/30' : 'border-gray-200 hover:border-emerald-300' }} p-4 shadow-xs transition block">
            <div class="text-xs font-medium text-gray-500">Tổng khách hàng</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($tongKhach) }}</div>
            <div class="text-[11px] text-gray-500 mt-1">{{ $soDangHoatDong }} hoạt động, {{ $soBiKhoa }} khóa</div>
        </a>

        @foreach ($cacHang as $hang)
            @php
                $dangChon = (string) $maHangLoc === (string) $hang->ma_hang;
                $soKhachHang = (int) ($demTheoHangRaw[$hang->ma_hang] ?? 0);
            @endphp
            <a href="{{ route('quan-tri.khach-hang.index', ['ma_hang' => $hang->ma_hang]) }}" class="bg-white rounded-xl border {{ $dangChon ? 'border-emerald-500 bg-emerald-50/40' : 'border-gray-200 hover:border-emerald-300' }} p-4 shadow-xs transition block">
                <div class="text-xs font-medium text-gray-500 truncate">{{ $hang->ten_hang }}</div>
                <div class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($soKhachHang) }}</div>
                <div class="text-[11px] text-gray-400 mt-1">Từ {{ number_format($hang->diem_toi_thieu) }} điểm</div>
            </a>
        @endforeach

        <a href="{{ route('quan-tri.khach-hang.index', ['trang_thai' => 'LOCKED']) }}" class="bg-white rounded-xl border {{ $trangThaiLoc === 'LOCKED' ? 'border-rose-400 bg-rose-50/30' : 'border-gray-200 hover:border-gray-300' }} p-4 shadow-xs transition block">
            <div class="text-xs font-medium text-gray-500">Tài khoản bị khóa</div>
            <div class="text-2xl font-bold {{ $soBiKhoa > 0 ? 'text-rose-600' : 'text-gray-800' }} mt-1">{{ number_format($soBiKhoa) }}</div>
            <div class="text-[11px] text-gray-400 mt-1">Bấm để lọc nhanh</div>
        </a>
    </div>

    {{-- Bộ lọc tìm kiếm --}}
    <form method="GET" action="{{ route('quan-tri.khach-hang.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-4">
            <label for="tu_khoa" class="block text-xs font-semibold text-gray-600 mb-1">Tìm kiếm</label>
            <input id="tu_khoa" name="tu_khoa" value="{{ request('tu_khoa') }}" placeholder="Họ tên, số điện thoại hoặc email..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div class="lg:col-span-3">
            <label for="ma_hang" class="block text-xs font-semibold text-gray-600 mb-1">Hạng thành viên</label>
            <select id="ma_hang" name="ma_hang" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="">Tất cả hạng</option>
                @foreach ($cacHang as $hang)
                    <option value="{{ $hang->ma_hang }}" @selected((string) $maHangLoc === (string) $hang->ma_hang)>{{ $hang->ten_hang }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="trang_thai" class="block text-xs font-semibold text-gray-600 mb-1">Trạng thái</label>
            <select id="trang_thai" name="trang_thai" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="">Tất cả</option>
                <option value="ACTIVE" @selected($trangThaiLoc === 'ACTIVE')>Hoạt động</option>
                <option value="CHUA_KICH_HOAT" @selected($trangThaiLoc === 'CHUA_KICH_HOAT')>Chờ kích hoạt</option>
                <option value="LOCKED" @selected($trangThaiLoc === 'LOCKED')>Đã khóa</option>
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="sap_xep" class="block text-xs font-semibold text-gray-600 mb-1">Sắp xếp</label>
            <select id="sap_xep" name="sap_xep" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="moi_nhat" @selected($sapXep === 'moi_nhat')>Mới nhất</option>
                <option value="diem_cao" @selected($sapXep === 'diem_cao')>Điểm cao nhất</option>
                <option value="chi_tieu" @selected($sapXep === 'chi_tieu')>Chi tiêu cao nhất</option>
            </select>
        </div>
        <div class="lg:col-span-1 flex gap-1.5">
            <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white px-3 py-2 rounded-lg text-sm font-medium cursor-pointer">Lọc</button>
        </div>
    </form>

    {{-- Bảng danh sách khách hàng --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-5 py-3">Khách hàng</th>
                    <th class="px-5 py-3">Liên hệ</th>
                    <th class="px-5 py-3">Hạng thành viên</th>
                    <th class="px-5 py-3 text-right">Điểm (Tích lũy / Khả dụng)</th>
                    <th class="px-5 py-3 text-right">Đơn hoàn thành / Chi tiêu</th>
                    <th class="px-5 py-3 text-center">Trạng thái</th>
                    <th class="px-5 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachKhach as $kh)
                    @php
                        $hoSo = $kh->hoSoKhachHang;
                        $tenHang = $hoSo?->hang?->ten_hang ?? ($hangMacDinh?->ten_hang ?? 'Thành viên Đồng');
                        $maCodeHang = $hoSo?->hang?->ma_code ?? 'DONG';
                        $diemTichLuy = (int) ($hoSo?->diem_tich_luy ?? 0);
                        $diemKhaDung = (int) ($hoSo?->diem_kha_dung ?? 0);
                    @endphp
                    <tr data-row-href="{{ route('quan-tri.khach-hang.show', $kh) }}" class="hover:bg-emerald-50/40 cursor-pointer transition">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-gray-900">{{ $kh->ho_ten }}</div>
                            <div class="text-xs text-gray-400">Tham gia {{ $kh->ngay_tao?->format('d/m/Y') ?? '---' }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-mono text-gray-800">{{ $kh->so_dien_thoai ?: 'Chưa có SĐT' }}</div>
                            <div class="text-xs text-gray-500">{{ $kh->email ?: 'Tạo tại quầy (chưa có email)' }}</div>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $maCodeHang === 'DONG' ? 'bg-gray-100 text-gray-700 border border-gray-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
                                {{ $tenHang }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="font-semibold text-gray-900">{{ number_format($diemTichLuy) }} điểm</div>
                            <div class="text-xs text-emerald-700">Khả dụng: {{ number_format($diemKhaDung) }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="font-semibold text-gray-900">{{ $tien($kh->tong_chi_tieu ?? 0) }}</div>
                            <div class="text-xs text-gray-500">{{ (int) $kh->don_hoan_thanh_count }} / {{ (int) $kh->tong_don_count }} đơn</div>
                        </td>
                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                            @if ($kh->trang_thai === 'ACTIVE')
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Hoạt động</span>
                            @elseif ($kh->trang_thai === 'LOCKED')
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">Đã khóa</span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">Chờ kích hoạt</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <a href="{{ route('quan-tri.khach-hang.show', $kh) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                                Chi tiết &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-gray-500">Không tìm thấy khách hàng nào phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($danhSachKhach->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">
                {{ $danhSachKhach->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
