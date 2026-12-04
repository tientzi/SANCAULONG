@extends('layouts.quan-tri')

@section('tieu-de', 'Phiếu Hỗ Trợ - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Phiếu hỗ trợ khách hàng</h2>
            <p class="text-sm text-gray-500 mt-1">Tiếp nhận, trao đổi và cập nhật trạng thái xử lý yêu cầu từ khách hàng.</p>
        </div>
        <div class="flex gap-2 text-xs">
            @foreach (['' => 'Tất cả', 'MOI' => 'Mới', 'DANG_XU_LY' => 'Đang xử lý', 'DA_GIAI_QUYET' => 'Đã giải quyết', 'DONG' => 'Đóng'] as $ma => $ten)
                <a href="{{ route('quan-tri.ho-tro.index', $ma ? ['trang_thai' => $ma] : []) }}" class="px-3 py-1.5 rounded-lg border font-medium {{ request('trang_thai', '') === $ma ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-200' }}">{{ $ten }}</a>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Mã phiếu</th>
                    <th class="px-4 py-3 text-left">Khách hàng</th>
                    <th class="px-4 py-3 text-left">Tiêu đề</th>
                    <th class="px-4 py-3 text-left">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSachPhieu as $p)
                    <tr data-row-href="{{ route('quan-tri.ho-tro.show', $p) }}" class="hover:bg-emerald-50/40 cursor-pointer transition">
                        <td class="px-4 py-3 font-mono font-semibold">{{ $p->ma_phieu_code }}</td>
                        <td class="px-4 py-3">{{ $p->khachHang?->ho_ten }} <div class="text-xs text-gray-500">{{ $p->khachHang?->so_dien_thoai }}</div></td>
                        <td class="px-4 py-3">{{ $p->tieu_de }} @if ($p->donDatSan) <span class="text-xs font-mono text-emerald-700">({{ $p->donDatSan->ma_don_code }})</span> @endif</td>
                        <td class="px-4 py-3 text-xs font-semibold">{{ $p->trang_thai }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('quan-tri.ho-tro.show', $p) }}" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">Xử lý</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Không có phiếu hỗ trợ nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $danhSachPhieu->links() }}</div>
</div>
@endsection
