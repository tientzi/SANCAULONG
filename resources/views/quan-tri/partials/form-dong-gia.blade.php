@php
    $coQuyenSuaGia = auth()->user()?->coQuyen('bang_gia.quan_ly')
        && (auth()->user()->isAdmin() || (int) $coSo->ma_chu_san === (int) auth()->id());
    $gioMo = $dongGiaHienTai['gio_mo_cua'];
    $gioDong = $dongGiaHienTai['gio_dong_cua'];
    $mocChon = old('gio_bat_dau_cao_diem', $dongGiaHienTai['gio_bat_dau_cao_diem']);
    $giaThuong = old('gia_gio_thuong', $dongGiaHienTai['gia_gio_thuong']);
    $giaCaoDiem = old('gia_gio_cao_diem', $dongGiaHienTai['gia_gio_cao_diem']);
    $phanTramGiam = old('phan_tram_giam_co_dinh', $coSo->phanTramGiamCoDinh());
@endphp

<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
        <h3 class="text-base font-bold text-gray-900">Cấu hình giá sân</h3>
        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
            {{ $gioMo }} – {{ $gioDong }}
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
        <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500">Giờ thường</div>
                <div class="font-mono text-xs text-gray-700 mt-0.5">{{ $gioMo }} – {{ $dongGiaHienTai['gio_bat_dau_cao_diem'] }}</div>
            </div>
            <div class="text-base font-bold text-emerald-700">
                {{ number_format($dongGiaHienTai['gia_gio_thuong'], 0, ',', '.') }} đ/giờ
            </div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500">Giờ cao điểm</div>
                <div class="font-mono text-xs text-gray-700 mt-0.5">{{ $dongGiaHienTai['gio_bat_dau_cao_diem'] }} – {{ $gioDong }}</div>
            </div>
            <div class="text-base font-bold text-amber-700">
                {{ number_format($dongGiaHienTai['gia_gio_cao_diem'], 0, ',', '.') }} đ/giờ
            </div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500">Giảm lịch cố định</div>
                <div class="text-xs text-gray-500 mt-0.5">Trên tổng tiền sân</div>
            </div>
            <div class="text-base font-bold text-purple-700">
                {{ $coSo->nhanPhanTramGiamCoDinh() }}%
            </div>
        </div>
    </div>

    @if ($coQuyenSuaGia && ! empty($danhSachMocCaoDiem))
        <form method="POST" action="{{ route('quan-tri.co-so.dong-gia', $coSo) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end pt-1">
            @csrf
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Giờ bắt đầu cao điểm</label>
                <select name="gio_bat_dau_cao_diem" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($danhSachMocCaoDiem as $moc)
                        <option value="{{ $moc }}" @selected($mocChon === $moc)>Từ {{ $moc }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Giá giờ thường (đ/giờ)</label>
                <input
                    type="number"
                    name="gia_gio_thuong"
                    value="{{ $giaThuong }}"
                    min="1000"
                    max="10000000"
                    step="1000"
                    required
                    data-label="Giá giờ thường"
                    class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Giá giờ cao điểm (đ/giờ)</label>
                <input
                    type="number"
                    name="gia_gio_cao_diem"
                    value="{{ $giaCaoDiem }}"
                    min="1000"
                    max="10000000"
                    step="1000"
                    required
                    data-label="Giá giờ cao điểm"
                    class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Giảm lịch cố định (%)</label>
                <input
                    type="number"
                    name="phan_tram_giam_co_dinh"
                    value="{{ $phanTramGiam }}"
                    min="0"
                    max="100"
                    step="0.5"
                    required
                    data-label="Giảm lịch cố định"
                    class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            <div>
                <button
                    type="submit"
                    class="w-full px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    Áp dụng giá
                </button>
            </div>
        </form>
    @endif
</div>
