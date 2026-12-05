@extends('layouts.quan-tri')

@section('tieu-de', 'Lịch Cố Định - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $tenTrangThai = ['CHO_THANH_TOAN' => 'Chờ đóng tiền tháng đầu', 'HOAT_DONG' => 'Đang giữ sân', 'TAM_DUNG' => 'Tạm dừng', 'HET_HAN' => 'Đã hết (không gia hạn)', 'DA_HUY' => 'Đã dừng'];
    $chonThu = collect(old('cac_thu', []))->map(fn ($t) => (int) $t);
@endphp
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Lịch cố định hàng tuần</h2>
    </div>

    @if (Auth::user()->coQuyen('bang_gia.quan_ly') && isset($coSoQuanLy) && $coSoQuanLy->isNotEmpty())
        <form method="POST" action="{{ route('quan-tri.lich-co-dinh.cau-hinh-giam') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="sm:col-span-5">
                <label for="lcd_giam_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở áp dụng mức giảm cố định</label>
                <select id="lcd_giam_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">Tất cả cơ sở ({{ $coSoQuanLy->count() }})</option>
                    @foreach ($coSoQuanLy as $csItem)
                        <option value="{{ $csItem->ma_co_so }}">
                            {{ $csItem->ten_co_so }} (hiện tại: {{ $csItem->nhanPhanTramGiamCoDinh() }}%)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-4">
                <label for="lcd_phan_tram_giam" class="block text-xs font-semibold text-gray-600 mb-1">Phần trăm giảm lịch cố định (%)</label>
                <input
                    id="lcd_phan_tram_giam"
                    type="number"
                    name="phan_tram_giam_co_dinh"
                    value="{{ old('phan_tram_giam_co_dinh', $coSoQuanLy->first()->phanTramGiamCoDinh()) }}"
                    min="0"
                    max="100"
                    step="0.5"
                    required
                    data-label="Phần trăm giảm lịch cố định"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                >
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer">
                    Lưu % giảm
                </button>
            </div>
        </form>
    @endif


    @if ($sans->isNotEmpty())
        <form method="POST" action="{{ route('quan-tri.lich-co-dinh.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            @csrf
            <div>
                <label for="so_dien_thoai" class="block text-xs font-semibold text-gray-600 mb-1">SĐT khách</label>
                <input id="so_dien_thoai" name="so_dien_thoai" required inputmode="tel" value="{{ old('so_dien_thoai') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
            </div>
            <div>
                <label for="ho_ten" class="block text-xs font-semibold text-gray-600 mb-1">Họ tên (nếu khách mới)</label>
                <input id="ho_ten" name="ho_ten" maxlength="150" value="{{ old('ho_ten') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="md:col-span-2">
                <label for="ma_san" class="block text-xs font-semibold text-gray-600 mb-1">Sân</label>
                <select id="ma_san" name="ma_san" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($sans as $san)
                        <option value="{{ $san->ma_san }}" @selected((string) old('ma_san') === (string) $san->ma_san)>{{ $san->coSo->ten_co_so }} — {{ $san->ten_san }}</option>
                    @endforeach
                </select>
            </div>
            <fieldset class="md:col-span-2">
                <legend class="block text-xs font-semibold text-gray-600 mb-1">Các thứ trong tuần</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Models\LichDatCoDinh::TEN_THU as $so => $ten)
                        <label class="flex items-center gap-1.5 px-3 py-1.5 border border-gray-300 rounded-lg text-sm cursor-pointer has-[:checked]:bg-emerald-50 has-[:checked]:border-emerald-500">
                            <input type="checkbox" name="cac_thu[]" value="{{ $so }}" @checked($chonThu->contains($so))> {{ $ten }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="gio_bat_dau" class="block text-xs font-semibold text-gray-600 mb-1">Từ giờ</label>
                <input type="time" id="gio_bat_dau" name="gio_bat_dau" step="1800" required value="{{ old('gio_bat_dau', '18:00') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label for="gio_ket_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Đến giờ</label>
                <input type="time" id="gio_ket_thuc" name="gio_ket_thuc" step="1800" required value="{{ old('gio_ket_thuc', '20:00') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label for="tu_ngay" class="block text-xs font-semibold text-gray-600 mb-1">Bắt đầu từ ngày</label>
                <input type="date" id="tu_ngay" name="tu_ngay" required min="{{ now()->toDateString() }}" value="{{ old('tu_ngay', now()->toDateString()) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label for="kieu_giu_cho" class="block text-xs font-semibold text-gray-600 mb-1">Giữ chỗ tháng đầu</label>
                <select id="kieu_giu_cho" name="kieu_giu_cho" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="{{ \App\Services\DatSan\DatSanService::GIU_CHO_DEN_GIO_CHOI }}">Đến buổi chơi đầu tiên</option>
                    <option value="{{ \App\Services\DatSan\DatSanService::GIU_CHO_15_PHUT }}" @selected(old('kieu_giu_cho') === \App\Services\DatSan\DatSanService::GIU_CHO_15_PHUT)>Khách đang ở quầy (15 phút)</option>
                </select>
            </div>
            <div>
                <label for="ma_khuyen_mai" class="block text-xs font-semibold text-gray-600 mb-1">Mã khuyến mãi (tháng đầu)</label>
                <input id="ma_khuyen_mai" name="ma_khuyen_mai" maxlength="50" value="{{ old('ma_khuyen_mai') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase">
            </div>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-sm cursor-pointer">Tạo lịch</button>
        </form>
    @endif

    <div class="flex gap-2">
        <a href="{{ route('quan-tri.lich-co-dinh.index') }}" class="px-4 py-2 rounded-lg text-sm font-medium border {{ request('trang_thai', 'DANG_CHAY') === 'DANG_CHAY' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-300' }}">Đang chạy</a>
        <a href="{{ route('quan-tri.lich-co-dinh.index', ['trang_thai' => 'TAT_CA']) }}" class="px-4 py-2 rounded-lg text-sm font-medium border {{ request('trang_thai') === 'TAT_CA' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-300' }}">Tất cả</a>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-5 py-3">Khách</th>
                    <th class="px-5 py-3">Sân / lịch</th>
                    <th class="px-5 py-3">Trạng thái</th>
                    <th class="px-5 py-3">Các tháng</th>
                    <th class="px-5 py-3 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachLich as $lich)
                    <tr>
                        <td class="px-5 py-3">{{ $lich->khachHang?->ho_ten }}<div class="text-xs text-gray-500 font-mono">{{ $lich->khachHang?->so_dien_thoai }}</div></td>
                        <td class="px-5 py-3">
                            {{ $lich->san?->ten_san }} <span class="text-gray-400">· {{ $lich->san?->coSo?->ten_co_so }}</span>
                            <div class="text-xs text-gray-600">{{ $lich->moTaThu() }} · {{ substr($lich->gio_bat_dau, 0, 5) }}–{{ substr($lich->gio_ket_thuc, 0, 5) }} · từ {{ $lich->tu_ngay->format('d/m/Y') }}</div>
                        </td>
                        <td class="px-5 py-3">
                            {{ $tenTrangThai[$lich->trang_thai] ?? $lich->trang_thai }}
                            @if ($lich->trang_thai === 'HOAT_DONG')
                                <div class="text-xs text-gray-500">Đã giữ đến {{ $lich->den_ngay->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-xs space-y-0.5">
                            @foreach ($lich->donThangs->take(3) as $don)
                                <div><a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="text-emerald-700 hover:underline font-mono">{{ $don->ky_lich_co_dinh->format('m/Y') }}</a> · {{ $tien($don->tong_thanh_toan) }} · @include('partials.trang-thai-don', ['don' => $don])</div>
                            @endforeach
                        </td>
                        <td class="px-5 py-3 text-right">
                            @if (in_array($lich->trang_thai, ['CHO_THANH_TOAN', 'HOAT_DONG'], true))
                                <form method="POST" action="{{ route('quan-tri.lich-co-dinh.dung', $lich) }}" class="inline-flex gap-1" data-confirm="Dừng lịch cố định này? Đơn tháng đang chờ đóng tiền (nếu có) sẽ bị hủy." data-confirm-title="Xác nhận dừng lịch cố định" data-confirm-btn="Dừng lịch" data-confirm-variant="danger">
                                    @csrf
                                    <input name="ly_do" required maxlength="500" placeholder="Lý do" aria-label="Lý do dừng" class="w-28 px-2 py-1 border border-gray-300 rounded text-xs">
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-semibold cursor-pointer">Dừng lịch</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">Chưa có lịch cố định nào.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($danhSachLich->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">{{ $danhSachLich->links() }}</div>
        @endif
    </div>
</div>
@endsection
