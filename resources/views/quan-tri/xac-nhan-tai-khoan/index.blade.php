@extends('layouts.quan-tri')

@section('tieu-de', 'Xác Nhận Tài Khoản - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Xác nhận tài khoản khách</h2>
        <p class="text-sm text-gray-500 mt-1">Thay cho OTP: gọi lại số điện thoại (hoặc gặp khách tại quầy) để chắc đúng chủ số, rồi bấm xác nhận.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('quan-tri.xac-nhan-tai-khoan.index') }}" class="px-4 py-2 rounded-lg text-sm font-medium border {{ $loai === 'cho-kich-hoat' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Chờ kích hoạt ({{ $soChoKichHoat }})
        </a>
        <a href="{{ route('quan-tri.xac-nhan-tai-khoan.index', ['loai' => 'chua-xac-minh']) }}" class="px-4 py-2 rounded-lg text-sm font-medium border {{ $loai === 'chua-xac-minh' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Đang dùng, chưa xác minh SĐT
        </a>
        <form method="GET" action="{{ route('quan-tri.xac-nhan-tai-khoan.index') }}" class="flex gap-2 ml-auto">
            <input type="hidden" name="loai" value="{{ $loai }}">
            <input name="tu_khoa" value="{{ request('tu_khoa') }}" placeholder="SĐT hoặc tên" aria-label="Tìm theo số điện thoại hoặc tên" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Tìm</button>
        </form>
    </div>

    <p class="text-xs text-gray-500">
        @if ($loai === 'cho-kich-hoat')
            Số điện thoại đã từng được nhân viên tạo tại quầy (có lịch sử đơn), sau đó có người đăng ký bằng số này. Chưa xác nhận thì người đăng ký chưa đăng nhập được.
        @else
            Tài khoản đăng ký mới, đang đặt sân online được bình thường; xác minh để biết số điện thoại là thật.
        @endif
    </p>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-5 py-3">Khách</th>
                    <th class="px-5 py-3">Số điện thoại</th>
                    <th class="px-5 py-3">Email đăng ký</th>
                    <th class="px-5 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($danhSach as $nd)
                    <tr>
                        <td class="px-5 py-3 font-medium text-gray-900">{{ $nd->ho_ten }}</td>
                        <td class="px-5 py-3 font-mono">{{ $nd->so_dien_thoai }}</td>
                        <td class="px-5 py-3">{{ $nd->email }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                            <form method="POST" action="{{ route('quan-tri.xac-nhan-tai-khoan.xac-nhan', $nd) }}" class="inline" data-confirm="Xác nhận đã gọi điện kiểm tra và đúng chủ số điện thoại {{ $nd->so_dien_thoai }}?" data-confirm-title="Xác nhận tài khoản" data-confirm-btn="Xác nhận hợp lệ" data-confirm-variant="primary">
                                @csrf
                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer">Xác nhận</button>
                            </form>
                            @if ($loai === 'cho-kich-hoat')
                                <form method="POST" action="{{ route('quan-tri.xac-nhan-tai-khoan.tu-choi', $nd) }}" class="inline" data-confirm="Bạn chắc chắn muốn từ chối yêu cầu xác nhận tài khoản này?" data-confirm-title="Xác nhận từ chối" data-confirm-btn="Từ chối" data-confirm-variant="danger">
                                    @csrf
                                    <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer">Từ chối</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">Không có tài khoản nào cần xử lý.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($danhSach->hasPages())
            <div class="px-5 py-4 border-t border-gray-200">{{ $danhSach->links() }}</div>
        @endif
    </div>
</div>
@endsection
