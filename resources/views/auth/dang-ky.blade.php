@extends('layouts.khach')

@section('tieu-de', 'Đăng ký tài khoản - Sân Cầu Lông Ngôi Sao')

@section('noi-dung')
<div class="max-w-lg mx-auto my-12 px-4">
    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-900">Tạo tài khoản thành viên</h2>
            <p class="text-sm text-gray-500 mt-2">Đăng ký để đặt sân nhanh chóng và nhận nhiều ưu đãi</p>
        </div>

        <form action="{{ route('dang-ky.xu-ly') }}" method="POST" class="space-y-4">
            @csrf

            <!-- Họ và tên -->
            <div>
                <label for="ho_ten" class="block text-sm font-medium text-gray-700 mb-1">
                    Họ và tên <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="ho_ten"
                    id="ho_ten"
                    value="{{ old('ho_ten') }}"
                    required
                    placeholder="ví dụ: Nguyễn Văn A"
                    class="w-full px-4 py-2.5 rounded-lg border @error('ho_ten') border-red-500 bg-red-50/30 @else border-gray-300 @enderror focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm text-gray-900"
                >
                @error('ho_ten')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Số điện thoại -->
            <div>
                <label for="so_dien_thoai" class="block text-sm font-medium text-gray-700 mb-1">
                    Số điện thoại <span class="text-red-500">*</span>
                </label>
                <input
                    type="tel"
                    name="so_dien_thoai"
                    id="so_dien_thoai"
                    value="{{ old('so_dien_thoai') }}"
                    required
                    inputmode="numeric"
                    maxlength="11"
                    pattern="0[0-9]{9,10}"
                    data-format="phone"
                    data-format-msg="Số điện thoại phải gồm 10–11 chữ số và bắt đầu bằng số 0."
                    placeholder="ví dụ: 0912345678 (10 số bắt đầu bằng 0)"
                    class="w-full px-4 py-2.5 rounded-lg border @error('so_dien_thoai') border-red-500 bg-red-50/30 @else border-gray-300 @enderror focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm text-gray-900"
                >
                @error('so_dien_thoai')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                    Địa chỉ email <span class="text-red-500">*</span>
                </label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="ví dụ: email@vidu.vn"
                    class="w-full px-4 py-2.5 rounded-lg border @error('email') border-red-500 bg-red-50/30 @else border-gray-300 @enderror focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm text-gray-900"
                >
                @error('email')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Mật khẩu -->
            <div>
                <label for="mat_khau" class="block text-sm font-medium text-gray-700 mb-1">
                    Mật khẩu <span class="text-red-500">*</span>
                </label>
                <input
                    type="password"
                    name="mat_khau"
                    id="mat_khau"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Tối thiểu 8 ký tự"
                    class="w-full px-4 py-2.5 rounded-lg border @error('mat_khau') border-red-500 bg-red-50/30 @else border-gray-300 @enderror focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm text-gray-900"
                >
                @error('mat_khau')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Xác nhận mật khẩu -->
            <div>
                <label for="mat_khau_confirmation" class="block text-sm font-medium text-gray-700 mb-1">
                    Xác nhận lại mật khẩu <span class="text-red-500">*</span>
                </label>
                <input
                    type="password"
                    name="mat_khau_confirmation"
                    id="mat_khau_confirmation"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Nhập lại mật khẩu ở trên"
                    class="w-full px-4 py-2.5 rounded-lg border @error('mat_khau_confirmation') border-red-500 bg-red-50/30 @else border-gray-300 @enderror focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm text-gray-900"
                >
                @error('mat_khau_confirmation')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Nút Đăng ký -->
            <div class="pt-2">
                <button
                    type="submit"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-lg shadow-sm hover:shadow transition duration-150 cursor-pointer text-sm"
                >
                    Đăng ký tài khoản
                </button>
            </div>
        </form>

        @include('partials.nut-dang-nhap-google', ['nhanNut' => 'Đăng ký nhanh bằng Google'])

        <!-- Chuyển hướng sang đăng nhập -->
        <div class="mt-6 text-center border-t border-gray-100 pt-5">
            <p class="text-sm text-gray-600">
                Đã có tài khoản?
                <a href="{{ route('dang-nhap') }}" class="font-semibold text-emerald-600 hover:text-emerald-700 hover:underline ml-1">
                    Đăng nhập ngay
                </a>
            </p>
        </div>
    </div>
</div>
@endsection
