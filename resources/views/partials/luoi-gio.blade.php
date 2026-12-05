{{--
    Ma trận lưới giờ DỌC dùng chung (trang khách /dat-san và trang đặt tại quầy).
    Hàng = khung giờ 30 phút dạng "05:00 - 05:30" (đỡ tốn diện tích ngang, không cần thanh cuộn ngang).
    Cột = từng sân đang hoạt động.
    Hỗ trợ: chọn nhiều khung giờ trong ngày, kéo chuột theo chiều dọc trên 1 cột sân, tính giá chính xác từng ô.
--}}
@use('App\Services\DatSan\LuoiGioService')
@php
    $mauO = [
        LuoiGioService::DA_DAT => ['bg-rose-100 text-rose-600 border-rose-200', 'Đã đặt'],
        LuoiGioService::CO_DINH => ['bg-purple-100 text-purple-700 border-purple-200', 'Lịch cố định'],
        LuoiGioService::DANG_GIU => ['bg-amber-100 text-amber-700 border-amber-200', 'Đang giữ'],
        LuoiGioService::KHOA => ['bg-gray-200 text-gray-500 border-gray-300', 'Bảo trì'],
        LuoiGioService::DA_QUA => ['bg-gray-100 text-gray-400 border-gray-200', 'Qua giờ'],
    ];
    $cacO = $luoi['cacO'];
    $dsSan = $luoi['sans'];
    $thongTinNgay = $luoi['thongTinNgay'] ?? ['loai_ngay' => 'NGAY_THUONG', 'nhan' => 'Ngày thường', 'ten_ngay_le' => null, 'he_so' => 1.0];
    $bangGiaHienThi = $luoi['bangGiaHienThi'] ?? [];

    $dsSanJs = [];
    foreach ($dsSan as $dong) {
        $dsSanJs[(string) $dong['san']->ma_san] = $dong['san']->ten_san;
    }

    // Đơn giá chuẩn tham khảo để gắn nhãn giờ thường / giờ cao điểm bên cột thời gian
    $sanDau = $dsSan[0] ?? null;
    $giaGioMin = ($sanDau && ! empty($sanDau['giaGio']))
        ? min(array_filter($sanDau['giaGio'], fn ($v) => $v > 0) ?: [0])
        : 0;
@endphp

