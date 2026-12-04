@extends('layouts.quan-tri')

@section('tieu-de', 'Kho & Nhà Cung Cấp - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Kho hàng & Nhà cung cấp</h2>
            <p class="text-sm text-gray-500 mt-1">Quản lý sản phẩm bán lẻ (SKU, giá vốn bình quân gia quyền, tồn kho), nhà cung cấp và lập phiếu nhập kho.</p>
        </div>
        @if ($danhSachCoSo->count() > 1)
            <form method="GET" action="{{ route('quan-tri.kho.index') }}">
                <select name="ma_co_so" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected($coSo && $coSo->ma_co_so === $cs->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
            @foreach ($errors->all() as $loi)<div>{{ $loi }}</div>@endforeach
        </div>
    @endif

    @if ($coSo)
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            {{-- Thêm sản phẩm --}}
            <form method="POST" action="{{ route('quan-tri.kho.san-pham.luu') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                @csrf
                <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
                <h3 class="font-semibold text-gray-800">1. Thêm sản phẩm bán lẻ</h3>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="sku" required placeholder="SKU (VD: NUOC-01)" class="px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase">
                    <input type="text" name="don_vi" required value="chai" placeholder="Đơn vị" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <input type="text" name="ten_san_pham" required placeholder="Tên sản phẩm (VD: Nước suối Aquafina)" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="gia_ban" required min="0" step="1000" placeholder="Giá bán (đ)" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <input type="number" name="ton_toi_thieu" min="0" value="5" placeholder="Cảnh báo tồn" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">+ Thêm sản phẩm</button>
            </form>

            {{-- Thêm nhà cung cấp --}}
            <form method="POST" action="{{ route('quan-tri.kho.ncc.luu') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                @csrf
                <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
                <h3 class="font-semibold text-gray-800">2. Thêm nhà cung cấp</h3>
                <input type="text" name="ten_ncc" required placeholder="Tên nhà cung cấp" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <input type="text" name="so_dien_thoai" placeholder="Số điện thoại" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <input type="text" name="dia_chi" placeholder="Địa chỉ" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg text-sm cursor-pointer">+ Thêm nhà cung cấp</button>
            </form>

            {{-- Lập phiếu nhập kho (hỗ trợ nhiều dòng hàng) --}}
            <form method="POST" action="{{ route('quan-tri.kho.nhap') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                @csrf
                <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">3. Lập phiếu nhập kho</h3>
                    <button type="button" onclick="themDongNhapKho()" class="text-xs font-semibold text-blue-700 hover:underline cursor-pointer">+ Thêm dòng hàng</button>
                </div>
                <div id="ds-dong-nhap" class="space-y-2">
                    <div class="dong-nhap-item space-y-1.5 p-2.5 rounded-lg bg-gray-50 border border-gray-100">
                        <select name="dong_nhap[0][ma_san_pham]" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="">-- Chọn sản phẩm --</option>
                            @foreach ($sanPhams as $sp)
                                <option value="{{ $sp->ma_san_pham }}">[{{ $sp->sku }}] {{ $sp->ten_san_pham }} (tồn: {{ $sp->ton_kho }})</option>
                            @endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="dong_nhap[0][so_luong]" required min="1" value="10" placeholder="SL nhập" class="px-2.5 py-1.5 border border-gray-300 rounded-lg text-sm">
                            <input type="number" name="dong_nhap[0][don_gia_nhap]" required min="0" step="500" placeholder="Giá nhập (đ)" class="px-2.5 py-1.5 border border-gray-300 rounded-lg text-sm">
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="ma_ncc" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="">Nhà cung cấp (tùy chọn)</option>
                        @foreach ($nhaCungCaps->where('dang_hoat_dong', true) as $ncc)
                            <option value="{{ $ncc->ma_ncc }}">{{ $ncc->ten_ncc }}</option>
                        @endforeach
                    </select>
                    <select name="phuong_thuc_thanh_toan" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="TIEN_MAT">Tiền mặt (trừ ca)</option>
                        <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                    </select>
                </div>
                <input type="text" name="ghi_chu" placeholder="Ghi chú phiếu nhập" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <button type="submit" class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm cursor-pointer">Nhập kho & tính giá vốn</button>
            </form>
        </div>

        <script>
            let chiSoDongNhap = 1;
            function themDongNhapKho() {
                const container = document.getElementById('ds-dong-nhap');
                const mau = container.querySelector('.dong-nhap-item');
                if (!mau) return;
                const banSao = mau.cloneNode(true);
                banSao.querySelectorAll('select, input').forEach((el) => {
                    el.name = el.name.replace(/\[\d+\]/, '[' + chiSoDongNhap + ']');
                    if (el.tagName === 'INPUT') el.value = el.name.includes('so_luong') ? '10' : '';
                    if (el.tagName === 'SELECT') el.selectedIndex = 0;
                });
                const btnXoa = document.createElement('button');
                btnXoa.type = 'button';
                btnXoa.textContent = 'Xóa dòng';
                btnXoa.className = 'text-[11px] text-rose-600 hover:underline cursor-pointer';
                btnXoa.onclick = () => banSao.remove();
                banSao.appendChild(btnXoa);
                container.appendChild(banSao);
                chiSoDongNhap++;
            }
        </script>

        {{-- Danh sách sản phẩm & điều chỉnh tồn --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Danh mục sản phẩm & Tồn kho ({{ $coSo->ten_co_so }})</div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-2.5 text-left">SKU</th>
                        <th class="px-4 py-2.5 text-left">Sản phẩm</th>
                        <th class="px-4 py-2.5 text-right">Giá vốn BQ</th>
                        <th class="px-4 py-2.5 text-right">Giá bán</th>
                        <th class="px-4 py-2.5 text-right">Tồn kho</th>
                        <th class="px-4 py-2.5 text-right">Điều chỉnh tồn / Sửa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($sanPhams as $sp)
                        <tr class="hover:bg-gray-50 {{ ! $sp->dang_hoat_dong ? 'opacity-60' : '' }}">
                            <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ $sp->sku }}</td>
                            <td class="px-4 py-2.5 font-medium text-gray-900">
                                {{ $sp->ten_san_pham }}
                                @if (! $sp->dang_hoat_dong)
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-[11px] bg-gray-200 text-gray-700 font-semibold">Ngừng bán</span>
                                @elseif ($sp->sapHetHang())
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-[11px] bg-amber-100 text-amber-800 font-semibold">Sắp hết</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right text-gray-600">{{ $tien($sp->gia_von) }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ $tien($sp->gia_ban) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold {{ $sp->sapHetHang() ? 'text-rose-600' : 'text-emerald-700' }}">{{ $sp->ton_kho }} {{ $sp->don_vi }}</td>
                            <td class="px-4 py-2.5 text-right space-y-1.5">
                                <form method="POST" action="{{ route('quan-tri.kho.san-pham.dieu-chinh', $sp) }}" class="inline-flex items-center gap-1">
                                    @csrf
                                    <input type="number" name="so_luong_thay_doi" required placeholder="+/- SL" class="w-20 px-2 py-1 border border-gray-300 rounded text-xs">
                                    <input type="text" name="ghi_chu" required placeholder="Lý do..." class="w-32 px-2 py-1 border border-gray-300 rounded text-xs">
                                    <button type="submit" class="px-2.5 py-1 bg-gray-800 hover:bg-gray-900 text-white rounded text-xs cursor-pointer">Lưu tồn</button>
                                </form>
                                <details class="inline-block ml-2 text-left">
                                    <summary class="cursor-pointer text-xs font-semibold text-emerald-700 hover:underline">Sửa SP</summary>
                                    <form method="POST" action="{{ route('quan-tri.kho.san-pham.cap-nhat', $sp) }}" class="mt-2 p-3 rounded-lg bg-gray-50 border border-gray-200 space-y-2 w-72">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="ten_san_pham" value="{{ $sp->ten_san_pham }}" required class="w-full px-2 py-1 border rounded text-xs" placeholder="Tên sản phẩm">
                                        <div class="grid grid-cols-3 gap-1.5">
                                            <input type="text" name="don_vi" value="{{ $sp->don_vi }}" required class="px-2 py-1 border rounded text-xs" placeholder="Đơn vị">
                                            <input type="number" name="gia_ban" value="{{ (int) $sp->gia_ban }}" min="0" step="1000" required class="px-2 py-1 border rounded text-xs" placeholder="Giá bán">
                                            <input type="number" name="ton_toi_thieu" value="{{ $sp->ton_toi_thieu }}" min="0" class="px-2 py-1 border rounded text-xs" placeholder="Min">
                                        </div>
                                        <label class="inline-flex items-center gap-1.5 text-xs text-gray-700">
                                            <input type="checkbox" name="dang_hoat_dong" value="1" @checked($sp->dang_hoat_dong)>
                                            <span>Đang bán</span>
                                        </label>
                                        <button type="submit" class="w-full py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold cursor-pointer">Cập nhật sản phẩm</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Chưa có sản phẩm nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Danh sách nhà cung cấp & sửa --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Danh sách nhà cung cấp ({{ $nhaCungCaps->count() }})</div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Nhà cung cấp</th>
                        <th class="px-4 py-2.5 text-left">Số điện thoại</th>
                        <th class="px-4 py-2.5 text-left">Địa chỉ</th>
                        <th class="px-4 py-2.5 text-center">Trạng thái</th>
                        <th class="px-4 py-2.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($nhaCungCaps as $ncc)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2.5 font-medium text-gray-900">{{ $ncc->ten_ncc }}</td>
                            <td class="px-4 py-2.5 text-gray-600">{{ $ncc->so_dien_thoai ?: '—' }}</td>
                            <td class="px-4 py-2.5 text-gray-600">{{ $ncc->dia_chi ?: '—' }}</td>
                            <td class="px-4 py-2.5 text-center text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $ncc->dang_hoat_dong ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $ncc->dang_hoat_dong ? 'Đang hợp tác' : 'Ngừng' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <details class="inline-block text-left">
                                    <summary class="cursor-pointer text-xs font-semibold text-emerald-700 hover:underline">Sửa</summary>
                                    <form method="POST" action="{{ route('quan-tri.kho.ncc.cap-nhat', $ncc) }}" class="mt-2 p-3 rounded-lg bg-gray-50 border border-gray-200 space-y-2 w-72">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="ten_ncc" value="{{ $ncc->ten_ncc }}" required class="w-full px-2 py-1 border rounded text-xs" placeholder="Tên NCC">
                                        <input type="text" name="so_dien_thoai" value="{{ $ncc->so_dien_thoai }}" class="w-full px-2 py-1 border rounded text-xs" placeholder="SĐT">
                                        <input type="text" name="dia_chi" value="{{ $ncc->dia_chi }}" class="w-full px-2 py-1 border rounded text-xs" placeholder="Địa chỉ">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-gray-700">
                                            <input type="checkbox" name="dang_hoat_dong" value="1" @checked($ncc->dang_hoat_dong)>
                                            <span>Đang hợp tác</span>
                                        </label>
                                        <button type="submit" class="w-full py-1 bg-slate-800 hover:bg-slate-900 text-white rounded text-xs font-semibold cursor-pointer">Lưu nhà cung cấp</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-5 text-center text-gray-500">Chưa có nhà cung cấp nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Lịch sử biến động kho gần đây --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Biến động kho gần đây</div>
            <table class="w-full text-xs">
                <thead class="bg-gray-50 uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-2 text-left">Thời gian</th>
                        <th class="px-4 py-2 text-left">Sản phẩm</th>
                        <th class="px-4 py-2 text-left">Loại</th>
                        <th class="px-4 py-2 text-right">Thay đổi</th>
                        <th class="px-4 py-2 text-right">Tồn sau</th>
                        <th class="px-4 py-2 text-left">Ghi chú</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($bienDongs as $bd)
                        <tr>
                            <td class="px-4 py-2 text-gray-500">{{ $bd->ngay_tao?->format('H:i d/m') }}</td>
                            <td class="px-4 py-2 font-medium">{{ $bd->sanPham?->ten_san_pham }}</td>
                            <td class="px-4 py-2 font-mono">{{ $bd->loai }}</td>
                            <td class="px-4 py-2 text-right font-semibold {{ $bd->so_luong_thay_doi > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $bd->so_luong_thay_doi > 0 ? '+'.$bd->so_luong_thay_doi : $bd->so_luong_thay_doi }}</td>
                            <td class="px-4 py-2 text-right">{{ $bd->ton_sau }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ $bd->ghi_chu }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-5 text-center text-gray-500">Chưa có biến động kho nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
