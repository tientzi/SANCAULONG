@extends('layouts.khach')

@section('tieu-de', 'Đăng nhập - Sân Cầu Lông Ngôi Sao')

@section('noi-dung')
<div class="max-w-md mx-auto my-12 px-4">
    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-900">Đăng nhập tài khoản</h2>
            <p class="text-sm text-gray-500 mt-2">Nhập email hoặc số điện thoại để tiếp tục</p>
        </div>

        <form action="{{ route('dang-nhap.xu-ly') }}" method="POST" class="space-y-5">
            @csrf

            <!-- Tài khoản (Email hoặc Số điện thoại) -->
            <div>
                <label for="tai_khoan" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Tài khoản (Email / Số điện thoại) <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="tai_khoan"
                    id="tai_khoan"
                    value="{{ old('tai_khoan') }}"
                    required
                    autocomplete="username"
                    placeholder="ví dụ: admin@caulong.vn hoặc 0901000001"
                    class="w-full px-4 py-2.5 rounded-lg border @error('tai_khoan') border-red-500 bg-red-50/30 @else border-gray-300 @enderror focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm text-gray-900"
                >
                @error('tai_khoan')
                    <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Mật khẩu -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="mat_khau" class="block text-sm font-medium text-gray-700">
                        Mật khẩu <span class="text-red-500">*</span>
                    </label>
                    <a href="{{ route('quen-mat-khau') }}" class="text-xs font-medium text-emerald-600 hover:text-emerald-700 hover:underline">
                        Quên mật khẩu?
                    </a>
                </div>
                <input
                    type="password"
                    name="mat_khau"
                    id="mat_khau"
                    required
                    autocomplete="current-password"
                    placeholder="Nhập mật khẩu"
                    class="w-full px-4 py-2.5 rounded-lg border @error('mat_khau') border-red-500 bg-red-50/30 @else border-gray-300 @enderror focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm text-gray-900"
                >
                @error('mat_khau')
                    <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Nút Đăng nhập -->
            <button
                type="submit"
                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-lg shadow-sm hover:shadow transition duration-150 cursor-pointer text-sm"
            >
                Đăng nhập
            </button>
        </form>

        @include('partials.nut-dang-nhap-google', ['nhanNut' => 'Đăng nhập bằng Google'])

        <!-- Chuyển hướng sang đăng ký -->
        <div class="mt-6 text-center border-t border-gray-100 pt-5">
            <p class="text-sm text-gray-600">
                Chưa có tài khoản?
                <a href="{{ route('dang-ky') }}" class="font-semibold text-emerald-600 hover:text-emerald-700 hover:underline ml-1">
                    Đăng ký ngay
                </a>
            </p>
        </div>
    </div>
</div>
@endsection
