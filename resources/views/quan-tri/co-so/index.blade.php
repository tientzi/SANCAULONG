@extends('layouts.quan-tri')

@section('tieu-de', 'Danh Sách Cơ Sở Sân - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <!-- Tiêu đề trang & Nút thêm mới -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Quản Lý Cơ Sở Sân</h2>
            <p class="text-sm text-gray-500 mt-1">Danh sách tất cả cơ sở sân cầu lông trong hệ thống.</p>
        </div>

        @if (Auth::user()->isAdmin() || Auth::user()->isOwner())
            <a href="{{ route('quan-tri.co-so.create') }}" class="inline-flex items-center justify-center space-x-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2.5 rounded-lg shadow-sm transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Thêm cơ sở mới</span>
            </a>
        @endif
    </div>

    <!-- Cấu hình giá sân dùng chung (áp dụng 1 lần cho toàn bộ hoặc từng cơ sở) -->
    @if (Auth::user()->coQuyen('bang_gia.quan_ly') && $coSoQuanLy->isNotEmpty())
        @php
            $coSoGiaChon = (string) ($coSoGiaChon ?? old('ma_co_so', ''));
            $giaQuanLy = collect($coSoQuanLy)->mapWithKeys(fn ($cs) => [(string) $cs->ma_co_so => $bangGiaTheoCoSo[(string) $cs->ma_co_so]]);
            $thuongMin = (int) $giaQuanLy->min('gia_gio_thuong');
            $thuongMax = (int) $giaQuanLy->max('gia_gio_thuong');
            $caoDiemMin = (int) $giaQuanLy->min('gia_gio_cao_diem');
            $caoDiemMax = (int) $giaQuanLy->max('gia_gio_cao_diem');
            $cacMocHienTai = $giaQuanLy->pluck('gio_bat_dau_cao_diem')->unique()->values();
            $giamMin = (float) $giaQuanLy->min('phan_tram_giam_co_dinh');
            $giamMax = (float) $giaQuanLy->max('phan_tram_giam_co_dinh');
            $dinhDangPct = fn (float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

            if ($coSoGiaChon !== '' && isset($bangGiaTheoCoSo[$coSoGiaChon])) {
                $hienTai = $bangGiaTheoCoSo[$coSoGiaChon];
                $nhanThuongBadge = number_format($hienTai['gia_gio_thuong'], 0, ',', '.').' đ/giờ';
                $nhanMocBadge = 'từ '.$hienTai['gio_bat_dau_cao_diem'];
                $nhanCaoDiemBadge = number_format($hienTai['gia_gio_cao_diem'], 0, ',', '.').' đ/giờ';
                $nhanGiamBadge = $hienTai['nhan_giam_co_dinh'].'%';
            } else {
                $nhanThuongBadge = $thuongMin === $thuongMax
                    ? number_format($thuongMin, 0, ',', '.').' đ/giờ'
                    : number_format($thuongMin, 0, ',', '.').' – '.number_format($thuongMax, 0, ',', '.').' đ/giờ';
                $nhanMocBadge = $cacMocHienTai->count() === 1
                    ? 'từ '.$cacMocHienTai->first()
                    : 'theo từng cơ sở';
                $nhanCaoDiemBadge = $caoDiemMin === $caoDiemMax
                    ? number_format($caoDiemMin, 0, ',', '.').' đ/giờ'
                    : number_format($caoDiemMin, 0, ',', '.').' – '.number_format($caoDiemMax, 0, ',', '.').' đ/giờ';
                $nhanGiamBadge = $giamMin === $giamMax
                    ? $dinhDangPct($giamMin).'%'
                    : $dinhDangPct($giamMin).'% – '.$dinhDangPct($giamMax).'%';
            }

            $mocChungChon = old('gio_bat_dau_cao_diem', $dongGiaChung['gio_bat_dau_cao_diem']);
            $giaThuongChung = old('gia_gio_thuong', $dongGiaChung['gia_gio_thuong']);
            $giaCaoDiemChung = old('gia_gio_cao_diem', $dongGiaChung['gia_gio_cao_diem']);
            $phanTramGiamChung = old('phan_tram_giam_co_dinh', $dongGiaChung['phan_tram_giam_co_dinh'] ?? $coSoQuanLy->first()->phanTramGiamCoDinh());
        @endphp
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-bold text-gray-900">Cấu hình giá sân</h3>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-lg bg-gray-50 border border-gray-200 text-gray-700">
                        Giờ thường: <strong id="dg_badge_thuong" class="text-emerald-700">{{ $nhanThuongBadge }}</strong>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-gray-50 border border-gray-200 text-gray-700">
                        Cao điểm (<span id="dg_badge_moc">{{ $nhanMocBadge }}</span>): <strong id="dg_badge_cao_diem" class="text-amber-700">{{ $nhanCaoDiemBadge }}</strong>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-gray-50 border border-gray-200 text-gray-700">
                        Giảm lịch cố định: <strong id="dg_badge_giam" class="text-purple-700">{{ $nhanGiamBadge }}</strong>
                    </span>
                </div>
            </div>

            <form method="POST" action="{{ route('quan-tri.co-so.dong-gia-chung') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                @csrf
                <div>
                    <label for="dg_co_so" class="block text-xs font-medium text-gray-700 mb-1">Phạm vi áp dụng</label>
                    <select id="dg_co_so" name="ma_co_so" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="" @selected($coSoGiaChon === '')>Tất cả cơ sở ({{ $coSoQuanLy->count() }})</option>
                        @foreach ($coSoQuanLy as $csItem)
                            <option value="{{ $csItem->ma_co_so }}" @selected($coSoGiaChon === (string) $csItem->ma_co_so)>
                                {{ $csItem->ten_co_so }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="dg_moc" class="block text-xs font-medium text-gray-700 mb-1">Giờ bắt đầu cao điểm</label>
                    <select id="dg_moc" name="gio_bat_dau_cao_diem" class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($danhSachMocChung as $moc)
                            <option value="{{ $moc }}" @selected($mocChungChon === $moc)>Từ {{ $moc }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="dg_thuong" class="block text-xs font-medium text-gray-700 mb-1">Giá giờ thường (đ/giờ)</label>
                    <input
                        id="dg_thuong"
                        type="number"
                        name="gia_gio_thuong"
                        value="{{ $giaThuongChung }}"
                        min="1000"
                        max="10000000"
                        step="1000"
                        required
                        data-label="Giá giờ thường"
                        class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                </div>

                <div>
                    <label for="dg_cao_diem" class="block text-xs font-medium text-gray-700 mb-1">Giá giờ cao điểm (đ/giờ)</label>
                    <input
                        id="dg_cao_diem"
                        type="number"
                        name="gia_gio_cao_diem"
                        value="{{ $giaCaoDiemChung }}"
                        min="1000"
                        max="10000000"
                        step="1000"
                        required
                        data-label="Giá giờ cao điểm"
                        class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                </div>

                <div>
                    <label for="dg_giam_cd" class="block text-xs font-medium text-gray-700 mb-1">Giảm lịch cố định (%)</label>
                    <input
                        id="dg_giam_cd"
                        type="number"
                        name="phan_tram_giam_co_dinh"
                        value="{{ $phanTramGiamChung }}"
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
        </div>

        <script>
            (function () {
                const duLieuGia = @json($giaQuanLy);
                const danhSachMocMacDinh = @json($danhSachMocChung);
                const selCoSo = document.getElementById('dg_co_so');
                const selMoc = document.getElementById('dg_moc');
                const inpThuong = document.getElementById('dg_thuong');
                const inpCaoDiem = document.getElementById('dg_cao_diem');
                const inpGiam = document.getElementById('dg_giam_cd');
                const badgeThuong = document.getElementById('dg_badge_thuong');
                const badgeMoc = document.getElementById('dg_badge_moc');
                const badgeCaoDiem = document.getElementById('dg_badge_cao_diem');
                const badgeGiam = document.getElementById('dg_badge_giam');
                if (!selCoSo || !selMoc) return;

                const dinhDangVnd = (n) => Math.round(Number(n) || 0).toLocaleString('vi-VN') + ' đ/giờ';
                const dinhDangPct = (n) => {
                    const num = Number(n) || 0;
                    return (Number.isInteger(num) ? String(num) : num.toFixed(2).replace(/\.?0+$/, '')) + '%';
                };

                const napMoc = (mocs, giaTriChon) => {
                    const ds = Array.isArray(mocs) && mocs.length > 0 ? mocs : danhSachMocMacDinh;
                    selMoc.innerHTML = '';
                    ds.forEach((m) => {
                        const opt = document.createElement('option');
                        opt.value = m;
                        opt.textContent = 'Từ ' + m;
                        if (m === giaTriChon) opt.selected = true;
                        selMoc.appendChild(opt);
                    });
                    if (selMoc.selectedIndex < 0 && selMoc.options.length > 0) {
                        selMoc.selectedIndex = 0;
                    }
                };

                const capNhatTheoCoSo = (ghiDeInput) => {
                    const id = selCoSo.value;
                    const tatCa = Object.values(duLieuGia);
                    if (tatCa.length === 0) return;

                    if (id && duLieuGia[id]) {
                        const cs = duLieuGia[id];
                        badgeThuong.textContent = dinhDangVnd(cs.gia_gio_thuong);
                        badgeMoc.textContent = 'từ ' + cs.gio_bat_dau_cao_diem;
                        badgeCaoDiem.textContent = dinhDangVnd(cs.gia_gio_cao_diem);
                        badgeGiam.textContent = dinhDangPct(cs.phan_tram_giam_co_dinh);
                        if (ghiDeInput) {
                            napMoc(cs.moc_hop_le, cs.gio_bat_dau_cao_diem);
                            inpThuong.value = cs.gia_gio_thuong;
                            inpCaoDiem.value = cs.gia_gio_cao_diem;
                            inpGiam.value = cs.phan_tram_giam_co_dinh;
                        }
                        return;
                    }

                    // Tất cả cơ sở: hiển thị khoảng giá thực tế nếu khác nhau
                    const minThuong = Math.min(...tatCa.map((c) => Number(c.gia_gio_thuong)));
                    const maxThuong = Math.max(...tatCa.map((c) => Number(c.gia_gio_thuong)));
                    const minCao = Math.min(...tatCa.map((c) => Number(c.gia_gio_cao_diem)));
                    const maxCao = Math.max(...tatCa.map((c) => Number(c.gia_gio_cao_diem)));
                    const mocsDuyNhat = [...new Set(tatCa.map((c) => c.gio_bat_dau_cao_diem))];
                    const minGiam = Math.min(...tatCa.map((c) => Number(c.phan_tram_giam_co_dinh)));
                    const maxGiam = Math.max(...tatCa.map((c) => Number(c.phan_tram_giam_co_dinh)));

                    badgeThuong.textContent = minThuong === maxThuong
                        ? dinhDangVnd(minThuong)
                        : Math.round(minThuong).toLocaleString('vi-VN') + ' – ' + dinhDangVnd(maxThuong);
                    badgeMoc.textContent = mocsDuyNhat.length === 1 ? 'từ ' + mocsDuyNhat[0] : 'theo từng cơ sở';
                    badgeCaoDiem.textContent = minCao === maxCao
                        ? dinhDangVnd(minCao)
                        : Math.round(minCao).toLocaleString('vi-VN') + ' – ' + dinhDangVnd(maxCao);
                    badgeGiam.textContent = minGiam === maxGiam
                        ? dinhDangPct(minGiam)
                        : dinhDangPct(minGiam) + ' – ' + dinhDangPct(maxGiam);

                    if (ghiDeInput) {
                        const dau = tatCa[0];
                        napMoc(danhSachMocMacDinh, dau.gio_bat_dau_cao_diem);
                        inpThuong.value = dau.gia_gio_thuong;
                        inpCaoDiem.value = dau.gia_gio_cao_diem;
                        inpGiam.value = dau.phan_tram_giam_co_dinh;
                    }
                };

                selCoSo.addEventListener('change', () => capNhatTheoCoSo(true));
                // Nếu trang load sẵn một cơ sở cụ thể, đồng bộ danh sách mốc theo cơ sở đó
                if (selCoSo.value && duLieuGia[selCoSo.value]) {
                    napMoc(duLieuGia[selCoSo.value].moc_hop_le, selMoc.value);
                }
            })();
        </script>
    @endif

    <!-- Thanh tìm kiếm & lọc -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <form action="{{ route('quan-tri.co-so.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <input
                    type="text"
                    name="tu_khoa"
                    value="{{ request('tu_khoa') }}"
                    placeholder="Tìm theo mã, tên cơ sở hoặc địa chỉ..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
            </div>

            <div class="flex items-center space-x-2">
                <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition cursor-pointer">
                    Tìm kiếm
                </button>
                @if (request()->filled('tu_khoa'))
                    <a href="{{ route('quan-tri.co-so.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm font-medium transition">
                        Đặt lại
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Bảng dữ liệu -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase text-xs tracking-wider">
                        <th class="px-5 py-3.5">Mã & Tên cơ sở</th>
                        @if (Auth::user()->isAdmin() || Auth::user()->isStaff())
                            <th class="px-5 py-3.5">Chủ sân</th>
                        @endif
                        <th class="px-5 py-3.5 text-center">Số sân</th>
                        <th class="px-5 py-3.5">Địa chỉ</th>
                        <th class="px-5 py-3.5">Giờ mở / đóng</th>
                        <th class="px-5 py-3.5 text-center">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse ($danhSachCoSo as $coSo)
                        <tr data-row-href="{{ route('quan-tri.co-so.show', $coSo) }}" class="hover:bg-emerald-50/40 cursor-pointer transition">
                            <!-- Mã & Tên -->
                            <td class="px-5 py-4">
                                <div class="font-bold text-gray-900">{{ $coSo->ten_co_so }}</div>
                                <div class="text-xs text-gray-500 font-mono mt-0.5">{{ $coSo->ma_co_so_code }}</div>
                                @if (isset($bangGiaTheoCoSo[(string) $coSo->ma_co_so]))
                                    @php $gCs = $bangGiaTheoCoSo[(string) $coSo->ma_co_so]; @endphp
                                    <div class="text-[11px] text-gray-600 mt-1">
                                        Thường <strong class="text-emerald-700">{{ number_format($gCs['gia_gio_thuong'], 0, ',', '.') }}đ</strong>
                                        | Cao điểm ({{ $gCs['gio_bat_dau_cao_diem'] }}) <strong class="text-amber-700">{{ number_format($gCs['gia_gio_cao_diem'], 0, ',', '.') }}đ</strong>
                                        | Cố định <strong class="text-purple-700">-{{ $gCs['nhan_giam_co_dinh'] }}%</strong>
                                    </div>
                                @endif
                            </td>

                            <!-- Chủ sân (với Admin & Staff) -->
                            @if (Auth::user()->isAdmin() || Auth::user()->isStaff())
                                <td class="px-5 py-4">
                                    <div class="font-medium text-gray-800">{{ $coSo->chuSan?->ho_ten ?? '---' }}</div>
                                    <div class="text-xs text-gray-500">{{ $coSo->chuSan?->so_dien_thoai }}</div>
                                </td>
                            @endif

                            <!-- Số sân -->
                            <td class="px-5 py-4 text-center">
                                <a href="{{ route('quan-tri.san.index', $coSo) }}" class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 hover:text-blue-800 border border-blue-200 transition" title="Quản lý sân của cơ sở">
                                    {{ $coSo->sans_count }} sân &rarr;
                                </a>
                            </td>

                            <!-- Địa chỉ -->
                            <td class="px-5 py-4 max-w-xs">
                                <div class="truncate text-gray-800" title="{{ $coSo->dia_chi }}">
                                    {{ $coSo->dia_chi }}
                                </div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    {{ $coSo->phuong_xa ? $coSo->phuong_xa . ', ' : '' }}{{ $coSo->tinh_thanh }}
                                </div>
                            </td>

                            <!-- Giờ mở / đóng -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-mono text-xs font-medium text-gray-800 bg-gray-100 px-2 py-1 rounded">
                                    {{ substr($coSo->gio_mo_cua, 0, 5) }} - {{ substr($coSo->gio_dong_cua, 0, 5) }}
                                </span>
                                @if ($coSo->so_dien_thoai)
                                    <div class="text-xs text-gray-500 mt-1">SĐT: {{ $coSo->so_dien_thoai }}</div>
                                @endif
                            </td>

                            <!-- Trạng thái -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if ($coSo->dang_hoat_dong)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        Hoạt động
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                                        Tạm ngừng
                                    </span>
                                @endif
                            </td>

                            <!-- Thao tác -->
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center space-x-1.5">
                                    <!-- Quản lý sân -->
                                    <a href="{{ route('quan-tri.san.index', $coSo) }}" class="p-1.5 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Quản lý danh sách sân">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                                        </svg>
                                    </a>

                                    <!-- Xem chi tiết -->
                                    <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="p-1.5 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Xem chi tiết cơ sở">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>

                                    @if (Auth::user()->isAdmin() || (Auth::user()->isOwner() && (int)$coSo->ma_chu_san === (int)Auth::id()))
                                        <!-- Sửa -->
                                        <a href="{{ route('quan-tri.co-so.edit', $coSo) }}" class="p-1.5 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Chỉnh sửa">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>

                                        <!-- Đổi trạng thái (Ngừng HĐ / Kích hoạt) -->
                                        <form
                                            action="{{ route('quan-tri.co-so.destroy', $coSo) }}"
                                            method="POST"
                                            class="inline"
                                            data-confirm="Bạn có chắc chắn muốn {{ $coSo->dang_hoat_dong ? 'ngừng hoạt động' : 'kích hoạt lại' }} cơ sở '{{ $coSo->ten_co_so }}'?"
                                            data-confirm-title="Xác nhận đổi trạng thái cơ sở"
                                            data-confirm-btn="{{ $coSo->dang_hoat_dong ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}"
                                            data-confirm-variant="{{ $coSo->dang_hoat_dong ? 'danger' : 'primary' }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 {{ $coSo->dang_hoat_dong ? 'text-gray-600 hover:text-rose-600 hover:bg-rose-50' : 'text-gray-600 hover:text-emerald-600 hover:bg-emerald-50' }} rounded-lg transition cursor-pointer"
                                                title="{{ $coSo->dang_hoat_dong ? 'Ngừng hoạt động' : 'Kích hoạt lại' }}"
                                            >
                                                @if ($coSo->dang_hoat_dong)
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                                    </svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                @endif
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ (Auth::user()->isAdmin() || Auth::user()->isStaff()) ? 7 : 6 }}" class="px-5 py-12 text-center text-gray-500">
                                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                                <p class="text-base font-medium text-gray-700">Chưa có cơ sở sân nào.</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ request()->filled('tu_khoa') ? 'Không tìm thấy cơ sở phù hợp với từ khóa.' : 'Hãy thêm cơ sở sân đầu tiên để bắt đầu quản lý.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($danhSachCoSo->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">
                {{ $danhSachCoSo->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
