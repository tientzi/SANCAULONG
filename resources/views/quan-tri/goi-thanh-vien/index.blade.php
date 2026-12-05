@extends('layouts.quan-tri')

@section('tieu-de', 'Gói Thành Viên - Quản Trị')

@section('noi-dung')
@php
    $coTheSua = Auth::user()->isAdmin() || Auth::user()->isOwner();
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Gói thành viên</h2>
            <p class="text-sm text-gray-500 mt-1">Mỗi cơ sở có gói riêng. Thành viên được giá THANH_VIEN (theo bảng giá) ở đúng cơ sở của gói, khi đặt trước giờ chơi đủ số giờ quy định.</p>
        </div>
        <a href="{{ route('quan-tri.dang-ky-thanh-vien.index') }}" class="inline-flex justify-center bg-white border border-gray-300 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-medium">Đăng ký thành viên &rarr;</a>
    </div>


    @if ($coTheSua && $danhSachCoSo->isNotEmpty())
        <form method="POST" action="{{ route('quan-tri.goi-thanh-vien.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-4 items-end">
            @csrf
            <div>
                <label for="ma_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở</label>
                <select id="ma_co_so" name="ma_co_so" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected((string) old('ma_co_so') === (string) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ma_code" class="block text-xs font-semibold text-gray-600 mb-1">Mã gói</label>
                <input id="ma_code" name="ma_code" required maxlength="30" value="{{ old('ma_code') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase" placeholder="VD: TV_THANG">
            </div>
            <div class="xl:col-span-2">
                <label for="ten_goi" class="block text-xs font-semibold text-gray-600 mb-1">Tên gói</label>
                <input id="ten_goi" name="ten_goi" required maxlength="150" value="{{ old('ten_goi') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label for="phi_hang_thang" class="block text-xs font-semibold text-gray-600 mb-1">Phí / tháng (đ)</label>
                <input id="phi_hang_thang" name="phi_hang_thang" required inputmode="numeric" value="{{ old('phi_hang_thang') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
            </div>
            <div>
                <label for="so_gio_dat_truoc_toi_thieu" class="block text-xs font-semibold text-gray-600 mb-1">Đặt trước tối thiểu (giờ)</label>
                <input id="so_gio_dat_truoc_toi_thieu" name="so_gio_dat_truoc_toi_thieu" type="number" min="0" max="168" required value="{{ old('so_gio_dat_truoc_toi_thieu', 8) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="md:col-span-2 xl:col-span-5">
                <label for="mo_ta" class="block text-xs font-semibold text-gray-600 mb-1">Mô tả</label>
                <input id="mo_ta" name="mo_ta" maxlength="1000" value="{{ old('mo_ta') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-sm cursor-pointer">Tạo gói</button>
        </form>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-5 py-3">Gói</th>
                    <th class="px-5 py-3">Cơ sở</th>
                    <th class="px-5 py-3 text-right">Phí / tháng</th>
                    <th class="px-5 py-3 text-center">Đặt trước</th>
                    <th class="px-5 py-3 text-center">Đang hiệu lực</th>
                    <th class="px-5 py-3 text-center">Nhận đăng ký</th>
                    <th class="px-5 py-3 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachGoi as $goi)
                    <tr class="{{ $goi->dang_hoat_dong ? '' : 'opacity-60' }}">
                        <td class="px-5 py-3"><div class="font-semibold text-gray-900">{{ $goi->ten_goi }}</div><div class="text-xs font-mono text-gray-500">{{ $goi->ma_code }}</div></td>
                        <td class="px-5 py-3">{{ $goi->coSo?->ten_co_so }}</td>
                        <td class="px-5 py-3 text-right">{{ $tien($goi->phi_hang_thang) }}</td>
                        <td class="px-5 py-3 text-center">{{ $goi->so_gio_dat_truoc_toi_thieu }} giờ</td>
                        <td class="px-5 py-3 text-center">{{ $goi->so_dang_hoat_dong }}</td>
                        <td class="px-5 py-3 text-center">{{ $goi->dang_hoat_dong ? 'Có' : 'Tạm ngừng' }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                            @if ($coTheSua)
                                <a href="{{ route('quan-tri.goi-thanh-vien.edit', $goi) }}" class="text-emerald-700 hover:underline text-sm font-medium">Sửa</a>
                                <form method="POST" action="{{ route('quan-tri.goi-thanh-vien.doi-trang-thai', $goi) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-gray-600 hover:text-gray-900 text-sm font-medium cursor-pointer">{{ $goi->dang_hoat_dong ? 'Ngừng nhận' : 'Mở lại' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-gray-500">Chưa có gói thành viên nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
