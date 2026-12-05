@extends('layouts.quan-tri')

@section('tieu-de', 'Lịch Khóa Sân - Quản Trị')

@section('noi-dung')
@php $coTheSua = Auth::user()->isAdmin() || Auth::user()->isOwner(); @endphp
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Lịch khóa sân</h2>
        <p class="text-sm text-gray-500 mt-1">Khóa sân để bảo trì hoặc tổ chức sự kiện. Không khóa được khoảng giờ đã có khách đặt — hãy hủy hoặc chuyển đơn của khách trước.</p>
    </div>


    @if ($coTheSua && $sans->isNotEmpty())
        <form method="POST" action="{{ route('quan-tri.lich-khoa-san.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-4 items-end">
            @csrf
            <div class="xl:col-span-2">
                <label for="ma_san" class="block text-xs font-semibold text-gray-600 mb-1">Sân</label>
                <select id="ma_san" name="ma_san" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($sans as $san)
                        <option value="{{ $san->ma_san }}" @selected((string) old('ma_san') === (string) $san->ma_san)>{{ $san->coSo->ten_co_so }} — {{ $san->ten_san }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ngay" class="block text-xs font-semibold text-gray-600 mb-1">Ngày</label>
                <input type="date" id="ngay" name="ngay" required min="{{ now()->toDateString() }}" value="{{ old('ngay', now()->toDateString()) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            @php
                $lkGioBd = old('gio_bat_dau', '');
                $lkGioKt = old('gio_ket_thuc', '');
                $cacMocLk = [];
                for ($p = 0; $p <= 24 * 60; $p += 30) {
                    $cacMocLk[] = sprintf('%02d:%02d', intdiv($p, 60), $p % 60);
                }
            @endphp
            <div>
                <label for="gio_bat_dau" class="block text-xs font-semibold text-gray-600 mb-1">Từ giờ (trống = cả ngày)</label>
                <select id="gio_bat_dau" name="gio_bat_dau" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white">
                    <option value="">Cả ngày</option>
                    @foreach (array_slice($cacMocLk, 0, -1) as $g)
                        <option value="{{ $g }}" @selected($lkGioBd === $g)>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gio_ket_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Đến giờ (24h)</label>
                <select id="gio_ket_thuc" name="gio_ket_thuc" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white">
                    <option value="">Cả ngày</option>
                    @foreach (array_slice($cacMocLk, 1) as $g)
                        <option value="{{ $g }}" @selected($lkGioKt === $g)>{{ $g === '24:00' ? '24:00 (12h đêm)' : $g }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 xl:col-span-5">
                <label for="ly_do" class="block text-xs font-semibold text-gray-600 mb-1">Lý do</label>
                <input id="ly_do" name="ly_do" required maxlength="500" value="{{ old('ly_do') }}" placeholder="VD: Thay thảm, sơn lại vạch" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white font-semibold px-4 py-2 rounded-lg text-sm cursor-pointer">Khóa sân</button>
        </form>
    @endif

    <form method="GET" action="{{ route('quan-tri.lich-khoa-san.index') }}" class="flex flex-wrap gap-3 items-center">
        <select name="ma_co_so" aria-label="Lọc theo cơ sở" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
            <option value="">-- Tất cả cơ sở --</option>
            @foreach ($danhSachCoSo as $cs)
                <option value="{{ $cs->ma_co_so }}" @selected((string) request('ma_co_so') === (string) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="tat_ca" value="1" @checked(request()->boolean('tat_ca'))> Hiện cả lịch đã qua</label>
        <button type="submit" class="bg-white border border-gray-300 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Lọc</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-5 py-3">Ngày</th>
                    <th class="px-5 py-3">Sân</th>
                    <th class="px-5 py-3">Thời gian</th>
                    <th class="px-5 py-3">Lý do</th>
                    <th class="px-5 py-3 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachKhoa as $khoa)
                    <tr>
                        <td class="px-5 py-3 whitespace-nowrap">{{ $khoa->ngay->format('d/m/Y') }}</td>
                        <td class="px-5 py-3">{{ $khoa->san?->ten_san }} <span class="text-gray-400">({{ $khoa->san?->coSo?->ten_co_so }})</span></td>
                        <td class="px-5 py-3 font-mono">{{ $khoa->khoaCaNgay() ? 'Cả ngày' : substr($khoa->gio_bat_dau, 0, 5).'–'.substr($khoa->gio_ket_thuc, 0, 5) }}</td>
                        <td class="px-5 py-3">{{ $khoa->ly_do }}</td>
                        <td class="px-5 py-3 text-right">
                            @if ($coTheSua && $khoa->ngay->toDateString() >= now()->toDateString())
                                <form method="POST" action="{{ route('quan-tri.lich-khoa-san.destroy', $khoa) }}" data-confirm="Bạn chắc chắn muốn mở khóa lại khung giờ sân này?" data-confirm-title="Xác nhận mở khóa sân" data-confirm-btn="Mở khóa sân" data-confirm-variant="primary">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-sm font-medium cursor-pointer">Mở khóa</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">Không có lịch khóa nào.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($danhSachKhoa->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">{{ $danhSachKhoa->links() }}</div>
        @endif
    </div>
</div>
@endsection
