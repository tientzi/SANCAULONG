@extends('layouts.quan-tri')

@section('tieu-de', 'Sửa Dịch Vụ - Quản Trị')

@section('noi-dung')
<div class="max-w-2xl space-y-6">
    <div>
        <a href="{{ route('quan-tri.dich-vu.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Danh sách dịch vụ</a>
        <h2 class="text-2xl font-bold text-gray-800 mt-1">Chỉnh sửa dịch vụ</h2>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
            @foreach ($errors->all() as $loi)
                <div>{{ $loi }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('quan-tri.dich-vu.update', $dichVu) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cơ sở *</label>
            <select name="ma_co_so" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                @foreach ($danhSachCoSo as $cs)
                    <option value="{{ $cs->ma_co_so }}" @selected((int) old('ma_co_so', $dichVu->ma_co_so) === (int) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tên dịch vụ *</label>
            <input type="text" name="ten_dich_vu" required value="{{ old('ten_dich_vu', $dichVu->ten_dich_vu) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Đơn vị *</label>
                <input type="text" name="don_vi" required value="{{ old('don_vi', $dichVu->don_vi) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Đơn giá (đ) *</label>
                <input type="number" name="don_gia" required min="0" step="1000" value="{{ old('don_gia', (int) $dichVu->don_gia) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cách tính *</label>
                <select name="cach_tinh" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="THEO_LAN" @selected(old('cach_tinh', $dichVu->cach_tinh) === 'THEO_LAN')>Theo lần / lượt</option>
                    <option value="THEO_GIO" @selected(old('cach_tinh', $dichVu->cach_tinh) === 'THEO_GIO')>Theo giờ</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Mô tả</label>
            <input type="text" name="mo_ta" value="{{ old('mo_ta', $dichVu->mo_ta) }}" maxlength="500" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Lưu thay đổi</button>
            <a href="{{ route('quan-tri.dich-vu.index') }}" class="px-4 py-2.5 border border-gray-200 hover:bg-gray-50 text-gray-700 rounded-lg text-sm">Quay lại</a>
        </div>
    </form>
</div>
@endsection
