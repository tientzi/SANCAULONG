@extends('layouts.khach')

@section('tieu-de', 'Danh sách chờ sân')

@section('noi-dung')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Danh sách chờ sân (Waitlist)</h1>
        <p class="text-sm text-gray-500 mt-1">Khi khung giờ mong muốn đang bận, bạn có thể đăng ký chờ. Hệ thống sẽ gửi thông báo ngay khi có sân trống (không tự đặt hộ).</p>
    </div>

    @include('partials.thong-bao')

    <form method="POST" action="{{ route('danh-sach-cho.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
        @csrf
        <h2 class="font-semibold text-gray-800">Đăng ký nhận thông báo khi có sân trống</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở *</label>
                <select name="ma_co_so" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected((int) old('ma_co_so', request('ma_co_so')) === (int) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sân (tùy chọn)</label>
                <select name="ma_san" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">Bất kỳ sân nào</option>
                    @foreach ($danhSachCoSo as $cs)
                        @foreach ($cs->sans as $s)
                            <option value="{{ $s->ma_san }}">{{ $cs->ten_co_so }} — {{ $s->ten_san }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Ngày chơi *</label>
                <input type="date" name="ngay_choi" required min="{{ now()->toDateString() }}" value="{{ old('ngay_choi', request('ngay_choi', now()->addDay()->toDateString())) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Từ giờ *</label>
                <input type="text" name="gio_bat_dau" required value="{{ old('gio_bat_dau', '18:00') }}" placeholder="18:00" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Đến giờ *</label>
                <input type="text" name="gio_ket_thuc" required value="{{ old('gio_ket_thuc', '19:00') }}" placeholder="19:00" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
            </div>
        </div>
        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Đăng ký chờ</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Cơ sở / Sân</th>
                    <th class="px-4 py-3 text-left">Ngày & Giờ</th>
                    <th class="px-4 py-3 text-left">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSach as $cho)
                    <tr>
                        <td class="px-4 py-3">{{ $cho->coSo?->ten_co_so }} · <strong>{{ $cho->san?->ten_san ?? 'Bất kỳ sân nào' }}</strong></td>
                        <td class="px-4 py-3 font-mono">{{ $cho->ngay_choi?->format('d/m/Y') }} ({{ substr($cho->gio_bat_dau, 0, 5) }}–{{ substr($cho->gio_ket_thuc, 0, 5) }})</td>
                        <td class="px-4 py-3 text-xs font-semibold">{{ $cho->trang_thai }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($cho->trang_thai === 'DANG_CHO')
                                <form method="POST" action="{{ route('danh-sach-cho.huy', $cho) }}">
                                    @csrf
                                    <button type="submit" class="text-xs text-rose-600 hover:underline cursor-pointer">Hủy chờ</button>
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
@endsection
