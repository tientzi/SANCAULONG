@extends('layouts.khach')

@section('tieu-de', 'Tài Khoản Của Tôi')

@section('noi-dung')
@php $hoSo = $user->hoSoKhachHang; @endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Tài khoản của tôi</h1>
        @if ($user->so_dien_thoai)
            <p class="text-sm text-gray-500 mt-1">Số điện thoại đăng nhập: <strong class="font-mono">{{ $user->so_dien_thoai }}</strong> (không đổi được; liên hệ sân nếu cần đổi).</p>
        @else
            <p class="text-sm text-amber-700 mt-1">Bạn đăng nhập bằng Google và chưa bổ sung số điện thoại. Bạn có thể thêm số điện thoại bên dưới để sân dễ liên hệ và tích điểm tại quầy.</p>
        @endif
    </div>

    @include('partials.thong-bao')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <form method="POST" action="{{ route('tai-khoan.thong-tin') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                @method('PUT')
                <h2 class="sm:col-span-2 font-semibold text-gray-800">Thông tin cá nhân</h2>
                <div>
                    <label for="ho_ten" class="block text-xs font-semibold text-gray-600 mb-1">Họ tên</label>
                    <input id="ho_ten" name="ho_ten" required maxlength="150" value="{{ old('ho_ten', $user->ho_ten) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label for="email" class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
                    <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email', $user->email) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                @if (empty($user->so_dien_thoai))
                    <div class="sm:col-span-2">
                        <label for="so_dien_thoai" class="block text-xs font-semibold text-gray-600 mb-1">Số điện thoại (tùy chọn)</label>
                        <input id="so_dien_thoai" name="so_dien_thoai" type="tel" inputmode="numeric" maxlength="11" pattern="0[0-9]{9,10}" data-format="phone" data-format-msg="Số điện thoại phải gồm 10–11 chữ số và bắt đầu bằng số 0." value="{{ old('so_dien_thoai') }}" placeholder="VD: 0912345678" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                @endif
                @if ($user->isCustomer())
                    <div>
                        <label for="ngay_sinh" class="block text-xs font-semibold text-gray-600 mb-1">Ngày sinh</label>
                        <input id="ngay_sinh" name="ngay_sinh" type="date" max="{{ now()->subDay()->toDateString() }}" value="{{ old('ngay_sinh', $hoSo?->ngay_sinh?->toDateString()) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label for="gioi_tinh" class="block text-xs font-semibold text-gray-600 mb-1">Giới tính</label>
                        <select id="gioi_tinh" name="gioi_tinh" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="">-- Không chọn --</option>
                            @foreach (['NAM' => 'Nam', 'NU' => 'Nữ', 'KHAC' => 'Khác'] as $ma => $ten)
                                <option value="{{ $ma }}" @selected(old('gioi_tinh', $hoSo?->gioi_tinh) === $ma)>{{ $ten }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Lưu thông tin</button>
                </div>
            </form>

            <form method="POST" action="{{ route('tai-khoan.mat-khau') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
                @csrf
                @method('PUT')
                <h2 class="sm:col-span-3 font-semibold text-gray-800">Đổi mật khẩu</h2>
                <div>
                    <label for="mat_khau_hien_tai" class="block text-xs font-semibold text-gray-600 mb-1">Mật khẩu hiện tại</label>
                    <input id="mat_khau_hien_tai" name="mat_khau_hien_tai" type="password" required autocomplete="current-password" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label for="mat_khau" class="block text-xs font-semibold text-gray-600 mb-1">Mật khẩu mới (≥ 8 ký tự)</label>
                    <input id="mat_khau" name="mat_khau" type="password" required minlength="8" autocomplete="new-password" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label for="mat_khau_confirmation" class="block text-xs font-semibold text-gray-600 mb-1">Nhập lại mật khẩu mới</label>
                    <input id="mat_khau_confirmation" name="mat_khau_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Đổi mật khẩu</button>
                </div>
            </form>
        </div>

        <div class="space-y-6">
            @if ($user->isCustomer())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h2 class="font-semibold text-gray-800 mb-2">Gói thành viên</h2>
                    @if ($goiThanhVien)
                        <p class="text-sm text-gray-700"><strong>{{ $goiThanhVien->goiThanhVien?->ten_goi }}</strong></p>
                        <p class="text-sm text-gray-500">Hiệu lực đến {{ $goiThanhVien->den_ngay->format('d/m/Y') }} — được giá thành viên khi đặt sân trong thời gian này.</p>
                    @else
                        <p class="text-sm text-gray-500">Bạn chưa có gói thành viên đang hiệu lực.</p>
                    @endif
                </div>

                @if ($lichCoDinh->isNotEmpty())
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                        <h2 class="font-semibold text-gray-800 mb-2">Lịch cố định hàng tuần</h2>
                        @foreach ($lichCoDinh as $lich)
                            <div class="text-sm text-gray-700 py-1">
                                <strong>{{ $lich->san?->ten_san }}</strong> · {{ $lich->san?->coSo?->ten_co_so }}<br>
                                {{ $lich->moTaThu() }} · {{ substr($lich->gio_bat_dau, 0, 5) }}–{{ substr($lich->gio_ket_thuc, 0, 5) }}
                                <span class="text-xs text-gray-500">{{ $lich->trang_thai === 'HOAT_DONG' ? '· đã giữ đến '.$lich->den_ngay->format('d/m/Y') : '· chờ đóng tiền tháng đầu' }}</span>
                            </div>
                        @endforeach
                        <p class="text-xs text-gray-500 mt-2">Trước khi hết tháng, đơn tháng sau sẽ xuất hiện trong "Đơn của tôi" — đóng tiền trước hết ngày cuối tháng để giữ sân.</p>
                    </div>
                @endif

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-100 flex justify-between items-center">
                        <h2 class="font-semibold text-gray-800">Lượt chơi sắp tới</h2>
                        <a href="{{ route('don-cua-toi.index') }}" class="text-sm text-emerald-700 hover:underline">Tất cả đơn</a>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($donSapToi as $don)
                            @php $ct = $don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']])->first(); @endphp
                            <a href="{{ route('don-cua-toi.show', $don) }}" class="block px-5 py-3 hover:bg-gray-50">
                                <div class="flex justify-between items-center gap-2">
                                    <span class="font-mono font-semibold text-emerald-700 text-sm">{{ $don->ma_don_code }}</span>
                                    @include('partials.trang-thai-don', ['don' => $don])
                                </div>
                                @if ($ct)
                                    <div class="text-xs text-gray-600 mt-1">{{ $ct->san?->coSo?->ten_co_so }} · {{ $ct->san?->ten_san }} · {{ $ct->ngay_choi->format('d/m/Y') }} {{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</div>
                                @endif
                            </a>
                        @empty
                            <div class="px-5 py-6 text-sm text-gray-500 text-center">Chưa có lượt chơi sắp tới. <a href="{{ route('dat-san.index') }}" class="text-emerald-700 font-medium hover:underline">Đặt sân</a></div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
