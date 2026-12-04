@extends('layouts.quan-tri')

@section('tieu-de', 'Báo Cáo Doanh Thu - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $maxNgay = max(array_values($baoCao['theoNgay']) ?: [0]);
    $maxGio = max(array_values($baoCao['lapDay']['theoGio']) ?: [0]);
    $tenTrangThai = ['GIU_CHO' => 'Đang giữ chỗ', 'DA_XAC_NHAN' => 'Đã xác nhận', 'DA_NHAN_SAN' => 'Đã nhận sân', 'HOAN_THANH' => 'Hoàn thành', 'DA_HUY' => 'Đã hủy', 'HET_HAN' => 'Hết hạn'];
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Báo cáo doanh thu</h2>
            <p class="text-sm text-gray-500 mt-1">Doanh thu = tiền thực nhận của các đơn còn hiệu lực, theo ngày nhận tiền. Đơn hủy / hết hạn không tính; tiền khách đã trả cho các đơn đó nằm ở mục "phải hoàn".</p>
        </div>
        @php
            $thamSoXuat = array_filter([
                'tu_ngay' => $tu->toDateString(),
                'den_ngay' => $den->toDateString(),
                'ma_co_so' => $maCoSoChon ?: null,
            ]);
        @endphp
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('quan-tri.bao-cao-doanh-thu.xuat', array_merge(['dinhDang' => 'pdf'], $thamSoXuat)) }}" class="px-3 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Xuất PDF</a>
            <a href="{{ route('quan-tri.bao-cao-doanh-thu.xuat', array_merge(['dinhDang' => 'xlsx'], $thamSoXuat)) }}" class="px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Xuất Excel (.xlsx)</a>
            <a href="{{ route('quan-tri.bao-cao-doanh-thu.xuat', array_merge(['dinhDang' => 'csv'], $thamSoXuat)) }}" class="px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold">Xuất CSV</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $loi)
                <div>{{ $loi }}</div>
            @endforeach
        </div>
    @endif

    {{-- Bộ lọc: một hàng phía trên --}}
    <form method="GET" action="{{ route('quan-tri.bao-cao-doanh-thu.index') }}" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div>
            <label for="ma_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở</label>
            <select id="ma_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="">{{ Auth::user()->isAdmin() ? 'Toàn hệ thống' : 'Tất cả cơ sở của tôi' }}</option>
                @foreach ($danhSachCoSo as $cs)
                    <option value="{{ $cs->ma_co_so }}" @selected($maCoSoChon === $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tu_ngay" class="block text-xs font-semibold text-gray-600 mb-1">Từ ngày</label>
            <input type="date" id="tu_ngay" name="tu_ngay" value="{{ $tu->toDateString() }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div>
            <label for="den_ngay" class="block text-xs font-semibold text-gray-600 mb-1">Đến ngày</label>
            <input type="date" id="den_ngay" name="den_ngay" value="{{ $den->toDateString() }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Xem báo cáo</button>
    </form>

    {{-- Các chỉ số chính --}}
    <div class="grid grid-cols-2 lg:grid-cols-7 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 col-span-2 lg:col-span-1">
            <div class="text-xs font-semibold text-gray-500 uppercase">Doanh thu đặt sân</div>
            <div class="text-2xl font-bold text-gray-900 mt-1" data-chi-so="doanh-thu">{{ $tien($baoCao['tongDaThu']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <div class="text-xs font-semibold text-gray-500 uppercase">Bán lẻ POS</div>
            <div class="text-lg font-semibold text-emerald-700 mt-1" data-chi-so="doanh-thu-pos">{{ $tien($baoCao['doanhThuPos'] ?? 0) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <div class="text-xs font-semibold text-gray-500 uppercase">Phí thành viên</div>
            <div class="text-lg font-semibold text-gray-900 mt-1" data-chi-so="phi-thanh-vien">{{ $tien($baoCao['phiThanhVien']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <div class="text-xs font-semibold text-gray-500 uppercase">Tiền mặt</div>
            <div class="text-lg font-semibold text-gray-900 mt-1">{{ $tien($baoCao['theoPhuongThuc']['TIEN_MAT']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <div class="text-xs font-semibold text-gray-500 uppercase">Chuyển khoản</div>
            <div class="text-lg font-semibold text-gray-900 mt-1">{{ $tien($baoCao['theoPhuongThuc']['CHUYEN_KHOAN']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <div class="text-xs font-semibold text-gray-500 uppercase">Đã hoàn trong kỳ</div>
            <div class="text-lg font-semibold text-gray-900 mt-1">{{ $tien($baoCao['daHoan']) }}</div>
            <div class="text-xs text-gray-500 mt-1">Còn phải hoàn: <strong class="{{ $baoCao['phaiHoan'] > 0 ? 'text-rose-700' : '' }}">{{ $tien($baoCao['phaiHoan']) }}</strong></div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <div class="text-xs font-semibold text-gray-500 uppercase">Tỷ lệ lấp đầy</div>
            <div class="text-lg font-semibold text-gray-900 mt-1">{{ number_format($baoCao['lapDay']['tong'], 1, ',', '.') }}%</div>
            <div class="text-xs text-gray-500 mt-1">Giờ sân có khách / giờ mở cửa</div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {{-- Doanh thu theo ngày: thanh ngang, số ghi ngay bên cạnh --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Doanh thu theo ngày</div>
            <div class="max-h-[32rem] overflow-y-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Doanh thu từng ngày trong kỳ</caption>
                    <tbody>
                        @foreach (array_reverse($baoCao['theoNgay'], true) as $ngay => $soTien)
                            <tr class="hover:bg-gray-50" title="{{ \Carbon\Carbon::parse($ngay)->format('d/m/Y') }}: {{ $tien($soTien) }}">
                                <th scope="row" class="px-5 py-1 text-left font-normal text-gray-600 whitespace-nowrap w-24">{{ \Carbon\Carbon::parse($ngay)->format('d/m') }}</th>
                                <td class="py-1">
                                    <div class="h-4 bg-emerald-600 rounded-r" style="width: {{ $maxNgay > 0 ? max(round($soTien / $maxNgay * 100, 1), $soTien > 0 ? 1 : 0) : 0 }}%"></div>
                                </td>
                                <td class="px-5 py-1 text-right text-gray-900 whitespace-nowrap w-32">{{ $tien($soTien) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Lấp đầy theo khung giờ --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100">
                    <div class="font-semibold text-gray-800">Tỷ lệ lấp đầy theo khung giờ</div>
                    <div class="text-xs text-gray-500">Khung giờ cao là giờ vàng; khung thấp có thể cân nhắc giảm giá.</div>
                </div>
                <table class="w-full text-sm">
                    <caption class="sr-only">Tỷ lệ lấp đầy theo từng khung 1 giờ</caption>
                    <tbody>
                        @forelse ($baoCao['lapDay']['theoGio'] as $gio => $tyLe)
                            <tr class="hover:bg-gray-50" title="{{ sprintf('%02d:00–%02d:00', $gio, $gio + 1) }}: {{ number_format($tyLe, 1, ',', '.') }}%">
                                <th scope="row" class="px-5 py-1 text-left font-normal text-gray-600 whitespace-nowrap w-28 font-mono">{{ sprintf('%02d:00–%02d:00', $gio, $gio + 1) }}</th>
                                <td class="py-1">
                                    <div class="h-4 bg-emerald-600 rounded-r" style="width: {{ $maxGio > 0 ? max(round($tyLe / 100 * 100, 1), $tyLe > 0 ? 1 : 0) : 0 }}%"></div>
                                </td>
                                <td class="px-5 py-1 text-right text-gray-900 whitespace-nowrap w-20">{{ number_format($tyLe, 1, ',', '.') }}%</td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-4 text-gray-500">Chưa có sân hoạt động.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Số đơn theo trạng thái --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Số đơn có lượt chơi trong kỳ</div>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($tenTrangThai as $ma => $ten)
                            <tr>
                                <th scope="row" class="px-5 py-2 text-left font-normal text-gray-600">{{ $ten }}</th>
                                <td class="px-5 py-2 text-right font-semibold text-gray-900">{{ $baoCao['soDon'][$ma] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
