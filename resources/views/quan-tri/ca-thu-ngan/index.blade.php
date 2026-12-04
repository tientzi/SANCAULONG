@extends('layouts.quan-tri')

@section('tieu-de', 'Quản Lý Ca Tiền Mặt - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Quản lý Ca tiền mặt</h2>
            <p class="text-sm text-gray-500 mt-1">Công thức tiền mặt kỳ vọng: Tiền đầu ca + Thu TM đặt sân + Thu TM POS & Gói TV − Hoàn TM − Nhập hàng TM (không tính chuyển khoản).</p>
        </div>
        @if ($danhSachCoSo->count() > 1)
            <form method="GET" action="{{ route('quan-tri.ca-thu-ngan.index') }}">
                <select name="ma_co_so" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected($coSo && $coSo->ma_co_so === $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if ($coSo)
        @if (! $caDangMo)
            <form method="POST" action="{{ route('quan-tri.ca-thu-ngan.mo') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 max-w-xl space-y-4">
                @csrf
                <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
                <h3 class="font-semibold text-gray-800">Mở ca tiền mặt mới ({{ $coSo->ten_co_so }})</h3>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tiền mặt đầu ca (đ)</label>
                    <input type="number" name="tien_dau_ca" required min="0" step="1000" value="{{ old('tien_dau_ca', 500000) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Ghi chú</label>
                    <input type="text" name="ghi_chu" value="{{ old('ghi_chu') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Mở ca</button>
            </form>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border-2 border-emerald-200 shadow-sm p-5 space-y-2 text-sm">
                    <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                        <span class="font-semibold text-emerald-800">Ca đang mở #{{ $caDangMo->ma_ca }}</span>
                        <span class="text-xs text-gray-500">Mở lúc {{ $caDangMo->mo_luc?->format('H:i d/m/Y') }}</span>
                    </div>
                    <div class="flex justify-between"><span class="text-gray-600">Tiền đầu ca</span><strong>{{ $tien($chiTietCa['tien_dau_ca']) }}</strong></div>
                    <div class="flex justify-between"><span class="text-gray-600">+ Thu tiền mặt đặt sân</span><span class="text-emerald-700">+{{ $tien($chiTietCa['thu_tm_dat_san']) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-600">+ Thu tiền mặt POS & Gói TV</span><span class="text-emerald-700">+{{ $tien($chiTietCa['thu_tm_pos_va_tv']) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-600">− Hoàn tiền mặt cho khách</span><span class="text-rose-700">-{{ $tien($chiTietCa['hoan_tm']) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-600">− Nhập hàng tiền mặt</span><span class="text-rose-700">-{{ $tien($chiTietCa['nhap_hang_tm']) }}</span></div>
                    <div class="flex justify-between font-bold text-base border-t border-gray-200 pt-2">
                        <span>Tiền mặt kỳ vọng cuối ca</span>
                        <span class="text-emerald-800">{{ $tien($chiTietCa['tien_ky_vong']) }}</span>
                    </div>
                    <div class="text-xs text-gray-500 pt-1">Tham khảo: Chuyển khoản trong ca = {{ $tien($chiTietCa['thu_ck_tham_khao']) }} (không tính vào két tiền mặt).</div>
                </div>

                <form method="POST" action="{{ route('quan-tri.ca-thu-ngan.chot', $caDangMo) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                    @csrf
                    <h3 class="font-semibold text-gray-800">Chốt ca tiền mặt</h3>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tiền mặt kiểm đếm thực tế (đ)</label>
                        <input type="number" name="tien_thuc_te" required min="0" step="1000" value="{{ old('tien_thuc_te', (int) $chiTietCa['tien_ky_vong']) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Lý do chênh lệch (bắt buộc nếu thực tế ≠ kỳ vọng)</label>
                        <textarea name="ly_do_chenh_lech" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Ghi rõ lý do nếu thừa/thiếu tiền mặt...">{{ old('ly_do_chenh_lech') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-black text-white font-semibold rounded-lg text-sm cursor-pointer">Chốt ca</button>
                </form>
            </div>
        @endif

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Lịch sử ca tiền mặt</div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Ca</th>
                        <th class="px-4 py-2.5 text-left">Nhân viên</th>
                        <th class="px-4 py-2.5 text-left">Thời gian</th>
                        <th class="px-4 py-2.5 text-right">Đầu ca</th>
                        <th class="px-4 py-2.5 text-right">Kỳ vọng</th>
                        <th class="px-4 py-2.5 text-right">Thực tế</th>
                        <th class="px-4 py-2.5 text-right">Chênh lệch</th>
                        <th class="px-4 py-2.5 text-left">Lý do</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($lichSuCa as $c)
                        <tr>
                            <td class="px-4 py-2.5 font-mono">#{{ $c->ma_ca }}</td>
                            <td class="px-4 py-2.5">{{ $c->nhanVien?->ho_ten }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ $c->mo_luc?->format('H:i d/m') }} → {{ $c->dong_luc?->format('H:i d/m') ?? 'Đang mở' }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $tien($c->tien_dau_ca) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $c->tien_ky_vong !== null ? $tien($c->tien_ky_vong) : '—' }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $c->tien_thuc_te !== null ? $tien($c->tien_thuc_te) : '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold {{ (float) $c->chenh_lech != 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $c->chenh_lech !== null ? $tien($c->chenh_lech) : '—' }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-600">{{ $c->ly_do_chenh_lech ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Chưa có ca tiền mặt nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($lichSuCa instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div>{{ $lichSuCa->links() }}</div>
        @endif
    @endif
</div>
@endsection
