@extends('layouts.khach')

@section('tieu-de', 'Phiếu hỗ trợ '.$phieu->ma_phieu_code)

@section('noi-dung')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <a href="{{ route('ho-tro.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Danh sách phiếu hỗ trợ</a>
        <h1 class="text-xl font-bold text-gray-800 mt-1"><span class="font-mono text-emerald-700">{{ $phieu->ma_phieu_code }}</span> — {{ $phieu->tieu_de }}</h1>
        <p class="text-xs text-gray-500 mt-0.5">Trạng thái: <strong>{{ $phieu->trang_thai }}</strong> @if ($phieu->donDatSan) | Đơn {{ $phieu->donDatSan->ma_don_code }} @endif</p>
    </div>

    @include('partials.thong-bao')

    <div class="space-y-3">
        @foreach ($phieu->tinNhans as $tn)
            <div class="rounded-xl p-4 border {{ $tn->la_nhan_vien ? 'bg-emerald-50 border-emerald-200 ml-6' : 'bg-white border-gray-200 mr-6' }}">
                <div class="flex justify-between text-xs text-gray-500 mb-1">
                    <strong>{{ $tn->nguoiGui?->ho_ten }} {{ $tn->la_nhan_vien ? '(Nhân viên sân)' : '(Bạn)' }}</strong>
                    <span>{{ $tn->ngay_tao?->format('d/m/Y H:i') }}</span>
                </div>
                <p class="text-sm text-gray-800 whitespace-pre-line">{{ $tn->noi_dung }}</p>
            </div>
        @endforeach
    </div>

    @if ($phieu->trang_thai !== 'DONG')
        <form method="POST" action="{{ route('ho-tro.tra-loi', $phieu) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 space-y-3">
            @csrf
            <textarea name="noi_dung" required rows="3" placeholder="Nhập phản hồi của bạn..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea>
            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Gửi tin nhắn</button>
        </form>
    @endif
</div>
@endsection
