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
            <div class="flex justify-between h-16 items-center gap-3">
                <!-- Thương hiệu & Menu chính -->
                <div class="flex items-center gap-4 min-w-0">
                    <a href="{{ route('trang-chu') }}" class="flex items-center space-x-2 font-bold text-lg text-emerald-600 hover:text-emerald-700 whitespace-nowrap shrink-0">
                        <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                        <span>Sân Cầu Lông Ngôi Sao</span>
                    </a>
                    <nav class="hidden lg:flex items-center space-x-1">
                        <a href="{{ route('trang-chu') }}" class="{{ request()->routeIs('trang-chu') ? 'text-emerald-700 bg-emerald-50/70' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-2.5 py-1.5 rounded-md text-sm whitespace-nowrap transition">
                            Trang chủ
                        </a>
                        <a href="{{ route('dat-san.index') }}" class="{{ request()->routeIs('dat-san.*') ? 'text-emerald-700 bg-emerald-50/70' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-2.5 py-1.5 rounded-md text-sm whitespace-nowrap transition">
                            Đặt sân
                        </a>
                        <a href="{{ route('thanh-vien.index') }}" class="{{ request()->routeIs('thanh-vien.*') ? 'text-emerald-700 bg-emerald-50/70' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-2.5 py-1.5 rounded-md text-sm whitespace-nowrap transition">
                            Thành viên
                        </a>
                        @auth
                            @if (Auth::user()->isCustomer())
                                <a href="{{ route('don-cua-toi.index') }}" class="{{ request()->routeIs('don-cua-toi.*') ? 'text-emerald-700 bg-emerald-50/70' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-2.5 py-1.5 rounded-md text-sm whitespace-nowrap transition">
                                    Đơn của tôi
                                </a>
                                <a href="{{ route('danh-sach-cho.index') }}" class="{{ request()->routeIs('danh-sach-cho.*') ? 'text-emerald-700 bg-emerald-50/70' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-2.5 py-1.5 rounded-md text-sm whitespace-nowrap transition">
                                    Chờ sân
                                </a>
                                <a href="{{ route('tich-diem.index') }}" class="{{ request()->routeIs('tich-diem.*') ? 'text-emerald-700 bg-emerald-50/70' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-2.5 py-1.5 rounded-md text-sm whitespace-nowrap transition">
                                    Tích điểm
                                </a>
                                <a href="{{ route('ho-tro.index') }}" class="{{ request()->routeIs('ho-tro.*') ? 'text-emerald-700 bg-emerald-50/70' : 'text-gray-600' }} hover:text-emerald-600 font-medium px-2.5 py-1.5 rounded-md text-sm whitespace-nowrap transition">
                                    Hỗ trợ
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>

                <!-- Tài khoản / Điều hướng -->
                <div class="flex items-center gap-2.5 shrink-0">
                    @guest
                        <a href="{{ route('dang-nhap') }}" class="text-gray-600 hover:text-emerald-600 font-medium px-3 py-2 text-sm whitespace-nowrap transition">
                            Đăng nhập
                        </a>
                        <a href="{{ route('dang-ky') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2 rounded-lg text-sm shadow-sm whitespace-nowrap transition">
                            Đăng ký
                        </a>
                    @else
                        @include('partials.chuong-thong-bao')

                        <a
                            href="{{ route('tai-khoan.show') }}"
                            class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50/70 hover:bg-emerald-100/80 text-sm font-medium text-emerald-800 max-w-[170px] xl:max-w-[210px] transition"
                            title="Tài khoản: {{ Auth::user()->ho_ten }}"
                        >
                            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold inline-flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr(trim(Auth::user()->ho_ten), 0, 1)) }}
                            </span>
                            <span class="truncate">{{ Auth::user()->ho_ten }}</span>
                        </a>

                        @if (Auth::user()->isQuanTri())
                            <a href="{{ route('quan-tri.dashboard') }}" class="bg-amber-100 hover:bg-amber-200 text-amber-800 font-medium px-3 py-1.5 rounded-md text-sm whitespace-nowrap transition flex items-center space-x-1 shrink-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span>Quản trị</span>
                            </a>
                        @endif

                        <form action="{{ route('dang-xuat') }}" method="POST" class="inline shrink-0">
                            @csrf
                            <button type="submit" class="text-gray-600 hover:text-red-600 font-medium px-3 py-1.5 rounded-md text-sm border border-gray-200 hover:border-red-300 whitespace-nowrap transition cursor-pointer">
                                Đăng xuất
                            </button>
                        </form>
                    @endguest
                </div>
            </div>

            {{-- Thanh menu cuộn ngang cho màn hình nhỏ hơn lg --}}
            <nav class="flex lg:hidden items-center gap-1 overflow-x-auto pb-2.5 -mx-1 px-1 text-xs">
                <a href="{{ route('trang-chu') }}" class="{{ request()->routeIs('trang-chu') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600' }} font-medium px-2.5 py-1.5 rounded-md whitespace-nowrap">Trang chủ</a>
                <a href="{{ route('dat-san.index') }}" class="{{ request()->routeIs('dat-san.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600' }} font-medium px-2.5 py-1.5 rounded-md whitespace-nowrap">Đặt sân</a>
                <a href="{{ route('thanh-vien.index') }}" class="{{ request()->routeIs('thanh-vien.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600' }} font-medium px-2.5 py-1.5 rounded-md whitespace-nowrap">Thành viên</a>
                @auth
                    @if (Auth::user()->isCustomer())
                        <a href="{{ route('don-cua-toi.index') }}" class="{{ request()->routeIs('don-cua-toi.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600' }} font-medium px-2.5 py-1.5 rounded-md whitespace-nowrap">Đơn của tôi</a>
                        <a href="{{ route('danh-sach-cho.index') }}" class="{{ request()->routeIs('danh-sach-cho.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600' }} font-medium px-2.5 py-1.5 rounded-md whitespace-nowrap">Chờ sân</a>
                        <a href="{{ route('tich-diem.index') }}" class="{{ request()->routeIs('tich-diem.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600' }} font-medium px-2.5 py-1.5 rounded-md whitespace-nowrap">Tích điểm</a>
                        <a href="{{ route('ho-tro.index') }}" class="{{ request()->routeIs('ho-tro.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600' }} font-medium px-2.5 py-1.5 rounded-md whitespace-nowrap">Hỗ trợ</a>
                    @endif
                @endauth
            </nav>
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

    @include('partials.toast-thong-bao')
    @include('partials.modal-xac-nhan')
    @include('partials.rang-buoc-form')
</body>
</html>
