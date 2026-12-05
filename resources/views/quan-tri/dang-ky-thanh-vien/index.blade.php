@extends('layouts.quan-tri')

@section('tieu-de', 'Đăng Ký Thành Viên - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $tenTrangThai = ['CHO_THANH_TOAN' => 'Chờ thanh toán', 'HOAT_DONG' => 'Đang hiệu lực', 'HET_HAN' => 'Hết hạn', 'DA_HUY' => 'Đã hủy', 'TAT_CA' => 'Tất cả'];
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Đăng ký thành viên</h2>
            <p class="text-sm text-gray-500 mt-1">Gói chỉ kích hoạt khi bấm "Đã thu phí" sau khi nhận đủ tiền. Gói mới nối tiếp gói cũ còn hạn ở cùng cơ sở.</p>
        </div>
        <a href="{{ route('quan-tri.goi-thanh-vien.index') }}" class="inline-flex justify-center bg-white border border-gray-300 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-medium">Quản lý gói &rarr;</a>
    </div>


    @if ($danhSachGoi->isNotEmpty())
        <form method="POST" action="{{ route('quan-tri.dang-ky-thanh-vien.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            @csrf
            <div>
                <label for="so_dien_thoai" class="block text-xs font-semibold text-gray-600 mb-1">SĐT khách</label>
                <input id="so_dien_thoai" name="so_dien_thoai" required inputmode="tel" value="{{ old('so_dien_thoai') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
            </div>
            <div>
                <label for="ho_ten" class="block text-xs font-semibold text-gray-600 mb-1">Họ tên (nếu khách mới)</label>
                <input id="ho_ten" name="ho_ten" maxlength="150" value="{{ old('ho_ten') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label for="ma_goi" class="block text-xs font-semibold text-gray-600 mb-1">Gói</label>
                <select id="ma_goi" name="ma_goi" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachGoi as $goi)
                        <option value="{{ $goi->ma_goi }}" @selected((string) old('ma_goi') === (string) $goi->ma_goi)>{{ $goi->coSo?->ten_co_so }} — {{ $goi->ten_goi }} ({{ $tien($goi->phi_hang_thang) }}/tháng)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="so_thang" class="block text-xs font-semibold text-gray-600 mb-1">Số tháng</label>
                <select id="so_thang" name="so_thang" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ([1, 3, 6, 12] as $n)
                        <option value="{{ $n }}" @selected((int) old('so_thang', 1) === $n)>{{ $n }} tháng</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-sm cursor-pointer">Đăng ký</button>
        </form>
    @endif

    <form method="GET" action="{{ route('quan-tri.dang-ky-thanh-vien.index') }}" class="flex flex-wrap gap-2 items-center">
        <select name="trang_thai" aria-label="Trạng thái" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
            @foreach ($tenTrangThai as $ma => $ten)
                <option value="{{ $ma }}" @selected($trangThai === $ma)>{{ $ten }}</option>
            @endforeach
        </select>
        <input name="tu_khoa" value="{{ request('tu_khoa') }}" placeholder="SĐT hoặc tên" aria-label="Tìm khách" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Lọc</button>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-5 py-3">Khách</th>
                    <th class="px-5 py-3">Gói</th>
                    <th class="px-5 py-3">Thời hạn</th>
                    <th class="px-5 py-3 text-right">Phí</th>
                    <th class="px-5 py-3">Trạng thái</th>
                    <th class="px-5 py-3 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachDangKy as $dk)
                    <tr>
                        <td class="px-5 py-3">{{ $dk->khachHang?->ho_ten }}<div class="text-xs text-gray-500 font-mono">{{ $dk->khachHang?->so_dien_thoai }}</div></td>
                        <td class="px-5 py-3">{{ $dk->goiThanhVien?->ten_goi }}<div class="text-xs text-gray-500">{{ $dk->goiThanhVien?->coSo?->ten_co_so }}</div></td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            {{ $dk->soThang() }} tháng
                            @if ($dk->trang_thai !== 'CHO_THANH_TOAN')
                                <div class="text-xs text-gray-500">{{ $dk->tu_ngay->format('d/m/Y') }} → {{ $dk->den_ngay->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">{{ $tien($dk->muc_phi_da_chot) }}</td>
                        <td class="px-5 py-3">{{ $tenTrangThai[$dk->trang_thai] ?? $dk->trang_thai }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            @if ($dk->trang_thai === 'CHO_THANH_TOAN')
                                <form method="POST" action="{{ route('quan-tri.dang-ky-thanh-vien.xac-nhan', $dk) }}" class="inline-flex gap-1 items-center" data-confirm="Xác nhận đã nhận đủ {{ $tien($dk->muc_phi_da_chot) }} phí thành viên?" data-confirm-title="Xác nhận thu phí thành viên" data-confirm-btn="Đã nhận đủ tiền" data-confirm-variant="primary">
                                    @csrf
                                    <select name="phuong_thuc" aria-label="Phương thức" class="px-2 py-1 border border-gray-300 rounded text-xs bg-white">
                                        <option value="TIEN_MAT">Tiền mặt</option>
                                        <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                                    </select>
                                    <input name="ma_giao_dich" maxlength="100" placeholder="Mã GD" aria-label="Mã giao dịch" class="w-20 px-2 py-1 border border-gray-300 rounded text-xs font-mono">
                                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer">Đã thu phí</button>
                                </form>
                                <form method="POST" action="{{ route('quan-tri.dang-ky-thanh-vien.huy', $dk) }}" class="inline" data-confirm="Bạn chắc chắn muốn hủy yêu cầu đăng ký thành viên này?" data-confirm-title="Xác nhận hủy đăng ký" data-confirm-btn="Hủy đăng ký" data-confirm-variant="danger">
                                    @csrf
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-semibold ml-2 cursor-pointer">Hủy</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-gray-500">Không có đăng ký nào.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($danhSachDangKy->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">{{ $danhSachDangKy->links() }}</div>
        @endif
    </div>
</div>
@endsection
