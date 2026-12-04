@extends('layouts.quan-tri')

@section('tieu-de', 'Đánh Giá Sân - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Đánh giá của khách hàng</h2>
        <p class="text-sm text-gray-500 mt-1">Xem đánh giá sau buổi chơi, phản hồi cho khách hoặc ẩn đánh giá vi phạm.</p>
    </div>

    <div class="space-y-4">
        @forelse ($danhSach as $dg)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3 {{ $dg->bi_an ? 'opacity-60' : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <strong class="text-gray-900">{{ $dg->khachHang?->ho_ten }}</strong>
                        <span class="text-xs text-gray-500">· {{ $dg->coSo?->ten_co_so }} · Đơn {{ $dg->donDatSan?->ma_don_code }}</span>
                        <div class="text-amber-500 font-bold text-sm mt-0.5">{{ str_repeat('★', $dg->so_sao) }}{{ str_repeat('☆', 5 - $dg->so_sao) }} ({{ $dg->so_sao }}/5)</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400">{{ $dg->ngay_tao?->format('H:i d/m/Y') }}</span>
                        <form method="POST" action="{{ route('quan-tri.danh-gia.an-hien', $dg) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded border text-xs cursor-pointer {{ $dg->bi_an ? 'border-emerald-200 text-emerald-700' : 'border-gray-200 text-gray-600' }}">
                                {{ $dg->bi_an ? 'Hiện lại' : 'Ẩn' }}
                            </button>
                        </form>
                    </div>
                </div>
                @if ($dg->nhan_xet)
                    <p class="text-sm text-gray-700">{{ $dg->nhan_xet }}</p>
                @endif
                @if (! empty($dg->hinh_anhs))
                    <div class="flex flex-wrap gap-2">
                        @foreach ($dg->hinh_anhs as $anh)
                            <img src="{{ asset('storage/'.$anh) }}" alt="Ảnh đánh giá" class="w-20 h-20 object-cover rounded-lg border border-gray-200">
                        @endforeach
                    </div>
                @endif
                @if ($dg->phan_hoi)
                    <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-xs text-emerald-900">
                        <strong>Phản hồi của cơ sở</strong> ({{ $dg->nguoiPhanHoi?->ho_ten }}, {{ $dg->phan_hoi_luc?->format('H:i d/m/Y') }}): {{ $dg->phan_hoi }}
                    </div>
                @endif
                <form method="POST" action="{{ route('quan-tri.danh-gia.phan-hoi', $dg) }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="phan_hoi" required value="{{ old('phan_hoi', $dg->phan_hoi) }}" placeholder="Nhập phản hồi của cơ sở..." class="flex-1 px-3 py-1.5 border border-gray-300 rounded-lg text-sm">
                    <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold cursor-pointer">Phản hồi</button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-sm text-gray-500">Chưa có đánh giá nào.</div>
        @endforelse
    </div>

    <div>{{ $danhSach->links() }}</div>
</div>
@endsection
