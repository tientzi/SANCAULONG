@extends('layouts.quan-tri')

@section('tieu-de', 'Dịch Vụ Đi Kèm Sân - Quản Trị')

@section('noi-dung')
@php
    $coQuyenSua = Auth::user()->isAdmin() || Auth::user()->isOwner();
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Dịch vụ đi kèm sân</h2>
        <p class="text-sm text-gray-500 mt-1">Thuê vợt, thuê đèn, dụng cụ đi kèm theo cơ sở (không quản lý tồn kho). Tiền dịch vụ tách riêng, không áp mã giảm giá tiền sân.</p>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
            @foreach ($errors->all() as $loi)
                <div>{{ $loi }}</div>
            @endforeach
        </div>
    @endif

    @if ($coQuyenSua && $danhSachCoSo->isNotEmpty())
        <form method="POST" action="{{ route('quan-tri.dich-vu.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            @csrf
            <h3 class="font-semibold text-gray-800">Thêm dịch vụ mới</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở *</label>
                    <select name="ma_co_so" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        @foreach ($danhSachCoSo as $cs)
                            <option value="{{ $cs->ma_co_so }}" @selected((int) old('ma_co_so') === (int) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tên dịch vụ *</label>
                    <input type="text" name="ten_dich_vu" required value="{{ old('ten_dich_vu') }}" placeholder="VD: Thuê vợt cầu lông" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Đơn vị *</label>
                    <input type="text" name="don_vi" required value="{{ old('don_vi', 'lượt') }}" placeholder="lượt / giờ / cây" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Đơn giá (đ) *</label>
                    <input type="number" name="don_gia" required min="0" step="1000" value="{{ old('don_gia', 20000) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cách tính *</label>
                    <select name="cach_tinh" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="THEO_LAN" @selected(old('cach_tinh') === 'THEO_LAN')>Theo lần / lượt</option>
                        <option value="THEO_GIO" @selected(old('cach_tinh') === 'THEO_GIO')>Theo giờ</option>
                    </select>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="text" name="mo_ta" value="{{ old('mo_ta') }}" maxlength="500" placeholder="Mô tả ngắn (tùy chọn)..." class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">
                    + Thêm dịch vụ
                </button>
            </div>
        </form>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left">Dịch vụ</th>
                    <th class="px-4 py-3 text-left">Cơ sở</th>
                    <th class="px-4 py-3 text-left">Cách tính</th>
                    <th class="px-4 py-3 text-right">Đơn giá</th>
                    <th class="px-4 py-3 text-left">Trạng thái</th>
                    @if ($coQuyenSua)
                        <th class="px-4 py-3 text-right">Thao tác</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachDichVu as $dv)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $dv->ten_dich_vu }}</div>
                            @if ($dv->mo_ta)
                                <div class="text-xs text-gray-500">{{ $dv->mo_ta }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700">{{ $dv->coSo?->ten_co_so }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $dv->cach_tinh === 'THEO_GIO' ? 'Theo giờ' : 'Theo lần' }} ({{ $dv->don_vi }})</td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ $tien($dv->don_gia) }}</td>
                        <td class="px-4 py-3">
                            @if ($dv->dang_hoat_dong)
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Đang mở</span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Tạm ngừng</span>
                            @endif
                        </td>
                        @if ($coQuyenSua)
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('quan-tri.dich-vu.edit', $dv) }}" class="inline-flex px-2.5 py-1 rounded-md border border-gray-200 hover:bg-gray-100 text-xs font-medium text-gray-700">Sửa</a>
                                <form method="POST" action="{{ route('quan-tri.dich-vu.doi-trang-thai', $dv) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex px-2.5 py-1 rounded-md text-xs font-medium cursor-pointer {{ $dv->dang_hoat_dong ? 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }}">
                                        {{ $dv->dang_hoat_dong ? 'Tạm ngừng' : 'Mở lại' }}
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $coQuyenSua ? 6 : 5 }}" class="px-4 py-8 text-center text-gray-500">Chưa có dịch vụ nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $danhSachDichVu->links() }}</div>
</div>
@endsection
