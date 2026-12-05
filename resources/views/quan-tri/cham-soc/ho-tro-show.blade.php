@extends('layouts.quan-tri')

@section('tieu-de', 'Xử lý phiếu '.$phieu->ma_phieu_code.' - Quản Trị')

@section('noi-dung')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('quan-tri.ho-tro.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Danh sách phiếu hỗ trợ</a>
        <h2 class="text-xl font-bold text-gray-800 mt-1"><span class="font-mono text-emerald-700">{{ $phieu->ma_phieu_code }}</span> — {{ $phieu->tieu_de }}</h2>
        <p class="text-xs text-gray-500 mt-0.5">Khách: <strong>{{ $phieu->khachHang?->ho_ten }}</strong> ({{ $phieu->khachHang?->so_dien_thoai }}) | Trạng thái: <strong>{{ $phieu->trang_thai }}</strong></p>
    </div>

    <div class="space-y-3">
        @foreach ($phieu->tinNhans as $tn)
            <div class="rounded-xl p-4 border {{ $tn->la_nhan_vien ? 'bg-emerald-50 border-emerald-200 ml-6' : 'bg-white border-gray-200 mr-6' }}">
                <div class="flex justify-between text-xs text-gray-500 mb-1">
                    <strong>{{ $tn->nguoiGui?->ho_ten }} {{ $tn->la_nhan_vien ? '(Quản trị)' : '(Khách hàng)' }}</strong>
                    <span>{{ $tn->ngay_tao?->format('d/m/Y H:i') }}</span>
                </div>
                <p class="text-sm text-gray-800 whitespace-pre-line">{{ $tn->noi_dung }}</p>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('quan-tri.ho-tro.tra-loi', $phieu) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
        @csrf
        <textarea name="noi_dung" required rows="3" placeholder="Nhập phản hồi gửi khách hàng..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea>
        <div class="flex items-center justify-between gap-3">
            <select name="trang_thai" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="DANG_XU_LY" @selected($phieu->trang_thai === 'DANG_XU_LY')>Đang xử lý</option>
                <option value="DA_GIAI_QUYET" @selected($phieu->trang_thai === 'DA_GIAI_QUYET')>Đã giải quyết</option>
                <option value="DONG" @selected($phieu->trang_thai === 'DONG')>Đóng phiếu</option>
            </select>
            <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Gửi phản hồi</button>
        </div>
    </form>
</div>
@endsection
