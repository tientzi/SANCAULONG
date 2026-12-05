@extends('layouts.quan-tri')

@section('tieu-de', 'Nhật Ký Kiểm Toán - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Nhật ký kiểm toán (Audit Log)</h2>
        <p class="text-sm text-gray-500 mt-1">Theo dõi toàn bộ thao tác tiền, đổi lịch, hủy đơn, kho hàng, ca tiền mặt, bảng giá và phân quyền.</p>
    </div>

    <form method="GET" action="{{ route('quan-tri.nhat-ky.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Từ khóa</label>
            <input type="text" name="tu_khoa" value="{{ request('tu_khoa') }}" placeholder="Nội dung / người làm..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Hành động</label>
            <select name="hanh_dong" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="">Tất cả</option>
                @foreach ($danhSachHanhDong as $hd)
                    <option value="{{ $hd }}" @selected(request('hanh_dong') === $hd)>{{ $hd }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Cơ sở</label>
            <select name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option value="">Tất cả</option>
                @foreach ($danhSachCoSo as $cs)
                    <option value="{{ $cs->ma_co_so }}" @selected((int) request('ma_co_so') === (int) $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Từ ngày</label>
            <input type="date" name="tu_ngay" value="{{ request('tu_ngay') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Đến ngày</label>
            <input type="date" name="den_ngay" value="{{ request('den_ngay') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-medium cursor-pointer">Lọc</button>
            <a href="{{ route('quan-tri.nhat-ky.index') }}" class="px-3 py-2 border border-gray-200 rounded-lg text-sm text-gray-600">Xóa</a>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left">Thời gian</th>
                    <th class="px-4 py-3 text-left">Người thực hiện</th>
                    <th class="px-4 py-3 text-left">Hành động</th>
                    <th class="px-4 py-3 text-left">Mô tả chi tiết</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachNhatKy as $nk)
                    <tr class="hover:bg-gray-50 align-top">
                        <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">
                            {{ $nk->ngay_tao?->format('d/m/Y H:i:s') }}
                            @if ($nk->dia_chi_ip)<div class="font-mono text-[10px]">{{ $nk->dia_chi_ip }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                            <div class="font-semibold text-gray-800">{{ $nk->nguoiThucHien?->ho_ten ?? 'Hệ thống' }}</div>
                            @if ($nk->coSo)<div class="text-gray-500">{{ $nk->coSo->ten_co_so }}</div>@endif
                        </td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px]">{{ $nk->hanh_dong }}</span></td>
                        <td class="px-4 py-3 text-gray-800">
                            <div>{{ $nk->mo_ta }}</div>
                            @if ($nk->du_lieu_cu || $nk->du_lieu_moi)
                                <details class="mt-1 text-xs text-gray-500">
                                    <summary class="cursor-pointer text-emerald-700 font-medium">Xem dữ liệu cũ / mới</summary>
                                    <pre class="mt-1 p-2 bg-gray-50 rounded overflow-x-auto text-[11px]">{{ json_encode(['cu' => $nk->du_lieu_cu, 'moi' => $nk->du_lieu_moi], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Chưa có bản ghi nhật ký nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $danhSachNhatKy->links() }}</div>
</div>
@endsection
