@extends('layouts.khach')

@section('tieu-de', 'Đơn '.$don->ma_don_code)

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $coTheHuy = in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true) && ! $don->daQuaHanGiuCho();
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('don-cua-toi.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Đơn của tôi</a>
            <h1 class="text-2xl font-bold text-gray-800 mt-1 flex items-center gap-3">
                <span class="font-mono">{{ $don->ma_don_code }}</span>
                @include('partials.trang-thai-don', ['don' => $don])
            </h1>
        </div>
        <a href="{{ route('don-cua-toi.hoa-don-pdf', $don) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
            Tải hóa đơn PDF
        </a>
    </div>

    @if ($tomTatCd = $don->tomTatLichCoDinh())
        @php
            $pctGiamDon = (float) $don->tien_san > 0 && (float) $don->tien_giam > 0
                ? rtrim(rtrim(number_format(((float) $don->tien_giam / (float) $don->tien_san) * 100, 1, '.', ''), '0'), '.')
                : null;
        @endphp
        <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-900">
            <strong>Lịch cố định:</strong> {{ $tomTatCd['ten_san'] }}, khung giờ <strong class="font-mono">{{ $tomTatCd['gio_bat_dau'] }}–{{ $tomTatCd['gio_ket_thuc'] }}</strong>, từ <strong>{{ $tomTatCd['tu_ngay']->format('d/m/Y') }}</strong> đến <strong>{{ $tomTatCd['den_ngay']->format('d/m/Y') }}</strong> ({{ $tomTatCd['so_buoi'] }} buổi — đồng giá ngày thường cả dịp lễ{{ $pctGiamDon ? ', giảm '.$pctGiamDon.'%' : '' }}).
        </div>
    @endif

    @include('partials.thong-bao')

    {{-- Trạng thái đơn hàng --}}
    @if ($don->trang_thai === 'GIU_CHO' && ! $don->daQuaHanGiuCho())
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-sm text-emerald-900">
                <div class="font-semibold">Đang giữ chỗ — Vui lòng thanh toán hoặc đặt cọc</div>
                <p class="text-xs text-emerald-800 mt-0.5">
                    Giữ đến <strong>{{ $don->thoi_gian_het_han_giu_cho->format('H:i d/m/Y') }}</strong>
                    (<span id="dem-nguoc-giu-cho" class="font-mono font-bold"></span>). Quá hạn sân sẽ tự động trả lại.
                </p>
            </div>
            @if ($coTheThanhToan)
                <a href="#khung-thanh-toan" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">
                    Thanh toán &darr;
                </a>
            @endif
        </div>
        <script>
            (function () {
                const el = document.getElementById('dem-nguoc-giu-cho');
                if (!el) return;
                const hetHanMs = {{ $don->thoi_gian_het_han_giu_cho->getTimestampMs() }};
                const capNhat = () => {
                    const conGiay = Math.max(0, Math.floor((hetHanMs - Date.now()) / 1000));
                    if (conGiay <= 0) {
                        el.textContent = 'đã hết hạn';
                        return;
                    }
                    const phut = Math.floor(conGiay / 60);
                    const giay = conGiay % 60;
                    el.textContent = `còn ${String(phut).padStart(2, '0')}:${String(giay).padStart(2, '0')}`;
                };
                capNhat();
                setInterval(capNhat, 1000);
            })();
        </script>
    @elseif ($don->trang_thai === 'DA_XAC_NHAN')
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-emerald-900">
            <div>
                <div class="font-semibold">Đơn đã được xác nhận</div>
                <p class="text-xs text-emerald-700 mt-0.5">Tới sân đúng giờ và đưa Mã QR Check-in cho nhân viên để nhận sân.</p>
            </div>
            @if ($qrCheckIn)
                <a href="#khung-qr-checkin" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">
                    Mở mã QR &darr;
                </a>
            @endif
        </div>
    @elseif ($don->trang_thai === 'DA_NHAN_SAN')
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-5 py-3.5 text-sm text-emerald-900">
            <div class="font-semibold">Đang trong buổi chơi</div>
            <p class="text-xs text-emerald-700 mt-0.5">Nhân viên sẽ chốt hóa đơn và hoàn thành đơn khi bạn kết thúc.</p>
        </div>
    @elseif ($don->trang_thai === 'HOAN_THANH' && ! $don->danhGia)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm text-emerald-900">
            <div class="font-semibold">Buổi chơi đã hoàn thành</div>
            <p class="text-xs text-emerald-700 mt-0.5">Bạn có thể gửi đánh giá chất lượng sân ở khung bên phải.</p>
        </div>
    @elseif ($don->daQuaHanGiuCho() || $don->trang_thai === 'HET_HAN')
        <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
            Đơn đã hết thời gian giữ chỗ và không được tính tiền. Bạn có thể <a class="text-emerald-700 font-semibold underline" href="{{ route('dat-san.index') }}">đặt lại</a>.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- Các khung giờ --}}
            @php
                $dsChiTietKhach = $don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']]);
            @endphp
            @if ($tomTatCd && $dsChiTietKhach->count() > 1)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-semibold text-xs">Lịch cố định</span>
                                <span class="font-semibold text-gray-900">{{ $tomTatCd['ten_san'] }}</span>
                                @if ($tomTatCd['ten_co_so'])
                                    <span class="text-gray-400">({{ $tomTatCd['ten_co_so'] }})</span>
                                @endif
                                <span class="font-mono text-gray-700">{{ $tomTatCd['gio_bat_dau'] }}–{{ $tomTatCd['gio_ket_thuc'] }}</span>
                            </div>
                            <div class="text-xs text-gray-600">
                                Ngày bắt đầu: <strong>{{ $tomTatCd['tu_ngay']->format('d/m/Y') }}</strong>, ngày kết thúc: <strong>{{ $tomTatCd['den_ngay']->format('d/m/Y') }}</strong> ({{ $tomTatCd['so_buoi'] }} buổi)
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-gray-500">Tổng tiền sân gốc</div>
                            <div class="font-bold text-gray-900">{{ $tien($don->tien_san) }}</div>
                        </div>
                    </div>
                    <details class="border-t border-gray-100">
                        <summary class="px-4 py-2.5 bg-gray-50 text-xs font-medium text-gray-600 cursor-pointer hover:bg-gray-100">
                            Xem chi tiết {{ $tomTatCd['so_buoi'] }} buổi
                        </summary>
                        <div class="overflow-x-auto max-h-72 overflow-y-auto">
                            <table class="w-full text-xs">
                                <thead class="bg-gray-50 text-gray-600 uppercase sticky top-0">
                                    <tr>
                                        <th class="px-4 py-2 text-left">Sân</th>
                                        <th class="px-4 py-2 text-left">Ngày</th>
                                        <th class="px-4 py-2 text-left">Giờ</th>
                                        <th class="px-4 py-2 text-right">Tiền sân</th>
                                        <th class="px-4 py-2 text-right">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($dsChiTietKhach as $ct)
                                        <tr>
                                            <td class="px-4 py-2">{{ $ct->san->ten_san }}</td>
                                            <td class="px-4 py-2">{{ $ct->ngay_choi->format('d/m/Y') }}</td>
                                            <td class="px-4 py-2 font-mono">{{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</td>
                                            <td class="px-4 py-2 text-right">{{ $tien($ct->tien_san) }}</td>
                                            <td class="px-4 py-2 text-right">
                                                @if ($doiLichService->coTheDoi($don, $ct, Auth::user()))
                                                    <a href="{{ route('don-cua-toi.doi-lich.form', [$don, $ct]) }}" class="font-semibold text-emerald-700 hover:underline">Đổi lịch</a>
                                                @else
                                                    <span class="text-gray-400">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            @else
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Sân</th>
                                <th class="px-4 py-2.5 text-left">Ngày</th>
                                <th class="px-4 py-2.5 text-left">Giờ</th>
                                <th class="px-4 py-2.5 text-right">Tiền sân</th>
                                <th class="px-4 py-2.5 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($dsChiTietKhach as $ct)
                                <tr>
                                    <td class="px-4 py-2.5">{{ $ct->san->ten_san }} <span class="text-gray-400">({{ $ct->san->coSo->ten_co_so }})</span></td>
                                    <td class="px-4 py-2.5">{{ $ct->ngay_choi->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2.5 font-mono">{{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</td>
                                    <td class="px-4 py-2.5 text-right">{{ $tien($ct->tien_san) }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        @if ($doiLichService->coTheDoi($don, $ct, Auth::user()))
                                            <a href="{{ route('don-cua-toi.doi-lich.form', [$don, $ct]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Đổi lịch</a>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Dịch vụ đi kèm --}}
            @if ($don->donDichVus->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-gray-100 flex items-center justify-between">
                        <span class="font-semibold text-sm text-gray-800">Dịch vụ đi kèm</span>
                        <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $laChiTraSanTruoc ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800' }}">
                            {{ $laChiTraSanTruoc ? 'Option 2: Trả khi tới sân' : 'Option 1: Thanh toán cùng tiền sân' }}
                        </span>
                    </div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($don->donDichVus as $dv)
                                <tr>
                                    <td class="px-4 py-2">{{ $dv->ten_dich_vu }} <span class="text-xs text-gray-400">({{ $dv->thoi_diem_them === 'PHAT_SINH' ? 'Phát sinh' : 'Lúc đặt' }})</span></td>
                                    <td class="px-4 py-2 text-right text-gray-600">{{ rtrim(rtrim(number_format((float) $dv->so_luong, 2, '.', ''), '0'), '.') }} {{ $dv->don_vi }} × {{ $tien($dv->don_gia) }}</td>
                                    <td class="px-4 py-2 text-right font-medium">{{ $tien($dv->thanh_tien) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Hàng POS đã gộp vào đơn --}}
            @php
                $chiTietPosHieuLuc = $don->donBanHangs->flatMap->chiTiets->where('da_go', false);
            @endphp
            @if ($chiTietPosHieuLuc->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-gray-100 font-semibold text-sm text-gray-800">Hàng POS mua tại sân</div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($chiTietPosHieuLuc as $ctPos)
                                <tr>
                                    <td class="px-4 py-2">{{ $ctPos->ten_san_pham }}</td>
                                    <td class="px-4 py-2 text-right text-gray-600">{{ $ctPos->so_luong }} {{ $ctPos->don_vi }} × {{ $tien($ctPos->don_gia_ban) }}</td>
                                    <td class="px-4 py-2 text-right font-medium">{{ $tien($ctPos->thanh_tien) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Lịch sử đổi lịch --}}
            @if ($don->lichSuDoiLichs->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-gray-100 font-semibold text-sm text-gray-800">Lịch sử đổi lịch</div>
                    <div class="divide-y divide-gray-100 text-xs">
                        @foreach ($don->lichSuDoiLichs->sortByDesc('ma_lich_su') as $ls)
                            <div class="px-4 py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                                <div>
                                    <span class="text-gray-500">{{ $ls->ngay_tao?->format('H:i d/m/Y') }}:</span>
                                    {{ $ls->sanCu?->ten_san }} ({{ $ls->ngay_cu?->format('d/m/Y') }} {{ substr($ls->gio_bat_dau_cu, 0, 5) }}–{{ substr($ls->gio_ket_thuc_cu, 0, 5) }})
                                    &rarr;
                                    <strong>{{ $ls->sanMoi?->ten_san }} ({{ $ls->ngay_moi?->format('d/m/Y') }} {{ substr($ls->gio_bat_dau_moi, 0, 5) }}–{{ substr($ls->gio_ket_thuc_moi, 0, 5) }})</strong>
                                </div>
                                <span class="font-semibold {{ (float) $ls->chenh_lech > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    {{ (float) $ls->chenh_lech > 0 ? '+' : '' }}{{ $tien($ls->chenh_lech) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Tiền --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-600">Tiền sân</span><span>{{ $tien($don->tien_san) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-600">Giảm giá {{ $don->khuyenMai ? '('.$don->khuyenMai->ma_code.')' : '' }}</span><span>-{{ $tien($don->tien_giam) }}</span></div>
                @if ((float) $don->tien_dich_vu > 0)
                    <div class="flex justify-between"><span class="text-gray-600">Tiền dịch vụ</span><span>{{ $tien($don->tien_dich_vu) }}</span></div>
                @endif
                @if ((float) $don->tien_hang > 0)
                    <div class="flex justify-between"><span class="text-gray-600">Tiền hàng POS</span><span>{{ $tien($don->tien_hang) }}</span></div>
                @endif
                <div class="flex justify-between font-bold text-base border-t border-gray-100 pt-2"><span>Tổng cần thanh toán</span><span>{{ $tien($don->tong_thanh_toan) }}</span></div>
                <div class="flex justify-between text-emerald-700"><span>Đã thanh toán</span><span>{{ $tien($daTra) }}</span></div>
                @if ($don->laDonPhaiHoanTien())
                    @if ($daTra > 0)
                        @if ((float) $don->tien_giu_lai > 0)
                            <div class="flex justify-between text-amber-700"><span>Tiền cọc không hoàn (hủy sau khi cọc / không đến)</span><span>{{ $tien($don->tien_giu_lai) }}</span></div>
                        @endif
                        <div class="flex justify-between"><span class="text-gray-600">Sân đã hoàn lại</span><span>{{ $tien($don->soTienDaHoan()) }}</span></div>
                        <div class="flex justify-between font-semibold"><span>Sân còn phải hoàn cho bạn</span><span>{{ $tien($don->soTienPhaiHoan()) }}</span></div>
                        @if ($don->soTienPhaiHoan() > 0)
                            <p class="text-xs text-gray-500">Sân sẽ chuyển khoản lại số tiền còn phải hoàn. Vui lòng liên hệ sân để cung cấp số tài khoản nhận tiền.</p>
                        @endif
                    @endif
                @else
                    <div class="flex justify-between font-semibold"><span>Còn lại</span><span>{{ $tien($conLai) }}</span></div>
                    @if ($daTra <= 0 && $conLai > 0)
                        <div class="flex justify-between text-amber-700">
                            <span>{{ $don->kieu_thanh_toan_dich_vu === \App\Models\DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC && (float) $don->tien_dich_vu > 0 ? 'Đặt cọc tối thiểu (50% sân + dịch vụ)' : 'Đặt cọc tối thiểu (50% tiền sân)' }}</span>
                            <span>{{ $tien(\App\Services\DatSan\XacNhanThanhToanService::tienCocToiThieu($don)) }}</span>
                        </div>
                    @endif
                    @if ($don->coTienTraDu())
                        <div class="flex justify-between font-semibold text-emerald-700">
                            <span>Tiền đã trả dư (sân sẽ hoàn lại)</span>
                            <span>{{ $tien($don->soTienPhaiHoan()) }}</span>
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Mã QR Check-in nhận sân (tự hủy khi đã check-in hoặc qua giờ chơi) --}}
            @if ($qrCheckIn)
                <div id="khung-qr-checkin" class="bg-white rounded-xl border border-emerald-200 shadow-sm p-5 text-center space-y-2 scroll-mt-20">
                    <h2 class="font-semibold text-emerald-800 text-sm">Mã QR Check-in nhận sân</h2>
                    <img src="{{ $qrCheckIn }}" alt="QR Check-in đơn {{ $don->ma_don_code }}" class="w-44 h-44 mx-auto rounded-lg border border-gray-100 p-1">
                    <p class="text-xs text-gray-500">Đưa mã này (hoặc đọc mã <strong class="font-mono text-gray-800">{{ $don->ma_don_code }}</strong>) cho nhân viên khi tới sân.</p>
                </div>
            @elseif (($trangThaiQr ?? null) === 'DA_CHECK_IN')
                <div class="bg-gray-50 rounded-xl border border-gray-200 p-4 text-center space-y-1">
                    <div class="text-xs font-semibold text-gray-700">Mã QR Check-in đã được sử dụng</div>
                    <p class="text-xs text-gray-500">Đơn đã được nhân viên duyệt nhận sân nên mã QR Check-in đã được hủy bỏ.</p>
                </div>
            @elseif (($trangThaiQr ?? null) === 'DA_QUA_GIO')
                <div class="bg-gray-50 rounded-xl border border-gray-200 p-4 text-center space-y-1">
                    <div class="text-xs font-semibold text-rose-700">Mã QR Check-in đã hết hiệu lực</div>
                    <p class="text-xs text-gray-500">Khung giờ chơi của đơn đã trôi qua nên mã QR đã được tự động hủy bỏ.</p>
                </div>
            @endif
            {{-- Thanh toán --}}
            @if ($coTheThanhToan)
                <div id="khung-thanh-toan" class="bg-white rounded-xl border-2 {{ $don->trang_thai === 'GIU_CHO' ? 'border-amber-300' : 'border-gray-200' }} shadow-sm p-5 space-y-3 scroll-mt-20">
                    <h2 class="font-semibold text-gray-800">Thanh toán</h2>

                    @if ($coTheChonOptionThanhToan)
                        <div class="space-y-2 pb-3 border-b border-gray-100">
                            <div class="text-xs font-semibold text-gray-600">Chọn phương án thanh toán trước khi cọc / chuyển khoản:</div>
                            <form method="POST" action="{{ route('don-cua-toi.kieu-thanh-toan-dich-vu', $don) }}" class="space-y-2">
                                @csrf
                                <button
                                    type="submit"
                                    name="kieu_thanh_toan_dich_vu"
                                    value="{{ \App\Models\DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC }}"
                                    class="w-full text-left p-3 rounded-lg border text-xs transition cursor-pointer {{ ! $laChiTraSanTruoc ? 'border-emerald-600 bg-emerald-50 ring-1 ring-emerald-500' : 'border-gray-200 hover:border-emerald-400 bg-white' }}"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-gray-900">Option 1: Thanh toán toàn bộ sân + dịch vụ</span>
                                        <span class="font-bold text-emerald-700">{{ $tien($conLai) }}</span>
                                    </div>
                                    <div class="text-gray-500 mt-0.5">Thanh toán cả tiền sân và dịch vụ ngay (hoặc cọc 50% sân + 100% dịch vụ).</div>
                                </button>
                                <button
                                    type="submit"
                                    name="kieu_thanh_toan_dich_vu"
                                    value="{{ \App\Models\DonDatSan::KIEU_TT_DICH_VU_TINH_SAU }}"
                                    class="w-full text-left p-3 rounded-lg border text-xs transition cursor-pointer {{ $laChiTraSanTruoc ? 'border-emerald-600 bg-emerald-50 ring-1 ring-emerald-500' : 'border-gray-200 hover:border-emerald-400 bg-white' }}"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-gray-900">Option 2: Chỉ thanh toán tiền sân, dịch vụ tới nơi trả</span>
                                        <span class="font-bold text-emerald-700">{{ $tien($tienSanSauGiam) }}</span>
                                    </div>
                                    <div class="text-gray-500 mt-0.5">Chỉ thanh toán/cọc tiền sân trước; dịch vụ ({{ $tien($don->tien_dich_vu) }}) trả tại quầy khi tới sân.</div>
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($chuyenKhoan)
                        @if ($coDichVu && $daTra <= 0)
                            <div class="rounded-lg px-3 py-2 text-xs font-medium {{ $laChiTraSanTruoc ? 'bg-gray-50 text-gray-800 border border-gray-200' : 'bg-emerald-50 text-emerald-900 border border-emerald-200' }}">
                                @if ($laChiTraSanTruoc)
                                    Đang chọn <strong>Option 2</strong>: QR dưới đây chỉ thu <strong>tiền sân ({{ $tien($chuyenKhoan['soTien']) }})</strong>. Tiền dịch vụ <strong>{{ $tien($don->tien_dich_vu) }}</strong> thanh toán khi tới sân.
                                @else
                                    Đang chọn <strong>Option 1</strong>: QR dưới đây thu <strong>toàn bộ tiền sân + dịch vụ ({{ $tien($chuyenKhoan['soTien']) }})</strong>.
                                @endif
                            </div>
                        @endif
                        <img src="{{ $chuyenKhoan['url'] }}" alt="Mã VietQR thanh toán đơn {{ $don->ma_don_code }}" class="w-full rounded-lg border border-gray-100" loading="lazy">
                        <dl class="text-sm space-y-1">
                            <div><dt class="inline text-gray-500">Ngân hàng:</dt> <dd class="inline font-medium">{{ $chuyenKhoan['nganHang'] }}</dd></div>
                            <div><dt class="inline text-gray-500">Số tài khoản:</dt> <dd class="inline font-mono font-medium">{{ $chuyenKhoan['soTaiKhoan'] }}</dd></div>
                            <div><dt class="inline text-gray-500">Chủ tài khoản:</dt> <dd class="inline font-medium">{{ $chuyenKhoan['tenTaiKhoan'] }}</dd></div>
                            <div><dt class="inline text-gray-500">Số tiền:</dt> <dd class="inline font-semibold">{{ $tien($chuyenKhoan['soTien']) }}</dd></div>
                            <div><dt class="inline text-gray-500">Nội dung:</dt> <dd class="inline font-mono font-semibold">{{ $chuyenKhoan['noiDung'] }}</dd></div>
                        </dl>
                        @if ($chuyenKhoanCoc)
                            <details class="text-sm">
                                <summary class="cursor-pointer text-emerald-700 font-medium">
                                    {{ (! $laChiTraSanTruoc && $coDichVu) ? 'Hoặc đặt cọc tối thiểu: 50% sân + 100% dịch vụ' : 'Hoặc chỉ đặt cọc 50% tiền sân' }} ({{ $tien($chuyenKhoanCoc['soTien']) }})
                                </summary>
                                <img src="{{ $chuyenKhoanCoc['url'] }}" alt="Mã VietQR đặt cọc đơn {{ $don->ma_don_code }}" class="w-full rounded-lg border border-gray-100 mt-2" loading="lazy">
                            </details>
                        @endif
                        <p class="text-xs text-gray-500">Sau khi chuyển khoản, nhân viên sân sẽ kiểm tra và xác nhận. Bạn cũng có thể trả tiền mặt tại quầy. Nếu đơn bị hủy, sân sẽ hoàn lại toàn bộ tiền bạn đã trả.</p>
                    @else
                        <p class="text-sm text-gray-600">Vui lòng thanh toán (hoặc đặt cọc) tại quầy, đọc mã đơn <strong class="font-mono">{{ $don->ma_don_code }}</strong> cho nhân viên.</p>
                    @endif
                </div>
            @endif

            {{-- Hủy đơn --}}
            @if ($coTheHuy)
                @php
                    $soTienDaTraHuy = (float) $daTra;
                    $tienMatCoc = \App\Services\DatSan\HuyDonService::tienCocSeMat($don);
                    $thongTinHoan = $soTienDaTraHuy <= 0
                        ? 'Đơn chưa phát sinh thanh toán, hủy đơn sẽ giải phóng ngay khung giờ sân.'
                        : 'Đơn đã đặt cọc: nếu hủy, bạn sẽ MẤT tiền cọc '.$tien($tienMatCoc).'.'
                            .($soTienDaTraHuy - $tienMatCoc > 0 ? ' Phần còn lại '.$tien($soTienDaTraHuy - $tienMatCoc).' được sân hoàn lại.' : '');
                @endphp
                <form
                    method="POST"
                    action="{{ route('don-cua-toi.huy', $don) }}"
                    class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3"
                    data-confirm="Bạn chắc chắn muốn hủy đơn {{ $don->ma_don_code }}? Thao tác này không thể hoàn tác."
                    data-confirm-title="Xác nhận hủy đơn đặt sân"
                    data-confirm-btn="Xác nhận hủy đơn"
                    data-confirm-variant="danger"
                    data-confirm-reason-field="ly_do_huy"
                    data-confirm-extra="{{ $thongTinHoan }}"
                >
                    @csrf
                    <h2 class="font-semibold text-gray-800">Hủy đơn</h2>
                    <p class="text-xs text-gray-500">Được tự hủy đến trước giờ chơi {{ \App\Services\DatSan\HuyDonService::SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI }} phút. {{ $thongTinHoan }}</p>
                    <textarea name="ly_do_huy" rows="2" maxlength="1000" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Lý do hủy">{{ old('ly_do_huy') }}</textarea>
                    <button type="submit" class="w-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Hủy đơn</button>
                </form>
            @elseif ($don->trang_thai === 'DA_HUY' && $don->ly_do_huy)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 text-sm text-gray-600">Lý do hủy: {{ $don->ly_do_huy }}</div>
            @endif

            {{-- Đánh giá sau khi hoàn thành --}}
            @if ($don->trang_thai === 'HOAN_THANH')
                @php $danhGia = $don->danhGia; @endphp
                @if ($danhGia)
                    <div class="bg-white rounded-xl border border-emerald-200 shadow-sm p-5 space-y-2 text-sm">
                        <h2 class="font-semibold text-emerald-800">Đánh giá của bạn</h2>
                        <div class="text-amber-500 font-bold">{{ str_repeat('★', $danhGia->so_sao) }}{{ str_repeat('☆', 5 - $danhGia->so_sao) }} ({{ $danhGia->so_sao }}/5)</div>
                        @if ($danhGia->nhan_xet)<p class="text-gray-700">{{ $danhGia->nhan_xet }}</p>@endif
                        @if ($danhGia->phan_hoi)
                            <div class="bg-emerald-50 rounded-lg p-2.5 text-xs text-emerald-900"><strong>Cơ sở phản hồi:</strong> {{ $danhGia->phan_hoi }}</div>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ route('don-cua-toi.danh-gia', $don) }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                        @csrf
                        <h2 class="font-semibold text-gray-800">Đánh giá buổi chơi</h2>
                        <select name="so_sao" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="5">★★★★★ — Rất hài lòng (5 sao)</option>
                            <option value="4">★★★★☆ — Hài lòng (4 sao)</option>
                            <option value="3">★★★☆☆ — Bình thường (3 sao)</option>
                            <option value="2">★★☆☆☆ — Chưa tốt (2 sao)</option>
                            <option value="1">★☆☆☆☆ — Rất tệ (1 sao)</option>
                        </select>
                        <textarea name="nhan_xet" rows="2" maxlength="1000" placeholder="Nhận xét về sân bãi, ánh sáng, phục vụ..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea>
                        <input type="file" name="hinh_anhs[]" multiple accept="image/*" class="block w-full text-xs text-gray-500">
                        <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Gửi đánh giá</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
