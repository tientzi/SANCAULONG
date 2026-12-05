@extends('layouts.quan-tri')

@section('tieu-de', 'Sao Lưu & Khôi Phục CSDL - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Sao lưu & Khôi phục CSDL mã hóa</h2>
            <p class="text-sm text-gray-500 mt-1">Dành riêng cho Quản trị viên (ADMIN). Tệp sao lưu được nén Gzip và mã hóa AES-256 trước khi lưu trữ.</p>
        </div>
        <form method="POST" action="{{ route('quan-tri.sao-luu.tao') }}">
            @csrf
            <button type="submit" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">
                + Tạo bản sao lưu ngay
            </button>
        </form>
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-900">
        <strong>Cảnh báo:</strong> Khôi phục CSDL sẽ ghi đè toàn bộ dữ liệu hiện tại. Hệ thống bắt buộc xác nhận mật khẩu Admin, gõ <code>KHOI PHUC</code> và tự động tạo một bản sao lưu an toàn trước khi khôi phục.
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left">Tên tệp sao lưu mã hóa</th>
                    <th class="px-4 py-3 text-right">Kích thước</th>
                    <th class="px-4 py-3 text-left">Thời điểm tạo</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSach as $item)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-800">{{ $item['ten_file'] }}</td>
                        <td class="px-4 py-3 text-right text-xs text-gray-600">{{ number_format($item['kich_thuoc'] / 1024, 1) }} KB</td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ date('H:i:s d/m/Y', $item['ngay_tao']) }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('quan-tri.sao-luu.tai-ve', $item['ten_file']) }}" class="inline-flex px-2.5 py-1 rounded border border-gray-200 hover:bg-gray-100 text-xs font-medium text-gray-700">Tải về</a>
                            <details class="inline-block text-left">
                                <summary class="inline-flex px-2.5 py-1 rounded bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium cursor-pointer">Khôi phục</summary>
                                <form method="POST" action="{{ route('quan-tri.sao-luu.khoi-phuc', $item['ten_file']) }}" class="mt-2 p-3 bg-rose-50 border border-rose-200 rounded-lg space-y-2 w-72">
                                    @csrf
                                    <input type="password" name="mat_khau_admin" required placeholder="Mật khẩu Admin" class="w-full px-2.5 py-1.5 border rounded text-xs bg-white">
                                    <input type="text" name="chuoi_xac_nhan" required placeholder='Gõ chính xác: KHOI PHUC' class="w-full px-2.5 py-1.5 border rounded text-xs font-mono bg-white">
                                    <button type="submit" class="w-full py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded text-xs font-semibold cursor-pointer">Xác nhận khôi phục</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('quan-tri.sao-luu.xoa', $item['ten_file']) }}" class="inline" data-confirm="Bạn chắc chắn muốn xóa vĩnh viễn tệp sao lưu '{{ $item['ten_file'] }}'? Thao tác không thể hoàn tác." data-confirm-title="Xác nhận xóa tệp sao lưu" data-confirm-btn="Xóa vĩnh viễn" data-confirm-variant="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex px-2.5 py-1 rounded bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium cursor-pointer">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Chưa có tệp sao lưu nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
