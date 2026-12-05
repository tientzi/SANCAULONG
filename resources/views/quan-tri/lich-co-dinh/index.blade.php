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
        @php
            $giamTheoCoSo = $coSoQuanLy->mapWithKeys(fn ($cs) => [
                (string) $cs->ma_co_so => [
                    'ten_co_so' => $cs->ten_co_so,
                    'phan_tram' => $cs->phanTramGiamCoDinh(),
                    'nhan' => $cs->nhanPhanTramGiamCoDinh(),
                ],
            ]);
            $lcdCoSoChon = (string) old('ma_co_so', session('lcd_giam_ma_co_so', ''));
            if ($lcdCoSoChon !== '' && ! $giamTheoCoSo->has($lcdCoSoChon)) {
                $lcdCoSoChon = '';
            }
            $lcdMin = (float) $giamTheoCoSo->min('phan_tram');
            $lcdMax = (float) $giamTheoCoSo->max('phan_tram');
            $fmtPct = fn (float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
            if ($lcdCoSoChon !== '') {
                $nhanGiamLcdBadge = $giamTheoCoSo[$lcdCoSoChon]['nhan'].'%';
                $giaTriGiamLcdMacDinh = $giamTheoCoSo[$lcdCoSoChon]['phan_tram'];
            } else {
                $nhanGiamLcdBadge = $lcdMin === $lcdMax
                    ? $fmtPct($lcdMin).'%'
                    : $fmtPct($lcdMin).'% – '.$fmtPct($lcdMax).'%';
                $giaTriGiamLcdMacDinh = $coSoQuanLy->first()->phanTramGiamCoDinh();
            }
        @endphp
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-bold text-gray-900">Cấu hình giảm giá lịch cố định</h3>
                <span class="px-2.5 py-1 rounded-lg bg-gray-50 border border-gray-200 text-xs text-gray-700">
                    Mức giảm hiện tại: <strong id="lcd_badge_giam" class="text-purple-700">{{ $nhanGiamLcdBadge }}</strong>
                </span>
            </div>
            <form method="POST" action="{{ route('quan-tri.lich-co-dinh.cau-hinh-giam') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label for="lcd_giam_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở áp dụng mức giảm cố định</label>
                    <select id="lcd_giam_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="" @selected($lcdCoSoChon === '')>Tất cả cơ sở ({{ $coSoQuanLy->count() }})</option>
                        @foreach ($coSoQuanLy as $csItem)
                            <option value="{{ $csItem->ma_co_so }}" @selected($lcdCoSoChon === (string) $csItem->ma_co_so)>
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
                        value="{{ old('phan_tram_giam_co_dinh', $giaTriGiamLcdMacDinh) }}"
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
        </div>
        <script>
            (function () {
                const duLieuGiam = @json($giamTheoCoSo);
                const selCoSo = document.getElementById('lcd_giam_co_so');
                const inpGiam = document.getElementById('lcd_phan_tram_giam');
                const badgeGiam = document.getElementById('lcd_badge_giam');
                if (!selCoSo || !inpGiam || !badgeGiam) return;

                const fmtPct = (n) => {
                    const num = Number(n) || 0;
                    return (Number.isInteger(num) ? String(num) : num.toFixed(2).replace(/\.?0+$/, '')) + '%';
                };

                selCoSo.addEventListener('change', () => {
                    const id = selCoSo.value;
                    const tatCa = Object.values(duLieuGiam);
                    if (tatCa.length === 0) return;

                    if (id && duLieuGiam[id]) {
                        badgeGiam.textContent = fmtPct(duLieuGiam[id].phan_tram);
                        inpGiam.value = duLieuGiam[id].phan_tram;
                        return;
                    }

                    const minV = Math.min(...tatCa.map((c) => Number(c.phan_tram)));
                    const maxV = Math.max(...tatCa.map((c) => Number(c.phan_tram)));
                    badgeGiam.textContent = minV === maxV ? fmtPct(minV) : fmtPct(minV) + ' – ' + fmtPct(maxV);
                    inpGiam.value = tatCa[0].phan_tram;
                });
            })();
        </script>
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
            @php
                $lcdGioBd = old('gio_bat_dau', '18:00');
                $lcdGioKt = old('gio_ket_thuc', '20:00');
                $cacMoc24h = [];
                for ($p = 0; $p <= 24 * 60; $p += 30) {
                    $cacMoc24h[] = sprintf('%02d:%02d', intdiv($p, 60), $p % 60);
                }
            @endphp
            <div>
                <label for="gio_bat_dau" class="block text-xs font-semibold text-gray-600 mb-1">Từ giờ (24h)</label>
                <select id="gio_bat_dau" name="gio_bat_dau" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white">
                    @foreach (array_slice($cacMoc24h, 0, -1) as $g)
                        <option value="{{ $g }}" @selected($lcdGioBd === $g)>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gio_ket_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Đến giờ (24h)</label>
                <select id="gio_ket_thuc" name="gio_ket_thuc" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white">
                    @foreach (array_slice($cacMoc24h, 1) as $g)
                        <option value="{{ $g }}" @selected($lcdGioKt === $g)>{{ $g === '24:00' ? '24:00 (12h đêm)' : $g }}</option>
                    @endforeach
                </select>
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
            <div class="md:col-span-2">
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-sm cursor-pointer">Tạo lịch</button>
            </div>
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
                            {{ $lich->san?->ten_san }} <span class="text-gray-400">({{ $lich->san?->coSo?->ten_co_so }})</span>
                            <div class="text-xs text-gray-600">{{ $lich->moTaThu() }} ({{ substr($lich->gio_bat_dau, 0, 5) }}–{{ substr($lich->gio_ket_thuc, 0, 5) }}), từ {{ $lich->tu_ngay->format('d/m/Y') }}</div>
                        </td>
                        <td class="px-5 py-3">
                            {{ $tenTrangThai[$lich->trang_thai] ?? $lich->trang_thai }}
                            @if ($lich->trang_thai === 'HOAT_DONG')
                                <div class="text-xs text-gray-500">Đã giữ đến {{ $lich->den_ngay->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-xs space-y-0.5">
                            @foreach ($lich->donThangs->take(3) as $don)
                                <div><a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="text-emerald-700 hover:underline font-mono">{{ $don->ky_lich_co_dinh->format('m/Y') }}</a> - {{ $tien($don->tong_thanh_toan) }} @include('partials.trang-thai-don', ['don' => $don])</div>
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
