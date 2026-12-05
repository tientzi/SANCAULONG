{{--
    Bảng lưới giờ dùng chung (trang khách /dat-san và trang đặt tại quầy).
    Biến: $luoi (từ LuoiGioService::dungLuoi), $daChon (Collection các giá trị "maSan|HH:MM" đã chọn).
    Ô trống là checkbox name="o[]" nên phải đặt partial bên trong một <form>.
    Hỗ trợ:
      1. Thanh chọn nhanh theo Giờ bắt đầu -> Giờ kết thúc (chọn chính xác số ô liên tục, không bị lẹm/thiếu 30p) và thêm được nhiều khung giờ trong ngày.
      2. Kéo chuột (Click & Drag) trực tiếp trên lưới để chọn khoảng liên tục trên cùng 1 sân, hoặc bấm từng ô.
      3. Danh sách khung giờ đã chọn hiển thị rõ [Bắt đầu – Kết thúc], có nút +30p cho khung 1 ô và nút xóa từng khung / xóa tất cả.
--}}
@use('App\Services\DatSan\LuoiGioService')
@php
    $mauO = [
        LuoiGioService::DA_DAT => 'bg-rose-100 text-rose-400',
        LuoiGioService::DANG_GIU => 'bg-amber-100 text-amber-500',
        LuoiGioService::KHOA => 'bg-gray-300 text-gray-500',
        LuoiGioService::DA_QUA => 'bg-gray-100 text-gray-300',
    ];
    $cacO = $luoi['cacO'];
    $phutCuoi = ! empty($cacO) ? (end($cacO)['phut'] + LuoiGioService::BUOC_PHUT) : null;
    $cacMocBatDau = array_map(fn ($o) => ['phut' => $o['phut'], 'nhan' => $o['nhan']], $cacO);
    $cacMocKetThuc = array_map(fn ($o) => [
        'phut' => $o['phut'] + LuoiGioService::BUOC_PHUT,
        'nhan' => sprintf('%02d:%02d', intdiv($o['phut'] + LuoiGioService::BUOC_PHUT, 60), ($o['phut'] + LuoiGioService::BUOC_PHUT) % 60),
    ], $cacO);
    $dsSanJs = [];
    foreach ($luoi['sans'] as $dong) {
        $dsSanJs[(string) $dong['san']->ma_san] = $dong['san']->ten_san;
    }
@endphp

