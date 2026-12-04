<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu-de', 'Sân Cầu Lông Ngôi Sao')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800 flex flex-col min-h-screen">
    <!-- Thanh điều hướng trên cùng -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <!-- Thương hiệu -->
                <div class="flex items-center space-x-6">
                    <a href="{{ route('trang-chu') }}" class="flex items-center space-x-2 font-bold text-xl text-emerald-600 hover:text-emerald-700">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                        <span>Sân Cầu Lông Ngôi Sao</span>
                    </a>
                    <nav class="hidden md:flex space-x-4">
                        <a href="{{ route('trang-chu') }}" class="text-gray-600 hover:text-emerald-600 font-medium px-3 py-2 rounded-md text-sm transition">
                            Trang chủ
                        </a>
                        <a href="{{ route('dat-san.index') }}" class="{{ request()->routeIs('dat-san.*') ? 'text-emerald-700' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-3 py-2 rounded-md text-sm transition">
                            Đặt sân
                        </a>
                        <a href="{{ route('thanh-vien.index') }}" class="{{ request()->routeIs('thanh-vien.*') ? 'text-emerald-700' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-3 py-2 rounded-md text-sm transition">
                            Thành viên
                        </a>
                        @auth
                            @if (Auth::user()->isCustomer())
                                <a href="{{ route('don-cua-toi.index') }}" class="{{ request()->routeIs('don-cua-toi.*') ? 'text-emerald-700' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-3 py-2 rounded-md text-sm transition">
                                    Đơn của tôi
                                </a>
                                <a href="{{ route('danh-sach-cho.index') }}" class="{{ request()->routeIs('danh-sach-cho.*') ? 'text-emerald-700' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-3 py-2 rounded-md text-sm transition">
                                    Chờ sân
                                </a>
                                <a href="{{ route('tich-diem.index') }}" class="{{ request()->routeIs('tich-diem.*') ? 'text-emerald-700' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-3 py-2 rounded-md text-sm transition">
                                    Tích điểm
                                </a>
                                <a href="{{ route('ho-tro.index') }}" class="{{ request()->routeIs('ho-tro.*') ? 'text-emerald-700' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-3 py-2 rounded-md text-sm transition">
                                    Hỗ trợ
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>

                <!-- Tài khoản / Điều hướng -->
                <div class="flex items-center space-x-3">
                    @guest
                        <a href="{{ route('dang-nhap') }}" class="text-gray-600 hover:text-emerald-600 font-medium px-3 py-2 text-sm transition">
                            Đăng nhập
                        </a>
                        <a href="{{ route('dang-ky') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2 rounded-lg text-sm shadow-sm transition">
                            Đăng ký
                        </a>
                    @else
                        @include('partials.chuong-thong-bao')

                        <a href="{{ route('tai-khoan.show') }}" class="text-gray-700 hover:text-emerald-700 text-sm font-medium hidden sm:inline-block" title="Tài khoản của tôi">
                            Xin chào, <strong class="text-emerald-700">{{ Auth::user()->ho_ten }}</strong>
                        </a>

                        @if (Auth::user()->isQuanTri())
                            <a href="{{ route('quan-tri.dashboard') }}" class="bg-amber-100 hover:bg-amber-200 text-amber-800 font-medium px-3 py-1.5 rounded-md text-sm transition flex items-center space-x-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span>Quản trị</span>
                            </a>
                        @endif

                        <form action="{{ route('dang-xuat') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-gray-500 hover:text-red-600 font-medium px-3 py-1.5 rounded-md text-sm border border-gray-200 hover:border-red-300 transition cursor-pointer">
                                Đăng xuất
                            </button>
                        </form>
                    @endguest
                </div>
            </div>
        </div>
    </header>

    <!-- Nội dung chính -->
    <main class="flex-grow">
        @yield('noi-dung')
    </main>

    <!-- Chân trang -->
    <footer class="bg-white border-t border-gray-200 mt-auto py-6 text-center text-sm text-gray-500">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; {{ date('Y') }} Sân Cầu Lông Ngôi Sao. Hệ thống quản lý và đặt sân cầu lông chuyên nghiệp.</p>
        </div>
    </footer>
</body>
</html>
