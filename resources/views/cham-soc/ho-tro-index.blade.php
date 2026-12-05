@extends('layouts.khach')

@section('tieu-de', 'Hỗ trợ khách hàng')

@section('noi-dung')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Phiếu yêu cầu hỗ trợ</h1>
        <p class="text-sm text-gray-500 mt-1">Gửi câu hỏi, báo sự cố sân bãi hoặc thắc mắc về đơn đặt sân để nhân viên hỗ trợ nhanh.</p>
    </div>

    @include('partials.thong-bao')

    <form method="POST" action="{{ route('ho-tro.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
        @csrf
        <h2 class="font-semibold text-gray-800">Tạo phiếu hỗ trợ mới</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Gắn mã đơn (tùy chọn)</label>
                <select name="ma_don_dat" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">Không gắn đơn cụ thể</option>
                    @foreach ($donGanDay as $d)
                        <option value="{{ $d->ma_don_dat }}">{{ $d->ma_don_code }} ({{ $d->trang_thai }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở (tùy chọn)</label>
                <select name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">Chọn cơ sở</option>
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}">{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <input type="text" name="tieu_de" required maxlength="200" placeholder="Tiêu đề yêu cầu hỗ trợ..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        <textarea name="noi_dung" required rows="3" placeholder="Mô tả chi tiết vấn đề bạn gặp phải..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea>
        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Gửi yêu cầu</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm divide-y divide-gray-100">
        @forelse ($danhSachPhieu as $p)
            <a href="{{ route('ho-tro.show', $p) }}" class="block px-5 py-4 hover:bg-gray-50 flex items-center justify-between gap-4">
                <div>
                    <div class="font-semibold text-gray-900 text-sm"><span class="font-mono text-emerald-700">{{ $p->ma_phieu_code }}</span> - {{ $p->tieu_de }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ $p->ngay_tao?->format('d/m/Y H:i') }} @if ($p->donDatSan) | Đơn {{ $p->donDatSan->ma_don_code }} @endif</div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">{{ $p->trang_thai }}</span>
            </a>
        @empty
            <div class="px-5 py-8 text-center text-sm text-gray-500">Bạn chưa có phiếu hỗ trợ nào.</div>
        @endforelse
    </div>
    <div>{{ $danhSachPhieu->links() }}</div>
</div>
@endsection