{{-- Bảng giá niêm yết cụ thể của đúng ngày đang chọn --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
    <div class="flex flex-wrap items-center gap-2">
        <span class="px-2.5 py-1 rounded-full font-bold {{ $thongTinNgay['loai_ngay'] === 'NGAY_LE' ? 'bg-rose-100 text-rose-800 border border-rose-200' : ($thongTinNgay['loai_ngay'] === 'CUOI_TUAN' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200') }}">
            {{ $thongTinNgay['nhan'] }}@if(!empty($thongTinNgay['ten_ngay_le'])) — {{ $thongTinNgay['ten_ngay_le'] }}@endif
        </span>
        @forelse ($bangGiaHienThi as $muc)
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border {{ $muc['la_cao_diem'] ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-gray-50 border-gray-200 text-gray-700' }}">
                <span class="font-mono font-semibold">{{ $muc['tu'] }}–{{ $muc['den'] }}</span>
                <span>({{ $muc['la_cao_diem'] ? 'Cao điểm' : 'Giờ thường' }}):</span>
                <strong class="text-emerald-700">{{ number_format($muc['gia_gio'], 0, ',', '.') }} đ/giờ</strong>
            </span>
        @empty
            <span class="text-amber-700">Chưa cấu hình bảng giá cho ngày này.</span>
        @endforelse
    </div>
    <span class="text-[11px] text-gray-500">Xuyên giờ thường &amp; cao điểm tự tách đúng giá từng khung · Lễ +20%</span>
</div>

{{-- Ma trận lưới giờ xếp DỌC: Hàng = |05:00 - 05:30|, Cột = từng Sân --}}
<div id="luoi-gio-wrapper" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-auto max-h-[540px] select-none">
    @if (empty($dsSan))
        <div class="px-4 py-8 text-center text-sm text-gray-500">Cơ sở chưa có sân đang hoạt động.</div>
    @else
        <table class="w-full border-collapse text-xs">
            <thead class="sticky top-0 z-20 bg-gray-50 shadow-xs">
                <tr>
                    <th class="sticky left-0 z-30 bg-gray-50 px-3 py-2.5 text-left font-bold text-gray-700 border-b border-r border-gray-200 whitespace-nowrap w-44">
                        Khung giờ &amp; Giá
                    </th>
                    @foreach ($dsSan as $dong)
                        <th class="px-2 py-2.5 text-center font-bold text-gray-800 border-b border-gray-200 whitespace-nowrap min-w-[5.5rem]">
                            <div>{{ $dong['san']->ten_san }}</div>
                            <div class="text-[10px] font-normal text-gray-400">
                                {{ $dong['san']->loai_san === 'TRONG_NHA' ? 'Trong nhà' : 'Ngoài trời' }}
                            </div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($cacO as $idx => $o)
                    @php
                        $giaGioDong = $sanDau ? ($sanDau['giaGio'][$o['phut']] ?? 0) : 0;
                        $laCaoDiemDong = $giaGioMin > 0 && $giaGioDong > $giaGioMin;
                    @endphp
                    <tr class="hover:bg-gray-50/60">
                        <th class="sticky left-0 z-10 {{ $laCaoDiemDong ? 'bg-amber-50/70' : 'bg-white' }} px-3 py-1.5 text-left border-r border-gray-200 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-gray-800">{{ $o['khoang'] }}</span>
                                @if ($giaGioDong > 0)
                                    <span class="text-[11px] font-semibold {{ $laCaoDiemDong ? 'text-amber-700' : 'text-emerald-700' }}">
                                        {{ number_format($giaGioDong / 1000, 0) }}k/g
                                    </span>
                                @endif
                            </div>
                        </th>
                        @foreach ($dsSan as $dong)
                            @php
                                $maSan = $dong['san']->ma_san;
                                $trangThai = $dong['trangThai'][$o['phut']];
                                $giaO = $dong['giaO'][$o['phut']] ?? 0;
                                $giaTri = $maSan.'|'.$o['nhan'];
                            @endphp
                            <td class="p-1 text-center" data-san="{{ $maSan }}" data-idx="{{ $idx }}" data-phut="{{ $o['phut'] }}" data-trang-thai="{{ $trangThai }}">
                                @if ($trangThai === LuoiGioService::TRONG)
                                    <label
                                        class="block cursor-pointer o-gio-label"
                                        title="{{ $dong['san']->ten_san }} · {{ $o['khoang'] }} · {{ number_format($giaO, 0, ',', '.') }} đ"
                                    >
                                        <input
                                            type="checkbox"
                                            name="o[]"
                                            value="{{ $giaTri }}"
                                            data-san="{{ $maSan }}"
                                            data-ten-san="{{ $dong['san']->ten_san }}"
                                            data-idx="{{ $idx }}"
                                            data-phut="{{ $o['phut'] }}"
                                            data-nhan="{{ $o['nhan'] }}"
                                            data-gia-o="{{ $giaO }}"
                                            class="peer sr-only o-gio"
                                            @checked($daChon->contains($giaTri))
                                        >
                                        <span class="flex items-center justify-center h-8 w-full rounded-md border border-emerald-300 bg-white hover:bg-emerald-50 text-[11px] font-medium text-emerald-700 peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400 transition-colors">
                                            <span class="peer-checked:hidden">{{ $giaO > 0 ? number_format($giaO / 1000, 0).'k' : 'Trống' }}</span>
                                        </span>
                                    </label>
                                @else
                                    @php
                                        [$lopMau, $nhanMau] = $mauO[$trangThai] ?? ['bg-gray-100 text-gray-400 border-gray-200', 'Bận'];
                                    @endphp
                                    <span
                                        class="flex items-center justify-center h-8 w-full rounded-md border text-[10px] font-medium {{ $lopMau }}"
                                        title="{{ $dong['san']->ten_san }} · {{ $o['khoang'] }} ({{ $nhanMau }})"
                                    >
                                        {{ $nhanMau }}
                                    </span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- Chú thích trạng thái --}}
<div class="flex flex-wrap items-center justify-between gap-3 text-xs text-gray-600 mt-2">
    <div class="flex flex-wrap gap-3.5">
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded border border-emerald-300 bg-white"></span>Trống (mỗi ô = 30 phút)</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-emerald-600"></span>Đang chọn</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-purple-100 border border-purple-200"></span>Lịch cố định</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-rose-100 border border-rose-200"></span>Đã đặt</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-amber-100 border border-amber-200"></span>Đang giữ chỗ</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-200"></span>Bảo trì</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-100 border border-gray-200"></span>Qua giờ</span>
    </div>
    <span class="text-[11px] text-gray-500">Mẹo: Bấm chọn từng ô hoặc giữ chuột kéo dọc trên 1 cột sân</span>
</div>

{{-- Danh sách tóm tắt các khung giờ đã chọn theo [Bắt đầu – Kết thúc] + giá chính xác --}}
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

        const wrapper = document.getElementById('luoi-gio-wrapper');
        const cacO = Array.from(document.querySelectorAll('.o-gio'));
        const hopTomTat = document.getElementById('tom-tat-khung-gio');
        const dsChip = document.getElementById('danh-sach-chip-gio');
        const btnXoaTatCa = document.getElementById('btn-xoa-tat-ca-gio');

        const phutSangGio = (phut) => {
            const h = Math.floor(phut / 60).toString().padStart(2, '0');
            const m = (phut % 60).toString().padStart(2, '0');
            return `${h}:${m}`;
        };

        const dinhDangGio = (soO) => {
            const gio = soO / 2;
            return Number.isInteger(gio) ? `${gio} giờ` : `${gio.toString().replace('.', ',')} giờ`;
        };

        const dinhDangTien = (n) => Math.round(n).toLocaleString('vi-VN') + ' đ';

        const timCheckbox = (maSan, phut) => {
            return cacO.find((cb) => cb.dataset.san === String(maSan) && Number(cb.dataset.phut) === Number(phut)) || null;
        };

        const baoLoi = (noiDung, tieuDe = 'Không thể chọn khung giờ') => {
            if (typeof window.hienThongBao === 'function') {
                window.hienThongBao(noiDung, 'loi', tieuDe);
            }
        };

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
                    const gia = parseFloat(cb.dataset.giaO) || 0;
                    if (!khoi || p !== khoi.ketThuc) {
                        khoi = {
                            maSan,
                            tenSan: cb.dataset.tenSan || dsSan[maSan] || `Sân #${maSan}`,
                            batDau: p,
                            ketThuc: p + BUOC_PHUT,
                            tongTien: gia,
                            cbs: [cb],
                        };
                        cacKhoi.push(khoi);
                    } else {
                        khoi.ketThuc = p + BUOC_PHUT;
                        khoi.tongTien += gia;
                        khoi.cbs.push(cb);
                    }
                });
            });
            return cacKhoi;
        };

        const capNhat = () => {
            const oDaChon = cacO.filter((o) => o.checked);
            const soO = oDaChon.length;
            const tongTienSan = oDaChon.reduce((sum, o) => sum + (parseFloat(o.dataset.giaO) || 0), 0);

            document.querySelectorAll('[data-so-o]').forEach((el) => { el.textContent = soO; });
            document.querySelectorAll('[data-so-gio]').forEach((el) => { el.textContent = (soO / 2).toString().replace('.', ','); });
            document.querySelectorAll('[data-tong-tien-san]').forEach((el) => { el.textContent = dinhDangTien(tongTienSan); });

            // Cập nhật chữ trên từng ô checkbox (✓ khi đang chọn, giá khi trống)
            cacO.forEach((cb) => {
                const box = cb.nextElementSibling;
                if (!box) return;
                const gia = parseFloat(cb.dataset.giaO) || 0;
                box.textContent = cb.checked ? '✓' : (gia > 0 ? `${Math.round(gia / 1000)}k` : 'Trống');
            });

            if (hopTomTat && dsChip) {
                const cacKhoi = gomCacKhoiDaChon();
                if (cacKhoi.length === 0) {
                    hopTomTat.classList.add('hidden');
                    dsChip.innerHTML = '';
                } else {
                    hopTomTat.classList.remove('hidden');
                    dsChip.innerHTML = '';
                    cacKhoi.forEach((khoi) => {
                        const soOKhoi = khoi.cbs.length;
                        const chip = document.createElement('div');
                        chip.className = 'inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs text-emerald-900';

                        const text = document.createElement('span');
                        const giaStr = khoi.tongTien > 0 ? ` · <strong>${dinhDangTien(khoi.tongTien)}</strong>` : '';
                        text.innerHTML = `<strong>${khoi.tenSan}</strong>: ${phutSangGio(khoi.batDau)} – ${phutSangGio(khoi.ketThuc)} <span class="text-emerald-700">(${soOKhoi === 1 ? '30 phút' : dinhDangGio(soOKhoi)}${giaStr})</span>`;
                        chip.appendChild(text);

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
                        btnXoa.textContent = '×';
                        btnXoa.addEventListener('click', () => {
                            khoi.cbs.forEach((cb) => { cb.checked = false; });
                            capNhat();
                        });
                        chip.appendChild(btnXoa);

                        dsChip.appendChild(chip);
                    });
                }
            }

            window.dispatchEvent(new CustomEvent('luoi-gio:updated', { detail: { soO, tongTienSan } }));
        };

        if (btnXoaTatCa) {
            btnXoaTatCa.addEventListener('click', () => {
                cacO.forEach((cb) => { cb.checked = false; });
                capNhat();
            });
        }

        // Kéo chuột theo chiều DỌC trên cùng 1 cột sân
        let dangKeo = false;
        let keoSan = null;
        let keoBatDauIdx = null;
        let keoTrangThaiDich = true;
        let trangThaiTruocKhiKeo = new Map();
        let daCanhBaoKeo = false;

        const apDungKeoDen = (idxHienTai) => {
            trangThaiTruocKhiKeo.forEach((checked, cb) => { cb.checked = checked; });
            if (!wrapper) return;

            const buoc = idxHienTai >= keoBatDauIdx ? 1 : -1;
            for (let i = keoBatDauIdx; buoc > 0 ? i <= idxHienTai : i >= idxHienTai; i += buoc) {
                const td = wrapper.querySelector(`td[data-san="${keoSan}"][data-idx="${i}"]`);
                const cb = td ? td.querySelector('.o-gio') : null;
                if (!cb) {
                    if (!daCanhBaoKeo) {
                        daCanhBaoKeo = true;
                        baoLoi('Khoảng kéo bị gián đoạn bởi ô đã đặt/lịch cố định/bảo trì. Chỉ chọn được các ô trống liên tục.', 'Khoảng giờ bị chắn');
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

            wrapper.addEventListener('click', (e) => {
                const label = e.target.closest('.o-gio-label');
                if (label && e.detail > 0) e.preventDefault();
            });
        }

        window.addEventListener('mouseup', () => {
            dangKeo = false;
            keoSan = null;
            keoBatDauIdx = null;
            trangThaiTruocKhiKeo.clear();
        });

        cacO.forEach((o) => o.addEventListener('change', capNhat));

        const formChuaLuoi = wrapper ? wrapper.closest('form') : null;
        if (formChuaLuoi) {
            formChuaLuoi.addEventListener('submit', (e) => {
                const soO = cacO.filter((o) => o.checked).length;
                if (soO === 0) {
                    e.preventDefault();
                    baoLoi('Vui lòng chọn ít nhất 1 khung giờ chơi trên lịch trước khi giữ chỗ.', 'Chưa chọn khung giờ');
                    if (wrapper) wrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }

        capNhat();
    })();
</script>
