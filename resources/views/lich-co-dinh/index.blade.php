@extends('layouts.khach')

@section('tieu-de', 'Đăng Ký Lịch Cố Định')

@section('noi-dung')
@php
    $homNayStr = now()->toDateString();
    $ngayToiDaStr = now()->addDays(\App\Services\DatSan\DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
    $cacThuCu = collect(old('cac_thu', [1, 2, 3, 4, 5, 6, 7]))->map(fn ($v) => (int) $v)->all();
    $coSoChonCu = (int) old('ma_co_so', $danhSachCoSo->first()?->ma_co_so);
    $coSoMacDinh = $danhSachCoSo->firstWhere('ma_co_so', $coSoChonCu) ?? $danhSachCoSo->first();
    $nhanGiamMacDinh = $coSoMacDinh ? $coSoMacDinh->nhanPhanTramGiamCoDinh() : '10';
    $sanChonCu = (string) old('ma_san', '');
    $gioBdCu = (string) old('gio_bat_dau', '05:00');
    $gioKtCu = (string) old('gio_ket_thuc', '07:00');
    $soNgayCu = (int) old('so_ngay', 30);
    $nhanThu = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Đăng ký Lịch cố định</h1>
        <p class="text-sm text-gray-500 mt-1">Giữ sân cố định theo khung giờ yêu thích suốt tháng — tiết kiệm hơn và không lo hết sân giờ đẹp.</p>
    </div>

    {{-- Quyền lợi lịch cố định --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3.5">
            <div class="font-bold text-emerald-900">Giảm <span class="lcd-pct-text">{{ $nhanGiamMacDinh }}</span>% tổng hóa đơn</div>
            <p class="text-emerald-700 mt-0.5">Tự động trừ <span class="lcd-pct-text">{{ $nhanGiamMacDinh }}</span>% trên tổng tiền sân của toàn bộ các buổi trong gói cố định.</p>
        </div>
        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-3.5">
            <div class="font-bold text-indigo-900">Đồng giá ngày thường cả ngày lễ</div>
            <p class="text-indigo-700 mt-0.5">Quyền lợi riêng: dù ngày lễ vẫn tính đúng giá ngày thường, không phụ thu +20%.</p>
        </div>
        <div class="bg-purple-50 border border-purple-200 rounded-xl p-3.5">
            <div class="font-bold text-purple-900">Khóa sân riêng trên lịch</div>
            <p class="text-purple-700 mt-0.5">Khung giờ cố định được khóa cứng trên ma trận đặt sân, không ai đặt đè được.</p>
        </div>
    </div>

    @include('partials.thong-bao')

    @if ($danhSachCoSo->isEmpty())
        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-500">Hiện chưa có cơ sở nào mở đăng ký lịch cố định.</div>
    @else
        <form method="POST" action="{{ route('lich-co-dinh.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="lcd_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở *</label>
                    <select id="lcd_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        @foreach ($danhSachCoSo as $cs)
                            <option value="{{ $cs->ma_co_so }}" @selected($coSoChonCu === (int) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lcd_san" class="block text-xs font-semibold text-gray-600 mb-1">Sân cố định *</label>
                    <select id="lcd_san" name="ma_san" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white"></select>
                </div>
                <div>
                    <label for="lcd_tu_ngay" class="block text-xs font-semibold text-gray-600 mb-1">Ngày bắt đầu *</label>
                    <input type="date" id="lcd_tu_ngay" name="tu_ngay" required min="{{ $homNayStr }}" max="{{ $ngayToiDaStr }}" value="{{ old('tu_ngay', now()->addDay()->toDateString()) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                </div>
                <div>
                    <label for="lcd_so_ngay" class="block text-xs font-semibold text-gray-600 mb-1">Thời hạn gói *</label>
                    <select id="lcd_so_ngay" name="so_ngay" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="30" @selected($soNgayCu === 30)>30 ngày (1 tháng)</option>
                        <option value="14" @selected($soNgayCu === 14)>14 ngày (2 tuần)</option>
                        <option value="7" @selected($soNgayCu === 7)>7 ngày (1 tuần)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <div class="lg:col-span-7 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-600">Các thứ chơi trong tuần *</span>
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <button type="button" onclick="chonNhomThu([1,2,3,4,5,6,7])" class="px-2 py-0.5 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 cursor-pointer">Mỗi ngày (30/30)</button>
                            <button type="button" onclick="chonNhomThu([1,2,3,4,5])" class="px-2 py-0.5 rounded bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 cursor-pointer">T2–T6</button>
                            <button type="button" onclick="chonNhomThu([2,4,6])" class="px-2 py-0.5 rounded bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 cursor-pointer">T3 · T5 · T7</button>
                            <button type="button" onclick="chonNhomThu([1,3,5])" class="px-2 py-0.5 rounded bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 cursor-pointer">T2 · T4 · T6</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-1.5">
                        @foreach ($nhanThu as $soThu => $tenThu)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="cac_thu[]" value="{{ $soThu }}" @checked(in_array($soThu, $cacThuCu, true)) class="peer sr-only chk-thu-lcd">
                                <span class="flex items-center justify-center py-2 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-700 peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-checked:text-white transition">
                                    {{ $tenThu }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                    <div>
                        <label for="lcd_gio_bd" class="block text-xs font-semibold text-gray-600 mb-1">Từ giờ *</label>
                        <select id="lcd_gio_bd" name="gio_bat_dau" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white"></select>
                    </div>
                    <div>
                        <label for="lcd_gio_kt" class="block text-xs font-semibold text-gray-600 mb-1">Đến giờ *</label>
                        <select id="lcd_gio_kt" name="gio_ket_thuc" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white"></select>
                    </div>
                </div>
            </div>

            {{-- Bảng ước tính chi phí minh bạch --}}
            <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-4 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                <div class="md:col-span-8 space-y-1 text-xs text-gray-700">
                    <div class="flex flex-wrap gap-x-6 gap-y-1">
                        <span>Số buổi dự kiến: <strong id="lcd-so-buoi" class="text-gray-900">0 buổi</strong></span>
                        <span>Tổng thời lượng: <strong id="lcd-tong-gio" class="text-gray-900">0 giờ</strong></span>
                        <span>Đơn giá/buổi (đồng giá ngày thường): <strong id="lcd-gia-buoi" class="text-gray-900">0 đ</strong></span>
                    </div>
                    <div class="flex flex-wrap gap-x-6 gap-y-1 pt-1">
                        <span>Tạm tính gốc: <strong id="lcd-tong-goc">0 đ</strong></span>
                        <span class="text-emerald-700">Ưu đãi cố định (-<span class="lcd-pct-text">{{ $nhanGiamMacDinh }}</span>%): <strong id="lcd-tien-giam">-0 đ</strong></span>
                        <span class="text-sm font-bold text-emerald-900">Thanh toán dự kiến: <span id="lcd-thanh-toan">0 đ</span></span>
                    </div>
                    <p class="text-[11px] text-gray-500 pt-0.5">Nếu có ngày trùng lịch đã đặt trước, hệ thống sẽ tự động bỏ qua ngày đó và chỉ tính tiền các buổi trống thực tế.</p>
                </div>
                <div class="md:col-span-4">
                    @guest
                        <a href="{{ route('dang-nhap') }}" class="block text-center w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Đăng nhập để đăng ký</a>
                    @else
                        @if (Auth::user()->isCustomer())
                            <button type="submit" id="btn-dang-ky-lcd" class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                                Đăng ký lịch cố định (-<span class="lcd-pct-text">{{ $nhanGiamMacDinh }}</span>%)
                            </button>
                        @else
                            <a href="{{ route('quan-tri.lich-co-dinh.index') }}" class="block text-center w-full py-2.5 px-4 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">Quản lý lịch cố định (Quản trị)</a>
                        @endif
                    @endguest
                </div>
            </div>
        </form>
    @endif

    {{-- Danh sách lịch cố định của khách --}}
    @if ($lichCuaToi->isNotEmpty())
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800 text-sm">Lịch cố định của tôi</div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Cơ sở / Sân</th>
                        <th class="px-4 py-2.5 text-left">Lịch lặp &amp; Khung giờ</th>
                        <th class="px-4 py-2.5 text-left">Hiệu lực</th>
                        <th class="px-4 py-2.5 text-center">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($lichCuaToi as $lich)
                        <tr>
                            <td class="px-4 py-2.5"><strong>{{ $lich->san?->ten_san }}</strong> · {{ $lich->san?->coSo?->ten_co_so }}</td>
                            <td class="px-4 py-2.5">{{ $lich->moTaThu() }} · <span class="font-mono font-semibold">{{ substr($lich->gio_bat_dau, 0, 5) }}–{{ substr($lich->gio_ket_thuc, 0, 5) }}</span></td>
                            <td class="px-4 py-2.5 text-xs text-gray-600">{{ $lich->tu_ngay?->format('d/m/Y') }} – {{ $lich->den_ngay?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 text-center text-xs font-semibold">
                                @if ($lich->trang_thai === 'HOAT_DONG')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Đang hoạt động</span>
                                @elseif ($lich->trang_thai === 'CHO_THANH_TOAN')
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Chờ thanh toán</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ $lich->trang_thai }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<script>
(function () {
    const dsCoSo = @json($duLieuCoSoJs, JSON_UNESCAPED_UNICODE);
    const selCoSo = document.getElementById('lcd_co_so');
    const selSan = document.getElementById('lcd_san');
    const inpTuNgay = document.getElementById('lcd_tu_ngay');
    const selSoNgay = document.getElementById('lcd_so_ngay');
    const selBd = document.getElementById('lcd_gio_bd');
    const selKt = document.getElementById('lcd_gio_kt');
    if (!selCoSo || !selSan || !selBd || !selKt) return;

    const gioSangPhut = (hhmm) => {
        const [h, m] = String(hhmm || '00:00').split(':').map(Number);
        return (h || 0) * 60 + (m || 0);
    };
    const phutSangGio = (p) => `${String(Math.floor(p / 60)).padStart(2, '0')}:${String(p % 60).padStart(2, '0')}`;
    const tien = (n) => Math.round(n).toLocaleString('vi-VN') + ' đ';

    const coSoHienTai = () => dsCoSo.find((c) => String(c.ma_co_so) === String(selCoSo.value)) || dsCoSo[0];
    const sanHienTai = () => {
        const cs = coSoHienTai();
        return cs ? (cs.sans.find((s) => String(s.ma_san) === String(selSan.value)) || cs.sans[0]) : null;
    };

    window.chonNhomThu = function (cacSo) {
        document.querySelectorAll('.chk-thu-lcd').forEach((cb) => {
            cb.checked = cacSo.includes(Number(cb.value));
        });
        tinhUocTinh();
    };

    const tinhGia1Buoi = (san, tuPhut, denPhut) => {
        if (!san || !san.bang_gia || denPhut <= tuPhut) return 0;
        let tong = 0;
        san.bang_gia.forEach((g) => {
            const gTu = gioSangPhut(g.tu);
            const gDen = gioSangPhut(g.den);
            const segStart = Math.max(tuPhut, gTu);
            const segEnd = Math.min(denPhut, gDen);
            if (segEnd > segStart) {
                tong += ((segEnd - segStart) / 60) * Number(g.gia_gio || 0);
            }
        });
        return tong;
    };

    const tinhUocTinh = () => {
        const san = sanHienTai();
        const tuPhut = gioSangPhut(selBd.value);
        const denPhut = gioSangPhut(selKt.value);
        const soNgay = parseInt(selSoNgay.value, 10) || 30;
        const cacThu = Array.from(document.querySelectorAll('.chk-thu-lcd:checked')).map((cb) => Number(cb.value));

        let soBuoi = 0;
        if (inpTuNgay.value && cacThu.length > 0 && denPhut > tuPhut) {
            const d0 = new Date(inpTuNgay.value + 'T00:00:00');
            for (let i = 0; i < soNgay; i++) {
                const d = new Date(d0.getTime() + i * 86400000);
                const isoDay = d.getDay() === 0 ? 7 : d.getDay();
                if (cacThu.includes(isoDay)) soBuoi++;
            }
        }

        const cs = coSoHienTai();
        const phanTram = cs ? Number(cs.phan_tram_giam_co_dinh ?? 10) : 10;
        const phanTramNhan = Number.isInteger(phanTram) ? String(phanTram) : String(Math.round(phanTram * 100) / 100);
        document.querySelectorAll('.lcd-pct-text').forEach((el) => { el.textContent = phanTramNhan; });

        const gioMoiBuoi = Math.max(0, (denPhut - tuPhut) / 60);
        const giaMoiBuoi = tinhGia1Buoi(san, tuPhut, denPhut);
        const tongGoc = giaMoiBuoi * soBuoi;
        const tienGiam = Math.round(tongGoc * (phanTram / 100));
        const thanhToan = Math.max(0, tongGoc - tienGiam);

        document.getElementById('lcd-so-buoi').textContent = `${soBuoi} buổi`;
        document.getElementById('lcd-tong-gio').textContent = `${(gioMoiBuoi * soBuoi).toString().replace('.', ',')} giờ`;
        document.getElementById('lcd-gia-buoi').textContent = tien(giaMoiBuoi);
        document.getElementById('lcd-tong-goc').textContent = tien(tongGoc);
        document.getElementById('lcd-tien-giam').textContent = `-${tien(tienGiam)}`;
        document.getElementById('lcd-thanh-toan').textContent = tien(thanhToan);
    };

    const capNhatGioKt = (uuTien = null) => {
        const cs = coSoHienTai();
        if (!cs) return;
        const tuP = gioSangPhut(selBd.value);
        const dongP = gioSangPhut(cs.gio_dong_cua);
        const cur = uuTien || selKt.value;
        selKt.innerHTML = '';
        const list = [];
        for (let p = tuP + 30; p <= dongP; p += 30) {
            const nhan = phutSangGio(p);
            list.push(nhan);
            const opt = document.createElement('option');
            opt.value = nhan;
            opt.textContent = `${nhan} (${((p - tuP) / 60).toString().replace('.', ',')} giờ)`;
            selKt.appendChild(opt);
        }
        const def = phutSangGio(Math.min(tuP + 120, dongP));
        selKt.value = list.includes(cur) ? cur : (list.includes(def) ? def : (list[0] || ''));
        tinhUocTinh();
    };

    const capNhatCoSo = (sanUuTien = null, bdUuTien = null, ktUuTien = null) => {
        const cs = coSoHienTai();
        if (!cs) return;
        selSan.innerHTML = '';
        cs.sans.forEach((s) => {
            const opt = document.createElement('option');
            opt.value = String(s.ma_san);
            opt.textContent = s.ten_san;
            selSan.appendChild(opt);
        });
        if (sanUuTien && cs.sans.some((s) => String(s.ma_san) === String(sanUuTien))) {
            selSan.value = String(sanUuTien);
        }

        const moP = gioSangPhut(cs.gio_mo_cua);
        const dongP = gioSangPhut(cs.gio_dong_cua);
        const curBd = bdUuTien || selBd.value;
        selBd.innerHTML = '';
        const listBd = [];
        for (let p = moP; p + 30 <= dongP; p += 30) {
            const nhan = phutSangGio(p);
            listBd.push(nhan);
            const opt = document.createElement('option');
            opt.value = nhan;
            opt.textContent = nhan;
            selBd.appendChild(opt);
        }
        selBd.value = listBd.includes(curBd) ? curBd : (listBd[0] || '');
        capNhatGioKt(ktUuTien);
    };

    selCoSo.addEventListener('change', () => capNhatCoSo(null, null, null));
    selSan.addEventListener('change', tinhUocTinh);
    selBd.addEventListener('change', () => capNhatGioKt(null));
    selKt.addEventListener('change', tinhUocTinh);
    inpTuNgay.addEventListener('change', tinhUocTinh);
    selSoNgay.addEventListener('change', tinhUocTinh);
    document.querySelectorAll('.chk-thu-lcd').forEach((cb) => cb.addEventListener('change', tinhUocTinh));

    capNhatCoSo(@json($sanChonCu), @json($gioBdCu), @json($gioKtCu));
})();
</script>
@endsection
