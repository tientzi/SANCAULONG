@extends('layouts.quan-tri')

@section('tieu-de', 'Sửa Gói Thành Viên - Quản Trị')

@section('noi-dung')
<div class="max-w-2xl space-y-6">
    <div>
        <a href="{{ route('quan-tri.goi-thanh-vien.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Gói thành viên</a>
        <h2 class="text-2xl font-bold text-gray-800 mt-1">Sửa gói: {{ $goi->ten_goi }}</h2>
        <p class="text-sm text-gray-500 mt-1">Cơ sở: <strong>{{ $goi->coSo?->ten_co_so }}</strong> (không đổi được). Đổi phí chỉ áp cho đăng ký mới; đăng ký cũ giữ mức phí đã chốt.</p>
    </div>


    <form method="POST" action="{{ route('quan-tri.goi-thanh-vien.update', $goi) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
        @csrf
        @method('PUT')
        <div>
            <label for="ma_code" class="block text-xs font-semibold text-gray-600 mb-1">Mã gói</label>
            <input id="ma_code" name="ma_code" required maxlength="30" value="{{ old('ma_code', $goi->ma_code) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase">
        </div>
        <div>
            <label for="ten_goi" class="block text-xs font-semibold text-gray-600 mb-1">Tên gói</label>
            <input id="ten_goi" name="ten_goi" required maxlength="150" value="{{ old('ten_goi', $goi->ten_goi) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div>
            <label for="phi_hang_thang" class="block text-xs font-semibold text-gray-600 mb-1">Phí / tháng (đ)</label>
            <input id="phi_hang_thang" name="phi_hang_thang" required inputmode="numeric" value="{{ old('phi_hang_thang', (int) $goi->phi_hang_thang) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
        </div>
        <div>
            <label for="so_gio_dat_truoc_toi_thieu" class="block text-xs font-semibold text-gray-600 mb-1">Đặt trước tối thiểu (giờ)</label>
            <input id="so_gio_dat_truoc_toi_thieu" name="so_gio_dat_truoc_toi_thieu" type="number" min="0" max="168" required value="{{ old('so_gio_dat_truoc_toi_thieu', $goi->so_gio_dat_truoc_toi_thieu) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div class="sm:col-span-2">
            <label for="mo_ta" class="block text-xs font-semibold text-gray-600 mb-1">Mô tả</label>
            <input id="mo_ta" name="mo_ta" maxlength="1000" value="{{ old('mo_ta', $goi->mo_ta) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-sm cursor-pointer">Lưu</button>
        </div>
    </form>
</div>
@endsection
