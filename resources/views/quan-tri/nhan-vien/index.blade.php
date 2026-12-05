@extends('layouts.quan-tri')

@section('tieu-de', 'Quản lý Nhân viên - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Quản lý nhân viên</h2>
            <p class="text-sm text-gray-500 mt-1">Tạo tài khoản nhân viên, gán cơ sở làm việc, khóa/mở khóa và đặt lại mật khẩu.</p>
        </div>

        <a href="{{ route('quan-tri.nhan-vien.create') }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm shadow-sm transition">
            + Thêm nhân viên
        </a>
    </div>

    <form method="GET" action="{{ route('quan-tri.nhan-vien.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Tìm kiếm</label>
            <input type="text" name="tu_khoa" value="{{ request('tu_khoa') }}" placeholder="Họ tên, SĐT hoặc email..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Cơ sở</label>
            <select name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="">Tất cả cơ sở</option>
                @foreach ($danhSachCoSo as $coSo)
                    <option value="{{ $coSo->ma_co_so }}" @selected((int) request('ma_co_so') === (int) $coSo->ma_co_so)>{{ $coSo->ten_co_so }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Trạng thái</label>
            <select name="trang_thai" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="">Tất cả</option>
                <option value="ACTIVE" @selected(request('trang_thai') === 'ACTIVE')>Đang hoạt động</option>
                <option value="LOCKED" @selected(request('trang_thai') === 'LOCKED')>Đang bị khóa</option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-medium cursor-pointer">Lọc</button>
            <a href="{{ route('quan-tri.nhan-vien.index') }}" class="px-3 py-2 border border-gray-200 hover:bg-gray-50 text-gray-600 rounded-lg text-sm">Đặt lại</a>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left">Nhân viên</th>
                    <th class="px-4 py-3 text-left">Liên hệ</th>
                    <th class="px-4 py-3 text-left">Cơ sở làm việc</th>
                    <th class="px-4 py-3 text-left">Trạng thái</th>
                    <th class="px-4 py-3 text-left">Đăng nhập gần nhất</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachNhanVien as $nv)
                    <tr data-row-href="{{ route('quan-tri.nhan-vien.edit', $nv) }}" class="hover:bg-emerald-50/40 cursor-pointer transition">
                        <td class="px-4 py-3 font-medium text-gray-900">
                            {{ $nv->ho_ten }}
                            <div class="text-[11px] font-normal text-indigo-700">{{ $nv->vaiTro?->ten_vai_tro }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-mono text-gray-800">{{ $nv->so_dien_thoai }}</div>
                            @if ($nv->email)
                                <div class="text-xs text-gray-500">{{ $nv->email }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700 text-xs">
                            @php
                                $dsTenCoSo = $nv->coSoPhuTrachs->pluck('ten_co_so');
                                if ($dsTenCoSo->isEmpty() && $nv->coSo) {
                                    $dsTenCoSo = collect([$nv->coSo->ten_co_so]);
                                }
                            @endphp
                            {{ $dsTenCoSo->isNotEmpty() ? $dsTenCoSo->implode(', ') : 'Chưa gán cơ sở' }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($nv->trang_thai === 'ACTIVE')
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Hoạt động</span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Đã khóa</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $nv->lan_dang_nhap_cuoi?->format('H:i d/m/Y') ?? 'Chưa đăng nhập' }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('quan-tri.nhan-vien.edit', $nv) }}" class="inline-flex px-2.5 py-1 rounded-md border border-gray-200 hover:bg-gray-100 text-xs font-medium text-gray-700">
                                Sửa / Mật khẩu
                            </a>
                            <form method="POST" action="{{ route('quan-tri.nhan-vien.doi-trang-thai', $nv) }}" class="inline" data-confirm="Xác nhận {{ $nv->trang_thai === 'ACTIVE' ? 'khóa' : 'mở khóa' }} tài khoản {{ $nv->ho_ten }}?" data-confirm-title="Xác nhận đổi trạng thái tài khoản" data-confirm-btn="{{ $nv->trang_thai === 'ACTIVE' ? 'Khóa tài khoản' : 'Mở khóa' }}" data-confirm-variant="{{ $nv->trang_thai === 'ACTIVE' ? 'danger' : 'primary' }}">
                                @csrf
                                <button type="submit" class="inline-flex px-2.5 py-1 rounded-md text-xs font-medium cursor-pointer {{ $nv->trang_thai === 'ACTIVE' ? 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }}">
                                    {{ $nv->trang_thai === 'ACTIVE' ? 'Khóa' : 'Mở khóa' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Chưa có nhân viên nào phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $danhSachNhanVien->links() }}
    </div>
</div>
@endsection
