<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu-de', 'Quản Trị Sân Cầu Lông')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen flex">
@php
    /** @var \App\Models\NguoiDung $nguoiDungHienTai */
    $nguoiDungHienTai = Auth::user();

    // 6 danh mục tổng trên Sidebar, mỗi danh mục chứa các tab chức năng liên quan (ẩn/hiện tự động theo quyền động)
    $danhMucTong = [
        [
            'ma' => 'tong-quan',
            'ten' => 'Tổng quan & Báo cáo',
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            'tabs' => [
                ['ten' => 'Tổng quan', 'route' => 'quan-tri.dashboard', 'patterns' => ['quan-tri.dashboard'], 'quyen' => []],
                ['ten' => 'Báo cáo doanh thu', 'route' => 'quan-tri.bao-cao-doanh-thu.index', 'patterns' => ['quan-tri.bao-cao-doanh-thu.*'], 'quyen' => ['bao_cao.xem']],
            ],
        ],
        [
            'ma' => 'dat-san',
            'ten' => 'Đặt sân & Vận hành',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            'tabs' => [
                ['ten' => 'Đơn đặt sân', 'route' => 'quan-tri.don-dat-san.index', 'patterns' => ['quan-tri.don-dat-san.*'], 'quyen' => ['don.xem']],
                ['ten' => 'Đặt sân tại quầy', 'route' => 'quan-tri.dat-san-quay.index', 'patterns' => ['quan-tri.dat-san-quay.*'], 'quyen' => ['don.dat_quay']],
                ['ten' => 'QR Check-in', 'route' => 'quan-tri.check-in.index', 'patterns' => ['quan-tri.check-in.*'], 'quyen' => ['don.van_hanh']],
                ['ten' => 'Lịch cố định', 'route' => 'quan-tri.lich-co-dinh.index', 'patterns' => ['quan-tri.lich-co-dinh.*'], 'quyen' => ['don.dat_quay']],
            ],
        ],
        [
            'ma' => 'co-so',
            'ten' => 'Cơ sở & Cấu hình sân',
            'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
            'tabs' => [
                ['ten' => 'Cơ sở & Sân', 'route' => 'quan-tri.co-so.index', 'patterns' => ['quan-tri.co-so.*', 'quan-tri.san.*', 'quan-tri.bang-gia.*'], 'quyen' => ['co_so.quan_ly', 'don.van_hanh']],
                ['ten' => 'Dịch vụ sân', 'route' => 'quan-tri.dich-vu.index', 'patterns' => ['quan-tri.dich-vu.*'], 'quyen' => ['dich_vu.quan_ly', 'don.van_hanh']],
                ['ten' => 'Ngày đặc biệt', 'route' => 'quan-tri.ngay-dac-biet.index', 'patterns' => ['quan-tri.ngay-dac-biet.*'], 'quyen' => ['bang_gia.quan_ly', 'don.van_hanh']],
                ['ten' => 'Khuyến mãi', 'route' => 'quan-tri.khuyen-mai.index', 'patterns' => ['quan-tri.khuyen-mai.*'], 'quyen' => ['bang_gia.quan_ly', 'don.van_hanh']],
                ['ten' => 'Lịch khóa sân', 'route' => 'quan-tri.lich-khoa-san.index', 'patterns' => ['quan-tri.lich-khoa-san.*'], 'quyen' => ['khoa_san.quan_ly', 'don.van_hanh']],
            ],
        ],
        [
            'ma' => 'ban-hang',
            'ten' => 'Bán hàng, Kho & Ca tiền',
            'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
            'tabs' => [
                ['ten' => 'Bán hàng POS', 'route' => 'quan-tri.pos.index', 'patterns' => ['quan-tri.pos.*'], 'quyen' => ['pos.ban_hang']],
                ['ten' => 'Kho & Nhà cung cấp', 'route' => 'quan-tri.kho.index', 'patterns' => ['quan-tri.kho.*'], 'quyen' => ['kho.xem']],
                ['ten' => 'Ca tiền mặt', 'route' => 'quan-tri.ca-thu-ngan.index', 'patterns' => ['quan-tri.ca-thu-ngan.*'], 'quyen' => ['ca.quan_ly']],
            ],
        ],
        [
            'ma' => 'khach-hang',
            'ten' => 'Thành viên & Chăm sóc KH',
            'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
            'tabs' => [
                ['ten' => 'Đăng ký thành viên', 'route' => 'quan-tri.dang-ky-thanh-vien.index', 'patterns' => ['quan-tri.dang-ky-thanh-vien.*'], 'quyen' => ['don.van_hanh']],
                ['ten' => 'Gói thành viên', 'route' => 'quan-tri.goi-thanh-vien.index', 'patterns' => ['quan-tri.goi-thanh-vien.*'], 'quyen' => ['bang_gia.quan_ly', 'don.van_hanh']],
                ['ten' => 'Hạng & Đổi thưởng', 'route' => 'quan-tri.loyalty.index', 'patterns' => ['quan-tri.loyalty.*'], 'quyen' => ['cham_soc.xu_ly', 'bang_gia.quan_ly']],
                ['ten' => 'Đánh giá sân', 'route' => 'quan-tri.danh-gia.index', 'patterns' => ['quan-tri.danh-gia.*'], 'quyen' => ['cham_soc.xu_ly']],
                ['ten' => 'Phiếu hỗ trợ', 'route' => 'quan-tri.ho-tro.index', 'patterns' => ['quan-tri.ho-tro.*'], 'quyen' => ['cham_soc.xu_ly']],
                ['ten' => 'Xác nhận tài khoản', 'route' => 'quan-tri.xac-nhan-tai-khoan.index', 'patterns' => ['quan-tri.xac-nhan-tai-khoan.*'], 'quyen' => ['cham_soc.xu_ly']],
            ],
        ],
        [
            'ma' => 'he-thong',
            'ten' => 'Hệ thống & Kiểm soát',
            'icon' => 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z',
            'tabs' => [
                ['ten' => 'Nhân sự', 'route' => 'quan-tri.nhan-vien.index', 'patterns' => ['quan-tri.nhan-vien.*'], 'quyen' => ['nhan_vien.quan_ly']],
                ['ten' => 'Phân quyền động', 'route' => 'quan-tri.phan-quyen.index', 'patterns' => ['quan-tri.phan-quyen.*'], 'quyen' => ['phan_quyen.quan_ly']],
                ['ten' => 'Nhật ký kiểm toán', 'route' => 'quan-tri.nhat-ky.index', 'patterns' => ['quan-tri.nhat-ky.*'], 'quyen' => ['nhat_ky.xem']],
                ['ten' => 'Sao lưu CSDL', 'route' => 'quan-tri.sao-luu.index', 'patterns' => ['quan-tri.sao-luu.*'], 'quyen' => ['sao_luu.quan_ly']],
            ],
        ],
    ];

    $nhomHienThi = [];
    $nhomDangChon = null;

    foreach ($danhMucTong as $nhom) {
        $tabsDuocPhep = array_values(array_filter($nhom['tabs'], function (array $tab) use ($nguoiDungHienTai) {
            return $tab['quyen'] === [] || $nguoiDungHienTai->coQuyen(...$tab['quyen']);
        }));

        if ($tabsDuocPhep === []) {
            continue;
        }

        $dangChonNhom = false;
        foreach ($tabsDuocPhep as &$tab) {
            $tab['active'] = request()->routeIs($tab['patterns']);
            if ($tab['active']) {
                $dangChonNhom = true;
            }
        }
        unset($tab);

        $nhom['tabs'] = $tabsDuocPhep;
        $nhom['active'] = $dangChonNhom;
        $nhom['route_mac_dinh'] = $tabsDuocPhep[0]['route'];
        $nhomHienThi[] = $nhom;

        if ($dangChonNhom) {
            $nhomDangChon = $nhom;
        }
    }
