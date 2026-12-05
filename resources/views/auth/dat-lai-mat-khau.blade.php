@extends('layouts.khach')

@section('tieu-de', 'Đặt lại mật khẩu - Sân Cầu Lông Ngôi Sao')

@section('noi-dung')
<div class="max-w-md mx-auto my-12 px-4">
    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 space-y-6">
        <div class="text-center">
            <h2 class="text-2xl font-bold text-gray-900">Tạo mật khẩu mới</h2>
            <p class="text-sm text-gray-500 mt-2">Nhập mật khẩu mới tối thiểu 8 ký tự cho tài khoản của bạn.</p>
        </div>

        <form action="{{ route('dat-lai-mat-khau.xu-ly') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email', $email) }}"
                    required
                    readonly
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm text-gray-700"
                >
            </div>

            <div>
                <label for="mat_khau" class="block text-sm font-medium text-gray-700 mb-1">Mật khẩu mới <span class="text-red-500">*</span></label>
                <input
                    type="password"
                    name="mat_khau"
                    id="mat_khau"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Tối thiểu 8 ký tự"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm text-gray-900"
                >
            </div>

            <div>
                <label for="mat_khau_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Nhập lại mật khẩu mới <span class="text-red-500">*</span></label>
                <input
                    type="password"
                    name="mat_khau_confirmation"
                    id="mat_khau_confirmation"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Nhập lại mật khẩu ở trên"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none text-sm text-gray-900"
                >
            </div>

            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-lg shadow-sm transition cursor-pointer text-sm">
                Xác nhận đổi mật khẩu
            </button>
        </form>
    </div>
</div>
@endsection
