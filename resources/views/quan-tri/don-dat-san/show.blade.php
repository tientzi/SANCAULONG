@extends('layouts.quan-tri')

@section('tieu-de', 'Đơn '.$don->ma_don_code.' - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $coTheThu = $conLai > 0 && in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN', 'HOAN_THANH'], true) && ! $quaHan;
    $coTheXacNhan0d = $conLai <= 0 && $don->trang_thai === 'GIU_CHO' && ! $quaHan;
    $coTheHuy = in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true) && ! $quaHan;
    $buoiChoNhan = $don->chiTietDatSans->where('trang_thai', 'DA_DAT');
    $coTheKhongDen = $don->trang_thai === 'DA_XAC_NHAN' && $buoiChoNhan->isNotEmpty()
        && ! $buoiChoNhan->contains(fn ($ct) => \Carbon\Carbon::parse($ct->ngay_choi->toDateString().' '.$ct->gio_bat_dau)->gt(now()));
    $tienCocSeMat = $coTheHuy ? \App\Services\DatSan\HuyDonService::tienCocSeMat($don) : 0;
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div>
            <a href="{{ route('quan-tri.don-dat-san.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Danh sách đơn</a>
            <h2 class="text-2xl font-bold text-gray-800 mt-1 flex items-center gap-3">
                <span class="font-mono">{{ $don->ma_don_code }}</span>
                @include('partials.trang-thai-don', ['don' => $don])
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Khách: <strong>{{ $don->khachHang?->ho_ten }}</strong> ({{ $don->khachHang?->so_dien_thoai }}),
                Loại khách: {{ $don->loai_khach_ap_dung }}
                @if ($don->nhanVienTao) - Tạo tại quầy bởi {{ $don->nhanVienTao->ho_ten }} @endif
            </p>
        </div>
        <a href="{{ route('quan-tri.don-dat-san.hoa-don-pdf', $don) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shrink-0">
            Xuất hóa đơn PDF
        </a>
    </div>

    @if ($tomTatCd = $don->tomTatLichCoDinh())
        @php
            $pctGiamDonQt = (float) $don->tien_san > 0 && (float) $don->tien_giam > 0
                ? rtrim(rtrim(number_format(((float) $don->tien_giam / (float) $don->tien_san) * 100, 1, '.', ''), '0'), '.')
                : null;
        @endphp
        <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-900">
            <strong>Lịch cố định:</strong> {{ $tomTatCd['ten_san'] }}, khung giờ <strong class="font-mono">{{ $tomTatCd['gio_bat_dau'] }}–{{ $tomTatCd['gio_ket_thuc'] }}</strong>, từ <strong>{{ $tomTatCd['tu_ngay']->format('d/m/Y') }}</strong> đến <strong>{{ $tomTatCd['den_ngay']->format('d/m/Y') }}</strong> ({{ $tomTatCd['so_buoi'] }} buổi — đồng giá ngày thường cả dịp lễ{{ $pctGiamDonQt ? ', giảm '.$pctGiamDonQt.'%' : '' }}).
        </div>
    @endif

    {{-- Trạng thái hiện tại của đơn --}}
    @if ($don->trang_thai === 'GIU_CHO' && $quaHan)
        <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
            Đơn đã quá hạn giữ chỗ ({{ $don->thoi_gian_het_han_giu_cho->format('H:i d/m/Y') }}) và sẽ được hệ thống trả sân. Không ghi nhận tiền cho đơn này — nếu khách vẫn muốn chơi, hãy tạo đơn mới.
        </div>
    @elseif ($don->trang_thai === 'GIU_CHO')
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-sm text-emerald-900">
                <div class="font-semibold">Đang chờ xác nhận thanh toán / đặt cọc</div>
                <p class="text-xs text-emerald-800 mt-0.5">Giữ chỗ đến <strong>{{ $don->thoi_gian_het_han_giu_cho->format('H:i d/m/Y') }}</strong>, cọc tối thiểu: <strong>{{ $tien($cocToiThieu) }}</strong>.</p>
            </div>
            <a href="#khung-thu-tien" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">Thu tiền &darr;</a>
        </div>
    @elseif ($don->trang_thai === 'DA_XAC_NHAN')
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-sm text-emerald-900">
                <div class="font-semibold">Đã xác nhận — Chờ khách nhận sân</div>
                <p class="text-xs text-emerald-700 mt-0.5">Khi khách đến đúng ngày chơi, xác nhận nhận sân hoặc quét QR Check-in.</p>
            </div>
            <a href="#khung-van-hanh" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">Nhận sân &darr;</a>
        </div>
    @elseif ($don->trang_thai === 'DA_NHAN_SAN')
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-sm text-emerald-900">
                <div class="font-semibold">{{ $conLai > 0 ? 'Đang chơi — Còn phải thu '.$tien($conLai) : 'Đang chơi — Đã thanh toán đủ' }}</div>
                <p class="text-xs text-emerald-700 mt-0.5">Kiểm tra dịch vụ/hàng POS phát sinh và bấm Hoàn thành khi khách kết thúc.</p>
            </div>
            <a href="{{ $conLai > 0 ? '#khung-thu-tien' : '#khung-van-hanh' }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">{{ $conLai > 0 ? 'Thu phần còn lại ↓' : 'Hoàn thành ↓' }}</a>
        </div>
    @elseif ($phaiHoan > 0)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-sm text-rose-900">
                <div class="font-semibold">Cần hoàn tiền {{ $tien($phaiHoan) }} cho khách</div>
                <p class="text-xs text-rose-700 mt-0.5">Chuyển khoản lại khoản tiền khách đã trả rồi ghi nhận biên lai hoàn tiền bên dưới.</p>
            </div>
            <a href="#khung-hoan-tien" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shrink-0 transition">Ghi nhận hoàn tiền &darr;</a>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            @php
                $dsChiTietSapXep = $don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']]);
            @endphp
            @if ($tomTatCd && $dsChiTietSapXep->count() > 1)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-semibold text-xs">Lịch cố định</span>
                                <span class="font-semibold text-gray-900">{{ $tomTatCd['ten_san'] }}</span>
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
                            Xem danh sách chi tiết {{ $tomTatCd['so_buoi'] }} buổi (để đổi lịch từng buổi nếu cần)
                        </summary>
                        <div class="overflow-x-auto max-h-72 overflow-y-auto">
                            <table class="w-full text-xs">
                                <thead class="bg-gray-50 text-gray-600 uppercase sticky top-0">
                                    <tr>
                                        <th class="px-4 py-2 text-left">Sân</th>
                                        <th class="px-4 py-2 text-left">Ngày</th>
                                        <th class="px-4 py-2 text-left">Giờ</th>
                                        <th class="px-4 py-2 text-left">Trạng thái</th>
                                        <th class="px-4 py-2 text-right">Tiền sân</th>
                                        <th class="px-4 py-2 text-right">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($dsChiTietSapXep as $ct)
                                        <tr>
                                            <td class="px-4 py-2">{{ $ct->san->ten_san }}</td>
                                            <td class="px-4 py-2">{{ $ct->ngay_choi->format('d/m/Y') }}</td>
                                            <td class="px-4 py-2 font-mono">{{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</td>
                                            <td class="px-4 py-2">{{ $ct->trang_thai }}</td>
                                            <td class="px-4 py-2 text-right">{{ $tien($ct->tien_san) }}</td>
                                            <td class="px-4 py-2 text-right">
                                                @if ($doiLichService->coTheDoi($don, $ct, Auth::user()))
                                                    <a href="{{ route('quan-tri.don-dat-san.doi-lich.form', [$don, $ct]) }}" class="font-semibold text-emerald-700 hover:underline">Đổi lịch</a>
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
                                <th class="px-4 py-2.5 text-left">Trạng thái</th>
                                <th class="px-4 py-2.5 text-right">Tiền sân</th>
                                <th class="px-4 py-2.5 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($dsChiTietSapXep as $ct)
                                <tr>
                                    <td class="px-4 py-2.5">{{ $ct->san->ten_san }}</td>
                                    <td class="px-4 py-2.5">{{ $ct->ngay_choi->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2.5 font-mono">{{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $ct->trang_thai }}</td>
                                    <td class="px-4 py-2.5 text-right">{{ $tien($ct->tien_san) }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        @if ($doiLichService->coTheDoi($don, $ct, Auth::user()))
                                            <a href="{{ route('quan-tri.don-dat-san.doi-lich.form', [$don, $ct]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Đổi lịch</a>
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

            {{-- Dịch vụ đi kèm & thêm phát sinh --}}
            @php
                $coTheThemDv = in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'], true) && ! $quaHan;
            @endphp
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
                    <span class="font-semibold text-gray-800">Dịch vụ đi kèm</span>
                    @if ((float) $don->tien_dich_vu > 0)
                        <span class="text-xs text-gray-500">
                            {{ $don->kieu_thanh_toan_dich_vu === \App\Models\DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC ? 'Gồm trong cọc' : 'Tính sau tại sân' }}
                        </span>
                    @endif
                </div>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($don->donDichVus as $dv)
                            <tr>
                                <td class="px-5 py-2.5">
                                    {{ $dv->ten_dich_vu }}
                                    <span class="text-xs text-gray-400">({{ $dv->thoi_diem_them === 'PHAT_SINH' ? 'Phát sinh' : 'Lúc đặt' }})</span>
                                    @if ($dv->ghi_chu) <div class="text-xs text-gray-500">{{ $dv->ghi_chu }}</div> @endif
                                </td>
                                <td class="px-5 py-2.5 text-right text-gray-600">{{ rtrim(rtrim(number_format((float) $dv->so_luong, 2, '.', ''), '0'), '.') }} {{ $dv->don_vi }} × {{ $tien($dv->don_gia) }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold">{{ $tien($dv->thanh_tien) }}</td>
                                @if ($coTheThemDv)
                                    <td class="px-4 py-2.5 text-right">
                                        <form method="POST" action="{{ route('quan-tri.don-dat-san.dich-vu.go', [$don, $dv]) }}" data-confirm="Gỡ dịch vụ này khỏi đơn {{ $don->ma_don_code }}?" data-confirm-title="Xác nhận gỡ dịch vụ" data-confirm-btn="Gỡ dịch vụ" data-confirm-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-600 hover:underline cursor-pointer">Gỡ</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td class="px-5 py-3 text-gray-500 text-xs">Chưa có dịch vụ đi kèm nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if ($coTheThemDv && $danhSachDichVuCoSo->isNotEmpty())
                    <form method="POST" action="{{ route('quan-tri.don-dat-san.dich-vu.them', $don) }}" class="p-4 bg-gray-50 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                        @csrf
                        <div class="sm:col-span-5">
                            <label class="block text-xs font-medium text-gray-600 mb-1">Thêm dịch vụ phát sinh</label>
                            <select name="ma_dich_vu" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg text-sm bg-white">
                                @foreach ($danhSachDichVuCoSo as $dvCs)
                                    <option value="{{ $dvCs->ma_dich_vu }}">{{ $dvCs->ten_dich_vu }} ({{ $tien($dvCs->don_gia) }}/{{ $dvCs->don_vi }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-gray-600 mb-1">Số lượng</label>
                            <input type="number" name="so_luong" value="1" min="0.5" max="100" step="0.5" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-gray-600 mb-1">Ghi chú</label>
                            <input type="text" name="ghi_chu" maxlength="500" placeholder="Tùy chọn" class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="w-full px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold cursor-pointer">+ Thêm</button>
                        </div>
                    </form>
                @endif
            </div>

            @if ($don->donBanHangs->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Hàng POS gộp vào đơn sân</div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($don->donBanHangs as $dbh)
                                @foreach ($dbh->chiTiets as $ctBan)
                                    <tr class="{{ $ctBan->da_go ? 'line-through text-gray-400' : '' }}">
                                        <td class="px-5 py-2.5">{{ $ctBan->ten_san_pham }} <span class="text-xs font-mono text-gray-400">({{ $dbh->ma_don_code }})</span></td>
                                        <td class="px-5 py-2.5 text-right">{{ $ctBan->so_luong }} {{ $ctBan->don_vi }} × {{ $tien($ctBan->don_gia_ban) }}</td>
                                        <td class="px-5 py-2.5 text-right font-semibold">{{ $tien($ctBan->thanh_tien) }}</td>
                                        @if ($coTheThemDv && ! $ctBan->da_go)
                                            <td class="px-4 py-2.5 text-right">
                                                <form method="POST" action="{{ route('quan-tri.pos.go-hang', [$don, $ctBan]) }}" data-confirm="Gỡ mặt hàng này khỏi đơn và cộng trả số lượng lại kho?" data-confirm-title="Xác nhận gỡ mặt hàng POS" data-confirm-btn="Gỡ & trả kho" data-confirm-variant="danger">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs text-rose-600 hover:underline cursor-pointer">Gỡ</button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($don->lichSuDoiLichs->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Lịch sử đổi lịch</div>
                    <div class="divide-y divide-gray-100 text-xs">
                        @foreach ($don->lichSuDoiLichs->sortByDesc('ma_lich_su') as $ls)
                            <div class="px-5 py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                                <div>
                                    <span class="text-gray-500">{{ $ls->ngay_tao?->format('H:i d/m/Y') }} ({{ $ls->nguoiThucHien?->ho_ten }}):</span>
                                    {{ $ls->sanCu?->ten_san }} ({{ $ls->ngay_cu?->format('d/m/Y') }} {{ substr($ls->gio_bat_dau_cu, 0, 5) }}–{{ substr($ls->gio_ket_thuc_cu, 0, 5) }})
                                    &rarr;
                                    <strong>{{ $ls->sanMoi?->ten_san }} ({{ $ls->ngay_moi?->format('d/m/Y') }} {{ substr($ls->gio_bat_dau_moi, 0, 5) }}–{{ substr($ls->gio_ket_thuc_moi, 0, 5) }})</strong>
                                    @if ($ls->ly_do) <div class="text-gray-500">Lý do: {{ $ls->ly_do }}</div> @endif
                                </div>
                                <span class="font-semibold {{ (float) $ls->chenh_lech > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    {{ (float) $ls->chenh_lech > 0 ? '+' : '' }}{{ $tien($ls->chenh_lech) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-600">Tiền sân</span><span>{{ $tien($don->tien_san) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-600">Giảm giá {{ $don->khuyenMai ? '('.$don->khuyenMai->ma_code.')' : '' }}</span><span>-{{ $tien($don->tien_giam) }}</span></div>
                @if ((float) $don->tien_dich_vu > 0)
                    <div class="flex justify-between"><span class="text-gray-600">Tiền dịch vụ</span><span>{{ $tien($don->tien_dich_vu) }}</span></div>
                @endif
                @if ((float) $don->tien_hang > 0)
                    <div class="flex justify-between"><span class="text-gray-600">Tiền hàng POS</span><span>{{ $tien($don->tien_hang) }}</span></div>
                @endif
                <div class="flex justify-between font-bold border-t border-gray-100 pt-2"><span>Tổng</span><span>{{ $tien($don->tong_thanh_toan) }}</span></div>
                <div class="flex justify-between text-emerald-700 font-semibold"><span>Đã thu (thực nhận)</span><span>{{ $tien($daTra) }}</span></div>
                @if ($don->laDonPhaiHoanTien())
                    @if ((float) $don->tien_giu_lai > 0)
                        <div class="flex justify-between text-amber-700"><span>Sân giữ lại tiền cọc</span><span>{{ $tien($don->tien_giu_lai) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span class="text-gray-600">Đã hoàn cho khách</span><span>{{ $tien($daHoan) }}</span></div>
                    <div class="flex justify-between font-semibold {{ $phaiHoan > 0 ? 'text-rose-700' : 'text-gray-700' }}"><span>Còn phải hoàn</span><span>{{ $tien($phaiHoan) }}</span></div>
                    <p class="text-xs text-gray-500">
                        @if ((float) $don->tien_giu_lai > 0)
                            Khách hủy sau khi đã cọc / không đến: sân giữ lại tiền cọc (tính doanh thu), phần còn lại hoàn cho khách.
                        @else
                            Đơn đã hủy / hết hạn: toàn bộ tiền đã thu phải hoàn lại cho khách và không tính vào doanh thu.
                        @endif
                    </p>
                @else
                    <div class="flex justify-between"><span class="text-gray-600">Còn phải thu</span><span>{{ $tien($conLai) }}</span></div>
                    @if ($daTra <= 0 && $conLai > 0)
                        <div class="flex justify-between text-amber-700">
                            <span>{{ $don->kieu_thanh_toan_dich_vu === \App\Models\DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC && (float) $don->tien_dich_vu > 0 ? 'Cọc tối thiểu (50% sân + dịch vụ)' : 'Cọc tối thiểu (50% tiền sân)' }}</span>
                            <span>{{ $tien($cocToiThieu) }}</span>
                        </div>
                    @endif
                    @if ($phaiHoan > 0)
                        <div class="flex justify-between font-semibold text-rose-700">
                            <span>Trả dư cần hoàn khách</span>
                            <span>{{ $tien($phaiHoan) }}</span>
                        </div>
                    @endif
                @endif
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Lịch sử thanh toán</div>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($don->thanhToans->sortBy('ma_thanh_toan') as $tt)
                            <tr>
                                <td class="px-5 py-2.5">{{ $tt->thoi_gian_thanh_toan?->format('H:i d/m/Y') }}</td>
                                <td class="px-5 py-2.5">{{ $tt->phuong_thuc === 'TIEN_MAT' ? 'Tiền mặt' : 'Chuyển khoản' }} @if ($tt->ma_giao_dich) <span class="text-xs text-gray-500 font-mono">({{ $tt->ma_giao_dich }})</span> @endif</td>
                                <td class="px-5 py-2.5 text-xs text-gray-500">{{ $tt->nguoiXacNhan?->ho_ten }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold">{{ $tien($tt->so_tien) }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-4 text-gray-500">Chưa nhận khoản tiền nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($don->hoanTiens->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Lịch sử hoàn tiền</div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($don->hoanTiens->sortBy('ma_hoan_tien') as $ht)
                                <tr>
                                    <td class="px-5 py-2.5">{{ $ht->thoi_gian_hoan?->format('H:i d/m/Y') }}</td>
                                    <td class="px-5 py-2.5">
                                        {{ $ht->phuong_thuc === 'TIEN_MAT' ? 'Tiền mặt' : 'Chuyển khoản' }}
                                        @if ($ht->ma_giao_dich) <span class="text-xs text-gray-500 font-mono">({{ $ht->ma_giao_dich }})</span> @endif
                                        @if ($ht->tai_khoan_nhan) <div class="text-xs text-gray-500">Nhận: {{ $ht->tai_khoan_nhan }}</div> @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-xs text-gray-500">{{ $ht->nguoiThucHien?->ho_ten }}</td>
                                    <td class="px-5 py-2.5 text-right font-semibold text-rose-700">-{{ $tien($ht->so_tien) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            @if (in_array($don->trang_thai, ['DA_XAC_NHAN', 'DA_NHAN_SAN'], true))
                <div id="khung-van-hanh" class="bg-white rounded-xl border-2 {{ ($don->trang_thai === 'DA_XAC_NHAN' || ($don->trang_thai === 'DA_NHAN_SAN' && $conLai <= 0)) ? 'border-emerald-400' : 'border-gray-200' }} shadow-sm p-5 space-y-3 scroll-mt-20">
                    <h3 class="font-semibold text-gray-800">Vận hành tại sân</h3>
                    @if ($don->trang_thai === 'DA_XAC_NHAN')
                        <form method="POST" action="{{ route('quan-tri.don-dat-san.nhan-san', $don) }}">
                            @csrf
                            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Khách đã nhận sân</button>
                        </form>
                        <p class="text-xs text-gray-500">Chỉ bấm vào đúng ngày chơi, sớm nhất {{ \App\Services\DatSan\TrangThaiDonService::SO_PHUT_NHAN_SAN_SOM }} phút trước giờ bắt đầu.</p>
                    @else
                        @php
                            $conBuoiSau = $don->chiTietDatSans->contains(fn ($ct) => $ct->trang_thai === 'DA_DAT'
                                && \Carbon\Carbon::parse($ct->ngay_choi->toDateString().' '.$ct->gio_ket_thuc)->gt(now()));
                        @endphp
                        <form method="POST" action="{{ route('quan-tri.don-dat-san.hoan-thanh', $don) }}">
                            @csrf
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">{{ $conBuoiSau ? 'Kết thúc buổi hôm nay' : 'Hoàn thành' }}</button>
                        </form>
                        @if ($conBuoiSau)
                            <p class="text-xs text-gray-500">Đơn còn buổi chơi sau: các buổi đó vẫn được giữ sân, khách check-in lại vào ngày chơi.</p>
                        @elseif ($conLai > 0)
                            <p class="text-xs text-amber-700">Khách còn nợ {{ $tien($conLai) }}: thu đủ trước khi hoàn thành.</p>
                        @endif
                    @endif
                </div>
            @endif

            @if ($coTheThu)
                @php
                    $coDichVuDon = (float) $don->tien_dich_vu > 0;
                    $laOption2 = $coDichVuDon && $don->kieu_thanh_toan_dich_vu === \App\Models\DonDatSan::KIEU_TT_DICH_VU_TINH_SAU;
                    $tienSanConLai = max(round($tienSanSauGiam - $daTra, 2), 0);
                    $soTienMacDinh = ($daTra <= 0 && $laOption2 && $tienSanConLai > 0) ? min($tienSanConLai, $conLai) : $conLai;
                @endphp
                <form id="khung-thu-tien" method="POST" action="{{ route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don) }}" class="bg-white rounded-xl border-2 {{ ($don->trang_thai === 'GIU_CHO' || ($don->trang_thai === 'DA_NHAN_SAN' && $conLai > 0)) ? 'border-emerald-400' : 'border-gray-200' }} shadow-sm p-5 space-y-3 scroll-mt-20">
                    @csrf
                    <h3 class="font-semibold text-gray-800">Xác nhận đã nhận tiền</h3>
                    @if (! $caDangMo && Auth::user()->coQuyen('ca.quan_ly'))
                        <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700 flex items-center justify-between gap-2">
                            <span>Bạn chưa mở ca tiền mặt tại cơ sở này.</span>
                            <a href="{{ route('quan-tri.ca-thu-ngan.index', ['ma_co_so' => $don->coSo()?->ma_co_so]) }}" class="font-semibold text-emerald-700 underline shrink-0">Mở ca</a>
                        </div>
                    @endif
                    @if ($coDichVuDon)
                        <div class="rounded-lg px-3 py-2 text-xs {{ $laOption2 ? 'bg-gray-50 text-gray-800 border border-gray-200' : 'bg-emerald-50 text-emerald-900 border border-emerald-200' }}">
                            Khách chọn: <strong>{{ $laOption2 ? 'Option 2 — Chỉ thanh toán tiền sân, dịch vụ trả tại sân' : 'Option 1 — Thanh toán toàn bộ sân + dịch vụ' }}</strong>
                        </div>
                    @endif
                    <p class="text-xs text-gray-500">Nhập đúng số tiền thực nhận. Cọc tối thiểu lần đầu: <strong>{{ $tien($cocToiThieu) }}</strong>.</p>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <button type="button" onclick="document.getElementById('so_tien').value={{ (int) round($conLai) }}" class="px-2.5 py-1 rounded-md border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-medium cursor-pointer">
                            Toàn bộ ({{ $tien($conLai) }})
                        </button>
                        @if ($coDichVuDon && $tienSanConLai > 0 && $tienSanConLai < $conLai)
                            <button type="button" onclick="document.getElementById('so_tien').value={{ (int) round($tienSanConLai) }}" class="px-2.5 py-1 rounded-md border border-gray-300 bg-gray-50 hover:bg-gray-100 text-gray-800 font-medium cursor-pointer">
                                Chỉ tiền sân ({{ $tien($tienSanConLai) }})
                            </button>
                        @endif
                        @if ($daTra <= 0 && $cocToiThieu > 0 && $cocToiThieu < $conLai)
                            <button type="button" onclick="document.getElementById('so_tien').value={{ (int) round($cocToiThieu) }}" class="px-2.5 py-1 rounded-md border border-gray-300 bg-gray-50 hover:bg-gray-100 text-gray-700 font-medium cursor-pointer">
                                Cọc tối thiểu ({{ $tien($cocToiThieu) }})
                            </button>
                        @endif
                    </div>
                    <div>
                        <label for="so_tien" class="block text-xs font-semibold text-gray-600 mb-1">Số tiền (đ)</label>
                        <input id="so_tien" name="so_tien" inputmode="numeric" required value="{{ old('so_tien', (int) round($soTienMacDinh)) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label for="phuong_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Phương thức</label>
                        <select id="phuong_thuc" name="phuong_thuc" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="TIEN_MAT" @selected(old('phuong_thuc') === 'TIEN_MAT')>Tiền mặt</option>
                            <option value="CHUYEN_KHOAN" @selected(old('phuong_thuc') === 'CHUYEN_KHOAN')>Chuyển khoản</option>
                        </select>
                    </div>
                    <div>
                        <label for="ma_giao_dich" class="block text-xs font-semibold text-gray-600 mb-1">Mã giao dịch ngân hàng (nếu chuyển khoản)</label>
                        <input id="ma_giao_dich" name="ma_giao_dich" maxlength="100" value="{{ old('ma_giao_dich') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Xác nhận đã nhận tiền</button>
                </form>
            @elseif ($coTheXacNhan0d)
                <form id="khung-thu-tien" method="POST" action="{{ route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don) }}" class="bg-white rounded-xl border-2 {{ ($don->trang_thai === 'GIU_CHO' || ($don->trang_thai === 'DA_NHAN_SAN' && $conLai > 0)) ? 'border-amber-400' : 'border-gray-200' }} shadow-sm p-5 space-y-3 scroll-mt-20">
                    @csrf
                    <input type="hidden" name="so_tien" value="0">
                    <input type="hidden" name="phuong_thuc" value="TIEN_MAT">
                    <p class="text-sm text-gray-600">Đơn được giảm 100%, không cần thu tiền.</p>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Xác nhận đơn</button>
                </form>
            @endif

            @if ($phaiHoan > 0)
                <form id="khung-hoan-tien" method="POST" action="{{ route('quan-tri.don-dat-san.hoan-tien', $don) }}" class="bg-white rounded-xl border-2 border-rose-300 shadow-sm p-5 space-y-3 scroll-mt-20">
                    @csrf
                    <h3 class="font-semibold text-rose-700">Hoàn tiền cho khách</h3>
                    <p class="text-xs text-gray-500">Chuyển khoản lại cho khách rồi ghi nhận ở đây. Còn phải hoàn: <strong>{{ $tien($phaiHoan) }}</strong>.</p>
                    <div>
                        <label for="hoan_so_tien" class="block text-xs font-semibold text-gray-600 mb-1">Số tiền đã hoàn (đ)</label>
                        <input id="hoan_so_tien" name="so_tien" inputmode="numeric" required value="{{ (int) $phaiHoan }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label for="hoan_phuong_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Phương thức</label>
                        <select id="hoan_phuong_thuc" name="phuong_thuc" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                            <option value="TIEN_MAT">Tiền mặt</option>
                        </select>
                    </div>
                    <div>
                        <label for="tai_khoan_nhan" class="block text-xs font-semibold text-gray-600 mb-1">Tài khoản khách nhận (ngân hàng, số TK, tên)</label>
                        <input id="tai_khoan_nhan" name="tai_khoan_nhan" maxlength="255" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label for="hoan_ma_giao_dich" class="block text-xs font-semibold text-gray-600 mb-1">Mã giao dịch chuyển khoản</label>
                        <input id="hoan_ma_giao_dich" name="ma_giao_dich" maxlength="100" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <button type="submit" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Xác nhận đã hoàn tiền</button>
                </form>
            @endif

            @if ($don->laDonPhaiHoanTien())
                <details class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <summary class="font-semibold text-gray-800 cursor-pointer text-sm">Khách chuyển khoản sau khi đơn đã hủy / hết hạn?</summary>
                    <form method="POST" action="{{ route('quan-tri.don-dat-san.ghi-nhan-tien-sau-huy', $don) }}" class="space-y-3 mt-3">
                        @csrf
                        <p class="text-xs text-gray-500">Ghi lại khoản tiền đã về để hoàn cho khách. Đơn không được khôi phục và khoản này không tính doanh thu.</p>
                        <input name="so_tien" inputmode="numeric" required placeholder="Số tiền (đ)" aria-label="Số tiền khách đã chuyển" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                        <input type="hidden" name="phuong_thuc" value="CHUYEN_KHOAN">
                        <input name="ma_giao_dich" maxlength="100" placeholder="Mã giao dịch" aria-label="Mã giao dịch" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                        <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Ghi nhận tiền đã về</button>
                    </form>
                </details>
            @endif

            @if ($coTheKhongDen)
                <form method="POST" action="{{ route('quan-tri.don-dat-san.khach-khong-den', $don) }}"
                    class="bg-white rounded-xl border border-amber-200 shadow-sm p-5 space-y-2"
                    data-confirm="Đánh dấu khách không đến cho đơn {{ $don->ma_don_code }}? Sân sẽ giữ lại tiền cọc, phần trả vượt cọc (nếu có) hoàn lại khách."
                    data-confirm-title="Khách không đến"
                    data-confirm-btn="Xác nhận"
                    data-confirm-variant="danger">
                    @csrf
                    <h3 class="font-semibold text-amber-800 text-sm">Khách không đến?</h3>
                    <p class="text-xs text-gray-500">Đã quá giờ bắt đầu mà khách chưa nhận sân. Đơn chưa chơi buổi nào sẽ bị hủy và sân giữ lại tiền cọc; đơn nhiều buổi đã chơi các buổi trước sẽ được chốt hoàn thành.</p>
                    <button type="submit" class="w-full bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Khách không đến</button>
                </form>
            @endif

            @if ($coTheHuy)
                @php
                    $soTienDaTraQt = isset($daTra) ? (float) $daTra : (float) $don->tongDaTra();
                    $thongTinHoanQt = $soTienDaTraQt > 0
                        ? 'Khách đã thanh toán '.$tien($soTienDaTraQt).' — khoản này sẽ chuyển thành tiền phải hoàn cho khách.'
                        : 'Đơn chưa có khoản thu nào. Sân sẽ được giải phóng ngay sau khi hủy.';
                @endphp
                <details class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <summary class="font-semibold text-rose-700 cursor-pointer text-sm">Thao tác nâng cao: Hủy đơn đặt sân</summary>
                    <form
                        method="POST"
                        action="{{ route('quan-tri.don-dat-san.huy', $don) }}"
                        class="space-y-3 mt-3 pt-3 border-t border-gray-100"
                        data-confirm="Bạn chắc chắn muốn hủy đơn {{ $don->ma_don_code }} của khách {{ $don->khachHang?->ho_ten }}?"
                        data-confirm-title="Xác nhận hủy đơn đặt sân"
                        data-confirm-btn="Xác nhận hủy đơn"
                        data-confirm-variant="danger"
                        data-confirm-reason-field="ly_do_huy"
                        data-confirm-extra="{{ $thongTinHoanQt }}"
                    >
                        @csrf
                        <p class="text-xs text-gray-500">Tiền đã thu được giữ trong lịch sử. Sân hủy (lý do phía sân): hoàn toàn bộ cho khách.</p>
                        <textarea name="ly_do_huy" rows="2" maxlength="1000" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Lý do hủy"></textarea>
                        @if ($tienCocSeMat > 0)
                            <label class="flex items-start gap-2 text-xs text-gray-700">
                                <input type="checkbox" name="giu_coc" value="1" class="mt-0.5 rounded border-gray-300">
                                <span>Khách chủ động hủy — sân giữ lại tiền cọc <strong>{{ $tien($tienCocSeMat) }}</strong>, chỉ hoàn phần còn lại.</span>
                            </label>
                        @endif
                        <button type="submit" class="w-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Hủy đơn</button>
                    </form>
                </details>
            @elseif ($don->ly_do_huy)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 text-sm text-gray-600">Lý do hủy: {{ $don->ly_do_huy }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
