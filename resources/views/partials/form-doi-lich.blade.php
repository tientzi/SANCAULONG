@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $gioTu = (int) substr($coSo->gio_mo_cua, 0, 2) * 60 + (int) substr($coSo->gio_mo_cua, 3, 2);
    $gioDen = (int) substr($coSo->gio_dong_cua, 0, 2) * 60 + (int) substr($coSo->gio_dong_cua, 3, 2);
    $cacMocGio = [];
    for ($m = $gioTu; $m <= $gioDen; $m += 30) {
        $cacMocGio[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }
    $maSanChon = (int) old('ma_san_moi', request('ma_san_moi', $chiTiet->ma_san));
    $ngayChon = old('ngay_moi', request('ngay_moi', $chiTiet->ngay_choi->toDateString()));
    $gioBdChon = old('gio_bat_dau_moi', request('gio_bat_dau_moi', substr($chiTiet->gio_bat_dau, 0, 5)));
    $gioKtChon = old('gio_ket_thuc_moi', request('gio_ket_thuc_moi', substr($chiTiet->gio_ket_thuc, 0, 5)));
@endphp

<div class="space-y-6">
    <div>
        <a href="{{ $urlQuayLai }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Quay lại đơn {{ $don->ma_don_code }}</a>
        <h2 class="text-2xl font-bold text-gray-800 mt-1">Đổi sân / Đổi giờ</h2>
        <p class="text-sm text-gray-500 mt-1">
            Cơ sở: <strong>{{ $coSo->ten_co_so }}</strong> ({{ $coSo->dia_chi }}) · Mở cửa {{ substr($coSo->gio_mo_cua, 0, 5) }}–{{ substr($coSo->gio_dong_cua, 0, 5) }}.
            @if (! Auth::user()->isQuanTri())
                Đơn đã thanh toán chỉ được tự đổi trước giờ chơi cũ ít nhất {{ \App\Services\DatSan\DoiLichService::SO_GIO_KHACH_DOI_TRUOC_TOI_THIEU }} tiếng.
            @endif
        </p>
    </div>

    @if (session('loi'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('loi') }}</div>
    @endif
    @if (! empty($loiXemTruoc))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $loiXemTruoc }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
            @foreach ($errors->all() as $loi)
                <div>{{ $loi }}</div>
            @endforeach
        </div>
    @endif

    {{-- Thông tin lịch hiện tại --}}
    <div class="bg-slate-50 rounded-xl border border-slate-200 p-4 text-sm flex flex-wrap gap-x-6 gap-y-2">
        <div><span class="text-gray-500">Sân hiện tại:</span> <strong>{{ $chiTiet->san->ten_san }}</strong></div>
        <div><span class="text-gray-500">Ngày:</span> <strong>{{ $chiTiet->ngay_choi->format('d/m/Y') }}</strong></div>
        <div><span class="text-gray-500">Giờ:</span> <strong class="font-mono">{{ substr($chiTiet->gio_bat_dau, 0, 5) }}–{{ substr($chiTiet->gio_ket_thuc, 0, 5) }}</strong></div>
        <div><span class="text-gray-500">Tiền sân hiện tại:</span> <strong>{{ $tien($chiTiet->tien_san) }}</strong></div>
    </div>

    {{-- Bước 1: Chọn lịch mới và xem trước chênh lệch --}}
    <form method="GET" action="{{ $urlXemTruoc }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
        <h3 class="font-semibold text-gray-800">1. Chọn sân & khung giờ mới (cùng cơ sở)</h3>
        <input type="hidden" name="xem_truoc" value="1">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sân mới</label>
                <select name="ma_san_moi" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachSan as $san)
                        <option value="{{ $san->ma_san }}" @selected($maSanChon === (int) $san->ma_san)>{{ $san->ten_san }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Ngày mới</label>
                <input type="date" name="ngay_moi" required value="{{ $ngayChon }}" min="{{ now()->toDateString() }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Giờ bắt đầu</label>
                <select name="gio_bat_dau_moi" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white font-mono">
                    @foreach (array_slice($cacMocGio, 0, -1) as $g)
                        <option value="{{ $g }}" @selected($gioBdChon === $g)>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Giờ kết thúc</label>
                <select name="gio_ket_thuc_moi" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white font-mono">
                    @foreach (array_slice($cacMocGio, 1) as $g)
                        <option value="{{ $g }}" @selected($gioKtChon === $g)>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-semibold cursor-pointer">
            Xem trước chênh lệch giá
        </button>

        {{-- Lưới tình trạng sân ngày đang chọn để dễ chọn giờ trống --}}
        @php
            $luoiNgayChon = app(\App\Services\DatSan\LuoiGioService::class)->dungLuoi($coSo, $ngayChon);
            $mauO = [
                \App\Services\DatSan\LuoiGioService::DA_DAT => 'bg-rose-100 text-rose-500',
                \App\Services\DatSan\LuoiGioService::DANG_GIU => 'bg-amber-100 text-amber-600',
                \App\Services\DatSan\LuoiGioService::KHOA => 'bg-gray-300 text-gray-500',
                \App\Services\DatSan\LuoiGioService::DA_QUA => 'bg-gray-100 text-gray-300',
            ];
        @endphp
        <div class="pt-3 border-t border-gray-100 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                <span class="font-semibold text-gray-700">Lịch trống ngày {{ \Carbon\Carbon::parse($ngayChon)->format('d/m/Y') }} (bấm ô trống để điền nhanh sân & giờ bắt đầu):</span>
                <span class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-emerald-400 bg-white"></span>Trống</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-100"></span>Đã đặt</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-100"></span>Đang giữ</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-gray-300"></span>Khóa</span>
                </span>
            </div>
            <div class="overflow-x-auto border border-gray-100 rounded-lg">
                <table class="border-collapse text-[11px] w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="sticky left-0 bg-gray-50 px-2.5 py-1.5 text-left font-semibold text-gray-600 border-b border-gray-200 whitespace-nowrap">Sân</th>
                            @foreach ($luoiNgayChon['cacO'] as $o)
                                <th class="px-1 py-1.5 font-medium text-gray-500 border-b border-gray-200 whitespace-nowrap">{{ $o['nhan'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($luoiNgayChon['sans'] as $dong)
                            <tr>
                                <th class="sticky left-0 bg-white px-2.5 py-1 text-left font-semibold text-gray-800 border-b border-gray-100 whitespace-nowrap">{{ $dong['san']->ten_san }}</th>
                                @foreach ($luoiNgayChon['cacO'] as $o)
                                    @php $tt = $dong['trangThai'][$o['phut']]; @endphp
                                    <td class="p-0.5 border-b border-gray-100">
                                        @if ($tt === \App\Services\DatSan\LuoiGioService::TRONG)
                                            <button
                                                type="button"
                                                onclick="chonNhanhKhungDoi({{ $dong['san']->ma_san }}, '{{ $o['nhan'] }}')"
                                                title="Chọn {{ $dong['san']->ten_san }} lúc {{ $o['nhan'] }}"
                                                class="block w-8 h-6 rounded border border-emerald-300 bg-white hover:bg-emerald-100 cursor-pointer"
                                            ></button>
                                        @else
                                            <span class="block w-8 h-6 rounded {{ $mauO[$tt] ?? 'bg-gray-100' }}" title="{{ $dong['san']->ten_san }} {{ $o['nhan'] }} ({{ $tt }})"></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
    <script>
        function chonNhanhKhungDoi(maSan, gioBd) {
            const selSan = document.querySelector('select[name="ma_san_moi"]');
            const selBd = document.querySelector('select[name="gio_bat_dau_moi"]');
            const selKt = document.querySelector('select[name="gio_ket_thuc_moi"]');
            if (selSan) selSan.value = String(maSan);
            if (selBd) selBd.value = gioBd;
            if (selKt) {
                const [h, m] = gioBd.split(':').map(Number);
                const ktPhut = h * 60 + m + 60;
                const ktStr = String(Math.floor(ktPhut / 60)).padStart(2, '0') + ':' + String(ktPhut % 60).padStart(2, '0');
                const opt = Array.from(selKt.options).find((o) => o.value === ktStr);
                if (opt) selKt.value = ktStr;
            }
        }
    </script>

    {{-- Bước 2: Kết quả xem trước & xác nhận --}}
    @if (! empty($xemTruoc))
        <form method="POST" action="{{ $urlXacNhan }}" class="bg-white rounded-xl border border-emerald-200 shadow-sm p-5 space-y-4">
            @csrf
            <input type="hidden" name="ma_san_moi" value="{{ $xemTruoc['sanMoi']->ma_san }}">
            <input type="hidden" name="ngay_moi" value="{{ $xemTruoc['ngayMoi'] }}">
            <input type="hidden" name="gio_bat_dau_moi" value="{{ $xemTruoc['gioBatDauMoi'] }}">
            <input type="hidden" name="gio_ket_thuc_moi" value="{{ $xemTruoc['gioKetThucMoi'] }}">

            <h3 class="font-semibold text-emerald-800">2. Xem trước thay đổi & xác nhận đổi lịch</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="rounded-lg bg-gray-50 p-3 space-y-1">
                    <div class="text-xs font-semibold text-gray-500 uppercase">Lịch cũ</div>
                    <div>{{ $xemTruoc['sanCu']->ten_san }} · {{ \Carbon\Carbon::parse($xemTruoc['ngayCu'])->format('d/m/Y') }} · <span class="font-mono">{{ $xemTruoc['gioBatDauCu'] }}–{{ $xemTruoc['gioKetThucCu'] }}</span></div>
                    <div>Tiền buổi cũ: <strong>{{ $tien($xemTruoc['tienChiTietCu']) }}</strong></div>
                    <div>Tổng đơn cũ: <strong>{{ $tien($xemTruoc['tongCu']) }}</strong></div>
                </div>
                <div class="rounded-lg bg-emerald-50 p-3 space-y-1">
                    <div class="text-xs font-semibold text-emerald-700 uppercase">Lịch mới</div>
                    <div>{{ $xemTruoc['sanMoi']->ten_san }} · {{ \Carbon\Carbon::parse($xemTruoc['ngayMoi'])->format('d/m/Y') }} · <span class="font-mono">{{ $xemTruoc['gioBatDauMoi'] }}–{{ $xemTruoc['gioKetThucMoi'] }}</span></div>
                    <div>Tiền buổi mới: <strong>{{ $tien($xemTruoc['tienChiTietMoi']) }}</strong></div>
                    <div>Tổng đơn mới: <strong>{{ $tien($xemTruoc['tongMoi']) }}</strong></div>
                </div>
            </div>

            <div class="text-sm space-y-1 border-t border-gray-100 pt-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Chênh lệch tổng đơn</span>
                    <strong class="{{ $xemTruoc['chenhLechTong'] > 0 ? 'text-amber-700' : ($xemTruoc['chenhLechTong'] < 0 ? 'text-emerald-700' : 'text-gray-700') }}">
                        {{ $xemTruoc['chenhLechTong'] > 0 ? '+' : '' }}{{ $tien($xemTruoc['chenhLechTong']) }}
                    </strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Đã thanh toán (ròng)</span>
                    <span>{{ $tien($xemTruoc['daTraRong']) }}</span>
                </div>
                @if ($xemTruoc['conPhaiThuMoi'] > 0)
                    <div class="flex justify-between font-semibold text-amber-700">
                        <span>Còn phải thanh toán sau khi đổi</span>
                        <span>{{ $tien($xemTruoc['conPhaiThuMoi']) }}</span>
                    </div>
                @endif
                @if ($xemTruoc['tienTraDuMoi'] > 0)
                    <div class="flex justify-between font-semibold text-emerald-700">
                        <span>Tiền đã trả dư (sân sẽ hoàn lại)</span>
                        <span>{{ $tien($xemTruoc['tienTraDuMoi']) }}</span>
                    </div>
                @endif
                @if ($xemTruoc['boKhuyenMai'])
                    <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800 mt-2">
                        Lưu ý: Tiền sân mới không còn đủ điều kiện áp dụng mã khuyến mãi <strong>{{ $xemTruoc['tenKhuyenMai'] }}</strong> nên mã sẽ được gỡ và trả lại lượt dùng.
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Lý do đổi lịch (tùy chọn)</label>
                <input type="text" name="ly_do" value="{{ old('ly_do') }}" maxlength="500" placeholder="VD: Bận đột xuất, chuyển sang giờ khác..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">
                    Xác nhận đổi lịch
                </button>
                <a href="{{ $urlQuayLai }}" class="px-4 py-2.5 border border-gray-200 hover:bg-gray-50 text-gray-700 rounded-lg text-sm">Hủy</a>
            </div>
        </form>
    @endif
</div>
