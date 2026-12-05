@extends('layouts.quan-tri')

@section('tieu-de', 'Đơn Đặt Sân - Quản Trị')

@section('noi-dung')
@php
    $ttHienTai = request('trang_thai');
    $ngayHienTai = request('ngay');
    $laTabTatCa = ! $ttHienTai && ! $ngayHienTai && ! request('tu_khoa');
    $laTabHomNay = ! $ttHienTai && $ngayHienTai === $homNay;
    $cacTabNhanh = [
        ['nhan' => 'Tất cả', 'so' => $thongKeTab['tat_ca'], 'url' => route('quan-tri.don-dat-san.index'), 'active' => $laTabTatCa, 'mauBadge' => 'bg-gray-200 text-gray-700'],
        ['nhan' => 'Hôm nay', 'so' => $thongKeTab['hom_nay'], 'url' => route('quan-tri.don-dat-san.index', ['ngay' => $homNay]), 'active' => $laTabHomNay, 'mauBadge' => 'bg-emerald-100 text-emerald-800'],
        ['nhan' => 'Chờ xác nhận tiền', 'so' => $thongKeTab['GIU_CHO'], 'url' => route('quan-tri.don-dat-san.index', ['trang_thai' => 'GIU_CHO']), 'active' => $ttHienTai === 'GIU_CHO', 'mauBadge' => 'bg-amber-100 text-amber-800'],
        ['nhan' => 'Đã xác nhận', 'so' => $thongKeTab['DA_XAC_NHAN'], 'url' => route('quan-tri.don-dat-san.index', ['trang_thai' => 'DA_XAC_NHAN']), 'active' => $ttHienTai === 'DA_XAC_NHAN', 'mauBadge' => 'bg-blue-100 text-blue-800'],
        ['nhan' => 'Đang chơi', 'so' => $thongKeTab['DA_NHAN_SAN'], 'url' => route('quan-tri.don-dat-san.index', ['trang_thai' => 'DA_NHAN_SAN']), 'active' => $ttHienTai === 'DA_NHAN_SAN', 'mauBadge' => 'bg-indigo-100 text-indigo-800'],
        ['nhan' => 'Chờ hoàn tiền', 'so' => $thongKeTab['CHO_HOAN'], 'url' => route('quan-tri.don-dat-san.index', ['trang_thai' => 'CHO_HOAN']), 'active' => $ttHienTai === 'CHO_HOAN', 'mauBadge' => 'bg-rose-100 text-rose-800'],
    ];
@endphp
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Điều phối đơn đặt sân</h2>
            <p class="text-sm text-gray-500 mt-1">Chọn nhanh nhóm việc cần xử lý bên dưới, bấm trực tiếp vào bất kỳ dòng đơn nào để thu tiền, nhận sân hoặc hoàn thành.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if (Auth::user()->coQuyen('don.dat_quay'))
                <a href="{{ route('quan-tri.dat-san-quay.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition">+ Đặt sân tại quầy</a>
            @endif
            @if (Auth::user()->coQuyen('don.van_hanh'))
                <a href="{{ route('quan-tri.check-in.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">QR Check-in</a>
            @endif
        </div>
    </div>

    {{-- Thanh Tab lọc nhanh 1 chạm theo quy trình xử lý --}}
    <div class="flex flex-wrap gap-2">
        @foreach ($cacTabNhanh as $tab)
            <a
                href="{{ $tab['url'] }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold border transition {{ $tab['active'] ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-gray-700 border-gray-200 hover:border-emerald-400 hover:bg-emerald-50/40' }}"
            >
                <span>{{ $tab['nhan'] }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold {{ $tab['active'] ? 'bg-white/20 text-white' : $tab['mauBadge'] }}">
                    {{ $tab['so'] }}
                </span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('quan-tri.don-dat-san.index') }}" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3">
        <input type="text" name="tu_khoa" value="{{ request('tu_khoa') }}" placeholder="Mã đơn, tên hoặc SĐT khách" class="sm:col-span-2 px-3 py-2 border border-gray-300 rounded-lg text-sm">
        <input type="date" name="ngay" value="{{ request('ngay') }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm" aria-label="Ngày chơi">
        <div class="flex gap-2">
            <select name="trang_thai" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" aria-label="Trạng thái">
                <option value="">-- Trạng thái --</option>
                <option value="CHO_HOAN" @selected(request('trang_thai') === 'CHO_HOAN')>Chờ hoàn tiền</option>
                @foreach (['GIU_CHO' => 'Đang giữ chỗ', 'DA_XAC_NHAN' => 'Đã xác nhận', 'DA_NHAN_SAN' => 'Đã nhận sân', 'HOAN_THANH' => 'Hoàn thành', 'DA_HUY' => 'Đã hủy', 'HET_HAN' => 'Hết hạn'] as $ma => $ten)
                    <option value="{{ $ma }}" @selected(request('trang_thai') === $ma)>{{ $ten }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Lọc</button>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-5 py-3">Mã đơn</th>
                        <th class="px-5 py-3">Khách</th>
                        <th class="px-5 py-3">Sân / giờ</th>
                        <th class="px-5 py-3 text-right">Tổng</th>
                        <th class="px-5 py-3 text-right">Đã thu</th>
                        <th class="px-5 py-3 text-center">Trạng thái</th>
                        <th class="px-5 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse ($danhSachDon as $don)
                        <tr data-row-href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="hover:bg-emerald-50/40 cursor-pointer transition">
                            <td class="px-5 py-3"><a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="font-mono font-bold text-emerald-700 hover:underline">{{ $don->ma_don_code }}</a></td>
                            <td class="px-5 py-3">{{ $don->khachHang?->ho_ten }}<div class="text-xs text-gray-500">{{ $don->khachHang?->so_dien_thoai }}</div></td>
                            <td class="px-5 py-3 text-xs">
                                @if ($tomTatCd = $don->tomTatLichCoDinh())
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-800 font-semibold text-[10px]">Lịch cố định</span>
                                            <span class="font-medium text-gray-800">{{ $tomTatCd['ten_san'] }} · {{ $tomTatCd['gio_bat_dau'] }}–{{ $tomTatCd['gio_ket_thuc'] }}</span>
                                        </div>
                                        <div class="text-gray-600">
                                            {{ $tomTatCd['tu_ngay']->format('d/m/Y') }} – {{ $tomTatCd['den_ngay']->format('d/m/Y') }}
                                            <span class="text-gray-400">({{ $tomTatCd['so_buoi'] }} buổi)</span>
                                        </div>
                                    </div>
                                @else
                                    @foreach ($don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']]) as $ct)
                                        <div>{{ $ct->san?->ten_san }} · {{ $ct->ngay_choi->format('d/m') }} {{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</div>
                                    @endforeach
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">{{ number_format((float) $don->tong_thanh_toan, 0, ',', '.') }} đ</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">{{ number_format((float) $don->da_tra, 0, ',', '.') }} đ</td>
                            <td class="px-5 py-3 text-center">
                                @include('partials.trang-thai-don', ['don' => $don])
                                @if (in_array($don->trang_thai, ['DA_HUY', 'HET_HAN'], true) && (float) $don->da_tra > (float) $don->da_hoan)
                                    <div class="mt-1 text-xs font-semibold text-rose-700">Chờ hoàn {{ number_format((float) $don->da_tra - (float) $don->da_hoan, 0, ',', '.') }} đ</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('quan-tri.don-dat-san.show', $don) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition">
                                    Chi tiết / Xử lý &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-gray-500">Không có đơn nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($danhSachDon->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">{{ $danhSachDon->links() }}</div>
        @endif
    </div>
</div>
@endsection
