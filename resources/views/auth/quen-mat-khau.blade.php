@extends('layouts.khach')

@section('tieu-de', 'Quên mật khẩu - Sân Cầu Lông Ngôi Sao')

@section('noi-dung')
<div class="max-w-md mx-auto my-12 px-4">
    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 space-y-6">
        <div class="text-center">
            <h2 class="text-2xl font-bold text-gray-900">Quên mật khẩu</h2>
            <p class="text-sm text-gray-500 mt-2">Nhập địa chỉ email đã đăng ký tài khoản. Hệ thống sẽ gửi liên kết đặt lại mật khẩu vào hộp thư của bạn.</p>
        </div>

        <form action="{{ route('quen-mat-khau.gui') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Địa chỉ email <span class="text-red-500">*</span>
                </label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    placeholder="ví dụ: tenban@gmail.com"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm text-gray-900"
                >
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-lg shadow-sm transition cursor-pointer text-sm">
                Gửi liên kết đặt lại mật khẩu
            </button>
        </form>

        <div class="text-center border-t border-gray-100 pt-4">
            <a href="{{ route('dang-nhap') }}" class="text-sm font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                &larr; Quay lại đăng nhập
            </a>
        </div>
    </div>
</div>
@endsection
