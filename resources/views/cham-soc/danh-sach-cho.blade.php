@extends('layouts.khach')

@section('tieu-de', 'Danh sách chờ sân')

@section('noi-dung')
@php
    $ngayToiDa = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
    $coSoChonMacDinh = (int) old('ma_co_so', request('ma_co_so', $danhSachCoSo->first()?->ma_co_so));
    $sanChonCu = (string) old('ma_san', '');
    $gioBatDauCu = (string) old('gio_bat_dau', '18:00');
    $gioKetThucCu = (string) old('gio_ket_thuc', '19:00');

    $duLieuCoSoJs = $danhSachCoSo->map(function ($cs) {
        return [
            'ma_co_so' => (int) $cs->ma_co_so,
            'ten_co_so' => $cs->ten_co_so,
            'gio_mo_cua' => substr((string) $cs->gio_mo_cua, 0, 5),
            'gio_dong_cua' => substr((string) $cs->gio_dong_cua, 0, 5),
            'sans' => $cs->sans->map(fn ($s) => [
                'ma_san' => (int) $s->ma_san,
                'ten_san' => $s->ten_san,
            ])->values()->all(),
        ];
    })->values()->all();

    $nhanTrangThaiCho = [
        'DANG_CHO' => ['Đang chờ', 'bg-amber-100 text-amber-800'],
        'DA_BAO' => ['Đã báo có sân', 'bg-emerald-100 text-emerald-800'],
        'DA_HUY' => ['Đã hủy', 'bg-gray-100 text-gray-600'],
        'HET_HAN' => ['Hết hạn', 'bg-rose-100 text-rose-700'],
    ];
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Danh sách chờ sân (Waitlist)</h1>
        <p class="text-sm text-gray-500 mt-1">Khi khung giờ mong muốn đang bận, bạn có thể đăng ký chờ. Hệ thống sẽ gửi thông báo ngay khi có sân trống (không tự đặt hộ).</p>
    </div>

    @include('partials.thong-bao')

    <form method="POST" action="{{ route('danh-sach-cho.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-gray-800">Đăng ký nhận thông báo khi có sân trống</h2>
            <span id="gio-mo-cua-goi-y" class="text-xs text-gray-500"></span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label for="cho_ma_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở *</label>
                <select id="cho_ma_co_so" name="ma_co_so" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected($coSoChonMacDinh === (int) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cho_ma_san" class="block text-xs font-semibold text-gray-600 mb-1">Sân (tùy chọn)</label>
                <select id="cho_ma_san" name="ma_san" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">Bất kỳ sân nào</option>
                    @foreach ($danhSachCoSo as $cs)
                        @if ($coSoChonMacDinh === (int) $cs->ma_co_so)
                            @foreach ($cs->sans as $s)
                                <option value="{{ $s->ma_san }}" @selected($sanChonCu === (string) $s->ma_san)>{{ $s->ten_san }}</option>
                            @endforeach
                        @endif
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cho_ngay_choi" class="block text-xs font-semibold text-gray-600 mb-1">Ngày chơi *</label>
                <input
                    type="date"
                    id="cho_ngay_choi"
                    name="ngay_choi"
                    required
                    min="{{ now()->toDateString() }}"
                    max="{{ $ngayToiDa }}"
                    value="{{ old('ngay_choi', request('ngay_choi', now()->addDay()->toDateString())) }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white"
                >
            </div>
            <div>
                <label for="cho_gio_bat_dau" class="block text-xs font-semibold text-gray-600 mb-1">Từ giờ *</label>
                <select id="cho_gio_bat_dau" name="gio_bat_dau" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white">
                    <option value="{{ $gioBatDauCu }}">{{ $gioBatDauCu }}</option>
                </select>
            </div>
            <div>
                <label for="cho_gio_ket_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Đến giờ *</label>
                <select id="cho_gio_ket_thuc" name="gio_ket_thuc" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white">
                    <option value="{{ $gioKetThucCu }}">{{ $gioKetThucCu }}</option>
                </select>
            </div>
        </div>
        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Đăng ký chờ</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Cơ sở / Sân</th>
                    <th class="px-4 py-3 text-left">Ngày &amp; Giờ</th>
                    <th class="px-4 py-3 text-left">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSach as $cho)
                    @php
                        [$tenTt, $mauTt] = $nhanTrangThaiCho[$cho->trang_thai] ?? [$cho->trang_thai, 'bg-gray-100 text-gray-600'];
                    @endphp
                    <tr>
                        <td class="px-4 py-3">{{ $cho->coSo?->ten_co_so }} · <strong>{{ $cho->san?->ten_san ?? 'Bất kỳ sân nào' }}</strong></td>
                        <td class="px-4 py-3 font-mono">{{ $cho->ngay_choi?->format('d/m/Y') }} ({{ substr($cho->gio_bat_dau, 0, 5) }}–{{ substr($cho->gio_ket_thuc, 0, 5) }})</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $mauTt }}">{{ $tenTt }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($cho->trang_thai === 'DANG_CHO')
                                <form
                                    method="POST"
                                    action="{{ route('danh-sach-cho.huy', $cho) }}"
                                    data-confirm="Bạn chắc chắn muốn hủy yêu cầu chờ khung giờ {{ substr($cho->gio_bat_dau, 0, 5) }}–{{ substr($cho->gio_ket_thuc, 0, 5) }} ngày {{ $cho->ngay_choi?->format('d/m/Y') }}?"
                                    data-confirm-title="Xác nhận hủy chờ sân"
                                    data-confirm-btn="Hủy yêu cầu chờ"
                                    data-confirm-variant="danger"
                                >
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hủy chờ</button>
                                </form>
                            @elseif ($cho->trang_thai === 'DA_BAO')
                                <a href="{{ route('dat-san.index', ['ma_co_so' => $cho->ma_co_so, 'ngay' => $cho->ngay_choi->toDateString()]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Đặt ngay</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Bạn chưa đăng ký danh sách chờ nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $danhSach->links() }}</div>