@if (! empty($luoi['sans']) && ! empty($cacO))
    {{-- Thanh chọn nhanh khung giờ liên tục (hỗ trợ thêm nhiều khung giờ trong 1 ngày) --}}
    <div id="thanh-chon-nhanh-gio" class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-3.5 mb-3">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex items-center gap-2 text-xs font-semibold text-emerald-900">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Chọn nhanh theo khung giờ (Giờ bắt đầu – Giờ kết thúc)</span>
            </div>
            <span class="text-[11px] text-emerald-700">Có thể thêm nhiều khung giờ khác nhau trong cùng 1 ngày hoặc kéo chuột trực tiếp trên bảng</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 items-end">
            <div>
                <label for="chon_nhanh_san" class="block text-[11px] font-semibold text-gray-600 mb-1">Chọn sân</label>
                <select id="chon_nhanh_san" class="w-full px-3 py-2 border border-emerald-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach ($luoi['sans'] as $dong)
                        <option value="{{ $dong['san']->ma_san }}">{{ $dong['san']->ten_san }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="chon_nhanh_tu" class="block text-[11px] font-semibold text-gray-600 mb-1">Từ giờ</label>
                <select id="chon_nhanh_tu" class="w-full px-3 py-2 border border-emerald-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach ($cacMocBatDau as $moc)
                        <option value="{{ $moc['phut'] }}">{{ $moc['nhan'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="chon_nhanh_den" class="block text-[11px] font-semibold text-gray-600 mb-1">Đến giờ</label>
                <select id="chon_nhanh_den" class="w-full px-3 py-2 border border-emerald-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach ($cacMocKetThuc as $moc)
                        <option value="{{ $moc['phut'] }}">{{ $moc['nhan'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="button" id="btn-them-khung-gio" class="w-full px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    + Thêm khung giờ
                </button>
            </div>
        </div>
    </div>
@endif

{{-- Lưới giờ: hàng = sân, cột = ô 30 phút --}}
<div id="luoi-gio-wrapper" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto select-none">
    <table class="border-collapse text-xs">
        <thead>
            <tr>
                <th class="sticky left-0 z-10 bg-gray-50 px-3 py-2 text-left font-semibold text-gray-600 border-b border-gray-200 min-w-[6.5rem]">Sân</th>
                @foreach ($cacO as $o)
                    @php
                        $ketThucO = sprintf('%02d:%02d', intdiv($o['phut'] + LuoiGioService::BUOC_PHUT, 60), ($o['phut'] + LuoiGioService::BUOC_PHUT) % 60);
                    @endphp
                    <th class="px-0.5 py-2 font-medium text-gray-500 border-b border-gray-200 whitespace-nowrap" title="Ô 30 phút: {{ $o['nhan'] }} – {{ $ketThucO }}">{{ $o['nhan'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($luoi['sans'] as $dong)
                <tr data-san-row="{{ $dong['san']->ma_san }}">
                    <th class="sticky left-0 z-10 bg-white px-3 py-1.5 text-left font-semibold text-gray-800 border-b border-gray-100 whitespace-nowrap">{{ $dong['san']->ten_san }}</th>
                    @foreach ($cacO as $idx => $o)
                        @php
                            $trangThai = $dong['trangThai'][$o['phut']];
                            $giaTri = $dong['san']->ma_san.'|'.$o['nhan'];
                            $ketThucO = sprintf('%02d:%02d', intdiv($o['phut'] + LuoiGioService::BUOC_PHUT, 60), ($o['phut'] + LuoiGioService::BUOC_PHUT) % 60);
                            $nhanKhoang = $o['nhan'].' – '.$ketThucO;
                        @endphp
                        <td class="p-0.5 border-b border-gray-100" data-san="{{ $dong['san']->ma_san }}" data-idx="{{ $idx }}" data-phut="{{ $o['phut'] }}" data-trang-thai="{{ $trangThai }}">
                            @if ($trangThai === LuoiGioService::TRONG)
                                <label class="block cursor-pointer o-gio-label" title="{{ $dong['san']->ten_san }}: {{ $nhanKhoang }} (30 phút)">
                                    <input
                                        type="checkbox"
                                        name="o[]"
                                        value="{{ $giaTri }}"
                                        data-san="{{ $dong['san']->ma_san }}"
                                        data-ten-san="{{ $dong['san']->ten_san }}"
                                        data-idx="{{ $idx }}"
                                        data-phut="{{ $o['phut'] }}"
                                        data-nhan="{{ $o['nhan'] }}"
                                        class="peer sr-only o-gio"
                                        @checked($daChon->contains($giaTri))
                                    >
                                    <span class="block w-9 h-8 rounded border border-emerald-300 bg-white hover:bg-emerald-50 peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400 transition-colors"></span>
                                </label>
                            @else
                                <span class="block w-9 h-8 rounded {{ $mauO[$trangThai] }}" title="{{ $dong['san']->ten_san }}: {{ $nhanKhoang }} (Không trống)"></span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td class="px-4 py-6 text-gray-500" colspan="{{ count($cacO) + 1 }}">Cơ sở chưa có sân đang hoạt động.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Chú thích màu --}}
<div class="flex flex-wrap items-center justify-between gap-3 text-xs text-gray-600 mt-3">
    <div class="flex flex-wrap gap-4">
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded border border-emerald-300 bg-white"></span>Trống (mỗi ô = 30 phút)</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-emerald-600"></span>Đang chọn</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-rose-100"></span>Đã có người đặt</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-amber-100"></span>Đang được giữ chỗ</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-300"></span>Bảo trì</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-100"></span>Đã qua giờ</span>
    </div>
    <span class="text-[11px] text-gray-500">Mẹo: Giữ chuột &amp; kéo ngang trên 1 hàng sân để chọn nhanh khoảng liên tục</span>
</div>

{{-- Danh sách tóm tắt các khung giờ đã chọn theo [Bắt đầu – Kết thúc] --}}
<div id="tom-tat-khung-gio" class="hidden mt-3 bg-white border border-emerald-200 rounded-xl p-3.5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
        <span class="text-xs font-semibold text-gray-700">Các khung giờ bạn đang chọn:</span>
        <button type="button" id="btn-xoa-tat-ca-gio" class="text-xs font-medium text-rose-600 hover:text-rose-800 hover:underline cursor-pointer">Xóa tất cả</button>
    </div>
    <div id="danh-sach-chip-gio" class="flex flex-wrap gap-2"></div>
</div>

<script>
    (function () {
        const BUOC_PHUT = {{ LuoiGioService::BUOC_PHUT }};
        const dsSan = @json($dsSanJs, JSON_UNESCAPED_UNICODE);
        const cacMocBatDau = @json($cacMocBatDau);
        const cacMocKetThuc = @json($cacMocKetThuc);

        const wrapper = document.getElementById('luoi-gio-wrapper');
        const cacO = Array.from(document.querySelectorAll('.o-gio'));
        const hopTomTat = document.getElementById('tom-tat-khung-gio');
        const dsChip = document.getElementById('danh-sach-chip-gio');
        const btnXoaTatCa = document.getElementById('btn-xoa-tat-ca-gio');

        const selSan = document.getElementById('chon_nhanh_san');
        const selTu = document.getElementById('chon_nhanh_tu');
        const selDen = document.getElementById('chon_nhanh_den');
        const btnThem = document.getElementById('btn-them-khung-gio');

        const phutSangGio = (phut) => {
            const h = Math.floor(phut / 60).toString().padStart(2, '0');
            const m = (phut % 60).toString().padStart(2, '0');
            return `${h}:${m}`;
        };

        const dinhDangGio = (soO) => {
            const gio = soO / 2;
            return Number.isInteger(gio) ? `${gio} giờ` : `${gio.toString().replace('.', ',')} giờ`;
        };

        const timCheckbox = (maSan, phut) => {
            return cacO.find((cb) => cb.dataset.san === String(maSan) && Number(cb.dataset.phut) === Number(phut)) || null;
        };

        const baoLoi = (noiDung, tieuDe = 'Không thể chọn khung giờ') => {
            if (typeof window.hienThongBao === 'function') {
                window.hienThongBao(noiDung, 'loi', tieuDe);
            }
        };

        // Đồng bộ danh sách "Đến giờ" luôn > "Từ giờ" (mặc định +1 giờ để tránh nhầm 30p)
        const capNhatMocKetThuc = () => {
            if (!selTu || !selDen) return;
            const tuPhut = Number(selTu.value);
            const hienTai = Number(selDen.value);
            const hopLe = cacMocKetThuc.filter((m) => m.phut > tuPhut);

            selDen.innerHTML = '';
            hopLe.forEach((m) => {
                const opt = document.createElement('option');
                opt.value = String(m.phut);
                const soO = (m.phut - tuPhut) / BUOC_PHUT;
                opt.textContent = `${m.nhan} (${soO === 1 ? '30 phút' : dinhDangGio(soO)})`;
                selDen.appendChild(opt);
            });

            const macDinh = hopLe.find((m) => m.phut === tuPhut + 60) || hopLe[0];
            if (hopLe.some((m) => m.phut === hienTai)) {
                selDen.value = String(hienTai);
            } else if (macDinh) {
                selDen.value = String(macDinh.phut);
            }
        };

        // Tự động đặt "Từ giờ" mặc định tới ô trống đầu tiên của sân đang chọn
        const chonGioTrongDauTien = () => {
            if (!selSan || !selTu) return;
            const maSan = selSan.value;
            const oTrongDau = cacO.find((cb) => cb.dataset.san === maSan);
            if (oTrongDau) {
                selTu.value = oTrongDau.dataset.phut;
            }
            capNhatMocKetThuc();
        };

        if (selTu) selTu.addEventListener('change', capNhatMocKetThuc);
        if (selSan) selSan.addEventListener('change', chonGioTrongDauTien);
        chonGioTrongDauTien();

        // Nút "+ Thêm khung giờ" (chọn chính xác [tuPhut, denPhut), giữ nguyên các khung giờ đã chọn trước đó)
        if (btnThem && selSan && selTu && selDen) {
            btnThem.addEventListener('click', () => {
                const maSan = selSan.value;
                const tenSan = dsSan[maSan] || `Sân #${maSan}`;
                const tuPhut = Number(selTu.value);
                const denPhut = Number(selDen.value);

                if (!tuPhut || !denPhut || denPhut <= tuPhut) {
                    baoLoi('Giờ kết thúc phải lớn hơn giờ bắt đầu.');
                    return;
                }

                const danhSachCanChon = [];
                const oBiBan = [];
                for (let p = tuPhut; p < denPhut; p += BUOC_PHUT) {
                    const cb = timCheckbox(maSan, p);
                    if (!cb) {
                        oBiBan.push(`${phutSangGio(p)}–${phutSangGio(p + BUOC_PHUT)}`);
                    } else {
                        danhSachCanChon.push(cb);
                    }
                }

                if (oBiBan.length > 0) {
                    baoLoi(`${tenSan} có khung giờ không trống: ${oBiBan.slice(0, 3).join(', ')}${oBiBan.length > 3 ? '...' : ''}. Vui lòng chọn khoảng giờ hoặc sân khác.`);
                    return;
                }

                danhSachCanChon.forEach((cb) => { cb.checked = true; });
                capNhat();

                if (typeof window.hienThongBao === 'function') {
                    window.hienThongBao(
                        `Đã thêm ${tenSan}: ${phutSangGio(tuPhut)} – ${phutSangGio(denPhut)} (${danhSachCanChon.length} ô · ${dinhDangGio(danhSachCanChon.length)}).`,
                        'thanh_cong',
                        'Đã thêm khung giờ',
                        3500
                    );
                }
            });
        }

        // Gom các ô liên tục theo từng sân thành khối [batDau, ketThuc]
        const gomCacKhoiDaChon = () => {
            const theoSan = new Map();
            cacO.filter((cb) => cb.checked).forEach((cb) => {
                const maSan = cb.dataset.san;
                if (!theoSan.has(maSan)) theoSan.set(maSan, []);
                theoSan.get(maSan).push(cb);
            });

            const cacKhoi = [];
            theoSan.forEach((danhSach, maSan) => {
                danhSach.sort((a, b) => Number(a.dataset.phut) - Number(b.dataset.phut));
                let khoi = null;
                danhSach.forEach((cb) => {
                    const p = Number(cb.dataset.phut);
                    if (!khoi || p !== khoi.ketThuc) {
                        khoi = {
                            maSan,
                            tenSan: cb.dataset.tenSan || dsSan[maSan] || `Sân #${maSan}`,
                            batDau: p,
                            ketThuc: p + BUOC_PHUT,
                            cbs: [cb],
                        };
                        cacKhoi.push(khoi);
                    } else {
                        khoi.ketThuc = p + BUOC_PHUT;
                        khoi.cbs.push(cb);
                    }
                });
            });
            return cacKhoi;
        };

        const capNhat = () => {
            const soO = cacO.filter((o) => o.checked).length;
            document.querySelectorAll('[data-so-o]').forEach((el) => { el.textContent = soO; });
            document.querySelectorAll('[data-so-gio]').forEach((el) => { el.textContent = (soO / 2).toString().replace('.', ','); });

            if (!hopTomTat || !dsChip) return;
            const cacKhoi = gomCacKhoiDaChon();
            if (cacKhoi.length === 0) {
                hopTomTat.classList.add('hidden');
                dsChip.innerHTML = '';
                return;
            }

            hopTomTat.classList.remove('hidden');
            dsChip.innerHTML = '';

            cacKhoi.forEach((khoi) => {
                const soOKhoi = khoi.cbs.length;
                const chip = document.createElement('div');
                chip.className = 'inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs text-emerald-900';

                const text = document.createElement('span');
                text.innerHTML = `<strong>${khoi.tenSan}</strong>: ${phutSangGio(khoi.batDau)} – ${phutSangGio(khoi.ketThuc)} <span class="text-emerald-700">(${soOKhoi} ô · ${soOKhoi === 1 ? '30 phút' : dinhDangGio(soOKhoi)})</span>`;
                chip.appendChild(text);

                // Nếu mới chọn 1 ô (30 phút), gợi ý nút +30p để mở rộng đủ 1 giờ ngay
                if (soOKhoi === 1) {
                    const oTiepTheo = timCheckbox(khoi.maSan, khoi.ketThuc);
                    if (oTiepTheo && !oTiepTheo.checked) {
                        const btnThem30 = document.createElement('button');
                        btnThem30.type = 'button';
                        btnThem30.className = 'ml-1 px-1.5 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-800 font-semibold text-[11px] cursor-pointer';
                        btnThem30.title = `Mở rộng thành ${phutSangGio(khoi.batDau)} – ${phutSangGio(khoi.ketThuc + BUOC_PHUT)} (1 giờ)`;
                        btnThem30.textContent = '+30p';
                        btnThem30.addEventListener('click', () => {
                            oTiepTheo.checked = true;
                            capNhat();
                        });
                        chip.appendChild(btnThem30);
                    }
                }

                const btnXoa = document.createElement('button');
                btnXoa.type = 'button';
                btnXoa.className = 'ml-0.5 text-emerald-600 hover:text-rose-600 font-bold px-1 rounded cursor-pointer';
                btnXoa.title = 'Bỏ khung giờ này';
                btnXoa.setAttribute('aria-label', 'Bỏ khung giờ này');
                btnXoa.textContent = '×';
                btnXoa.addEventListener('click', () => {
                    khoi.cbs.forEach((cb) => { cb.checked = false; });
                    capNhat();
                });
                chip.appendChild(btnXoa);

                dsChip.appendChild(chip);
            });
        };

        if (btnXoaTatCa) {
            btnXoaTatCa.addEventListener('click', () => {
                cacO.forEach((cb) => { cb.checked = false; });
                capNhat();
            });
        }

        // Hỗ trợ kéo chuột (Click & Drag) để chọn/bỏ chọn khoảng liên tục trên cùng 1 hàng sân
        let dangKeo = false;
        let keoSan = null;
        let keoBatDauIdx = null;
        let keoTrangThaiDich = true;
        let trangThaiTruocKhiKeo = new Map();
        let daCanhBaoKeo = false;

        const apDungKeoDen = (idxHienTai) => {
            // Khôi phục hàng sân về trạng thái trước khi kéo rồi áp dụng đoạn [min, max]
            trangThaiTruocKhiKeo.forEach((checked, cb) => {
                cb.checked = checked;
            });

            const tu = Math.min(keoBatDauIdx, idxHienTai);
            const den = Math.max(keoBatDauIdx, idxHienTai);
            const row = wrapper ? wrapper.querySelector(`tr[data-san-row="${keoSan}"]`) : null;
            if (!row) return;

            const buoc = idxHienTai >= keoBatDauIdx ? 1 : -1;
            for (let i = keoBatDauIdx; buoc > 0 ? i <= idxHienTai : i >= idxHienTai; i += buoc) {
                const td = row.querySelector(`td[data-idx="${i}"]`);
                const cb = td ? td.querySelector('.o-gio') : null;
                if (!cb) {
                    if (!daCanhBaoKeo) {
                        daCanhBaoKeo = true;
                        baoLoi('Khoảng kéo bị gián đoạn bởi ô đã đặt/bảo trì. Chỉ chọn được các ô trống liên tục.', 'Khoảng giờ bị chắn');
                    }
                    break;
                }
                cb.checked = keoTrangThaiDich;
            }
            capNhat();
        };

        if (wrapper) {
            wrapper.addEventListener('mousedown', (e) => {
                if (e.button !== 0) return;
                const label = e.target.closest('.o-gio-label');
                if (!label) return;
                const cb = label.querySelector('.o-gio');
                if (!cb) return;

                e.preventDefault();
                dangKeo = true;
                keoSan = cb.dataset.san;
                keoBatDauIdx = Number(cb.dataset.idx);
                keoTrangThaiDich = !cb.checked;
                daCanhBaoKeo = false;

                trangThaiTruocKhiKeo = new Map();
                cacO.filter((o) => o.dataset.san === keoSan).forEach((o) => {
                    trangThaiTruocKhiKeo.set(o, o.checked);
                });

                cb.checked = keoTrangThaiDich;
                capNhat();
            });

            wrapper.addEventListener('mouseover', (e) => {
                if (!dangKeo) return;
                const td = e.target.closest('td[data-san][data-idx]');
                if (!td || td.dataset.san !== keoSan) return;
                apDungKeoDen(Number(td.dataset.idx));
            });

            // Chặn click mặc định trên label (vì mousedown đã xử lý toggle cho chuột)
            wrapper.addEventListener('click', (e) => {
                const label = e.target.closest('.o-gio-label');
                if (label && e.detail > 0) {
                    e.preventDefault();
                }
            });
        }

        window.addEventListener('mouseup', () => {
            dangKeo = false;
            keoSan = null;
            keoBatDauIdx = null;
            trangThaiTruocKhiKeo.clear();
        });

        cacO.forEach((o) => o.addEventListener('change', capNhat));

        // Chặn submit khi chưa chọn ô nào -> báo lỗi nổi (Toast)
        const formChuaLuoi = wrapper ? wrapper.closest('form') : null;
        if (formChuaLuoi) {
            formChuaLuoi.addEventListener('submit', (e) => {
                const soO = cacO.filter((o) => o.checked).length;
                if (soO === 0) {
                    e.preventDefault();
                    baoLoi('Vui lòng chọn ít nhất 1 khung giờ chơi trên lịch trước khi giữ chỗ.', 'Chưa chọn khung giờ');
                    if (wrapper) {
                        wrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });
        }

        capNhat();
    })();
</script>