@endphp

    <!-- Sidebar bên trái (gộp gọn 6 danh mục tổng) -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col shrink-0">
        <div class="h-16 flex items-center px-6 border-b border-slate-800 bg-slate-950">
            <a href="{{ route('quan-tri.dashboard') }}" class="font-bold text-lg text-emerald-400 flex items-center space-x-2">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
                <span>Hệ Thống Quản Trị</span>
            </a>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
            @foreach ($nhomHienThi as $nhom)
                <a
                    href="{{ route($nhom['route_mac_dinh']) }}"
                    class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm transition {{ $nhom['active'] ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}"
                >
                    <span class="flex items-center space-x-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0 {{ $nhom['active'] ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $nhom['icon'] }}"></path>
                        </svg>
                        <span class="truncate">{{ $nhom['ten'] }}</span>
                    </span>
                    @if (count($nhom['tabs']) > 1)
                        <span class="text-[11px] px-1.5 py-0.5 rounded {{ $nhom['active'] ? 'bg-emerald-700 text-emerald-100' : 'bg-slate-800 text-slate-400' }}">{{ count($nhom['tabs']) }}</span>
                    @endif
                </a>
            @endforeach

            <div class="pt-4 mt-4 border-t border-slate-800">
                <a href="{{ route('trang-chu') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 font-medium text-sm transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Về trang chủ khách</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Khu vực nội dung chính bên phải -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 sticky top-0 z-40">
            <div class="flex items-center space-x-3 min-w-0">
                <h1 class="text-lg font-semibold text-gray-800 truncate">
                    {{ $nhomDangChon ? $nhomDangChon['ten'] : 'Khu Vực Quản Trị' }} &bull; Sân Cầu Lông Ngôi Sao
                </h1>
            </div>

            <div class="flex items-center space-x-3 shrink-0">
                @include('partials.chuong-thong-bao')

                <div class="text-right max-w-[180px]">
                    <div class="text-sm font-semibold text-gray-800 truncate" title="{{ $nguoiDungHienTai->ho_ten }}">{{ $nguoiDungHienTai->ho_ten }}</div>
                    <div class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full inline-block whitespace-nowrap">
                        {{ $nguoiDungHienTai->vaiTro?->ten_vai_tro }}
                    </div>
                </div>

                <form action="{{ route('dang-xuat') }}" method="POST" class="inline shrink-0">
                    @csrf
                    <button type="submit" class="bg-gray-100 hover:bg-red-50 text-gray-700 hover:text-red-600 px-3 py-1.5 rounded-lg text-sm font-medium border border-gray-200 hover:border-red-200 whitespace-nowrap transition cursor-pointer flex items-center space-x-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 p-6 overflow-y-auto">
            {{-- Thanh tab con đồng bộ của danh mục tổng hiện tại --}}
            @if ($nhomDangChon && count($nhomDangChon['tabs']) > 1)
                <div class="mb-6 bg-white border border-gray-200 rounded-xl p-1.5 shadow-sm flex flex-wrap gap-1.5" role="tablist" aria-label="{{ $nhomDangChon['ten'] }}">
                    @foreach ($nhomDangChon['tabs'] as $tab)
                        <a
                            href="{{ route($tab['route']) }}"
                            role="tab"
                            aria-selected="{{ $tab['active'] ? 'true' : 'false' }}"
                            class="px-3.5 py-2 rounded-lg text-sm font-medium transition {{ $tab['active'] ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}"
                        >
                            {{ $tab['ten'] }}
                        </a>
                    @endforeach
                </div>
            @endif

            @if (session('thanh_cong'))
                <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg flex items-center space-x-2.5 shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-sm font-medium">{{ session('thanh_cong') }}</span>
                </div>
            @endif

            @if (session('loi'))
                <div class="mb-5 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-2.5 shadow-sm">
                    <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-sm font-medium">{{ session('loi') }}</span>
                </div>
            @endif

            @yield('noi-dung')
        </main>
    </div>

    <script>
        document.addEventListener('click', function (e) {
            const row = e.target.closest('tr[data-row-href]');
            if (!row) return;
            if (e.target.closest('a, button, input, select, textarea, label, summary, form, details')) return;
            window.location.href = row.dataset.rowHref;
        });
    </script>
</body>
</html>