</div>

<script>
(function () {
    const danhSachCoSo = @json($duLieuCoSoJs, JSON_UNESCAPED_UNICODE);
    const selCoSo = document.getElementById('cho_ma_co_so');
    const selSan = document.getElementById('cho_ma_san');
    const selTu = document.getElementById('cho_gio_bat_dau');
    const selDen = document.getElementById('cho_gio_ket_thuc');
    const goiYGio = document.getElementById('gio-mo-cua-goi-y');

    if (!selCoSo || !selSan || !selTu || !selDen) return;

    const gioSangPhut = (hhmm) => {
        const parts = String(hhmm || '').split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    };

    const phutSangGio = (phut) => {
        const h = Math.floor(phut / 60).toString().padStart(2, '0');
        const m = (phut % 60).toString().padStart(2, '0');
        return `${h}:${m}`;
    };

    const timCoSoHienTai = () => danhSachCoSo.find((c) => String(c.ma_co_so) === String(selCoSo.value)) || danhSachCoSo[0] || null;

    const capNhatGioKetThuc = (giaTriUuTien = null) => {
        const cs = timCoSoHienTai();
        if (!cs) return;
        const tuPhut = gioSangPhut(selTu.value);
        const dongPhut = gioSangPhut(cs.gio_dong_cua);
        const hienTai = giaTriUuTien || selDen.value;

        selDen.innerHTML = '';
        const cacMoc = [];
        for (let p = tuPhut + 30; p <= dongPhut; p += 30) {
            const nhan = phutSangGio(p);
            cacMoc.push(nhan);
            const opt = document.createElement('option');
            opt.value = nhan;
            const soGio = (p - tuPhut) / 60;
            const nhanThoiLuong = (p - tuPhut) === 30 ? '30 phút' : `${Number.isInteger(soGio) ? soGio : soGio.toString().replace('.', ',')} giờ`;
            opt.textContent = `${nhan} (${nhanThoiLuong})`;
            selDen.appendChild(opt);
        }

        const macDinh = phutSangGio(Math.min(tuPhut + 60, dongPhut));
        if (cacMoc.includes(hienTai)) {
            selDen.value = hienTai;
        } else if (cacMoc.includes(macDinh)) {
            selDen.value = macDinh;
        } else if (cacMoc.length > 0) {
            selDen.value = cacMoc[0];
        }
    };

    const capNhatTheoCoSo = (sanUuTien = null, tuUuTien = null, denUuTien = null) => {
        const cs = timCoSoHienTai();
        if (!cs) return;

        if (goiYGio) {
            goiYGio.textContent = `Giờ mở cửa cơ sở: ${cs.gio_mo_cua} – ${cs.gio_dong_cua}`;
        }

        // Lọc lại danh sách sân theo cơ sở
        const sanHienTai = sanUuTien !== null ? sanUuTien : selSan.value;
        selSan.innerHTML = '<option value="">Bất kỳ sân nào</option>';
        (cs.sans || []).forEach((s) => {
            const opt = document.createElement('option');
            opt.value = String(s.ma_san);
            opt.textContent = s.ten_san;
            selSan.appendChild(opt);
        });
        if (sanHienTai && (cs.sans || []).some((s) => String(s.ma_san) === String(sanHienTai))) {
            selSan.value = String(sanHienTai);
        } else {
            selSan.value = '';
        }

        // Dựng danh sách mốc "Từ giờ" khớp giờ mở cửa -> đóng cửa - 30p
        const moPhut = gioSangPhut(cs.gio_mo_cua);
        const dongPhut = gioSangPhut(cs.gio_dong_cua);
        const tuHienTai = tuUuTien || selTu.value;
        selTu.innerHTML = '';
        const cacMocTu = [];
        for (let p = moPhut; p + 30 <= dongPhut; p += 30) {
            const nhan = phutSangGio(p);
            cacMocTu.push(nhan);
            const opt = document.createElement('option');
            opt.value = nhan;
            opt.textContent = nhan;
            selTu.appendChild(opt);
        }

        if (cacMocTu.includes(tuHienTai)) {
            selTu.value = tuHienTai;
        } else if (cacMocTu.includes('18:00')) {
            selTu.value = '18:00';
        } else if (cacMocTu.length > 0) {
            selTu.value = cacMocTu[0];
        }

        capNhatGioKetThuc(denUuTien);
    };

    selCoSo.addEventListener('change', () => capNhatTheoCoSo('', null, null));
    selTu.addEventListener('change', () => capNhatGioKetThuc(null));

    capNhatTheoCoSo(@json($sanChonCu), @json($gioBatDauCu), @json($gioKetThucCu));
})();
</script>
@endsection
