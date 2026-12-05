@extends('layouts.quan-tri')

@section('tieu-de', 'Chi tiết mã khuyến mãi: ' . $khuyenMai->ma_code)

@section('noi-dung')
<div class="max-w-4xl mx-auto space-y-6">
    {{-- Breadcrumb & Tiêu đề --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
                <span>/</span>
                <a href="{{ route('quan-tri.khuyen-mai.index') }}" class="hover:text-emerald-600 transition">Khuyến mãi</a>
                <span>/</span>
                <span class="text-slate-700 font-medium">{{ $khuyenMai->ma_code }}</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-3">
                <span class="font-mono text-emerald-700 bg-emerald-50 px-3 py-1 rounded-lg border border-emerald-200">
                    {{ $khuyenMai->ma_code }}
                </span>
                <span>{{ $khuyenMai->ten_khuyen_mai }}</span>
            </h1>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('quan-tri.khuyen-mai.index') }}" 
               class="inline-flex items-center px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm">
                Quay lại
            </a>
            @if(auth()->user()->coQuyenSuaKhuyenMai($khuyenMai))
                <a href="{{ route('quan-tri.khuyen-mai.edit', $khuyenMai) }}" 
                   class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition shadow-sm">
                    Chỉnh sửa
                </a>
                <form action="{{ route('quan-tri.khuyen-mai.destroy', $khuyenMai) }}" 
                      method="POST" 
                      class="inline"
                      data-confirm="Bạn có chắc muốn {{ $khuyenMai->dang_hoat_dong ? 'tạm ngừng' : 'kích hoạt lại' }} khuyến mãi này không?" data-confirm-title="Xác nhận đổi trạng thái khuyến mãi" data-confirm-btn="{{ $khuyenMai->dang_hoat_dong ? 'Tạm ngừng' : 'Kích hoạt lại' }}" data-confirm-variant="{{ $khuyenMai->dang_hoat_dong ? 'warning' : 'primary' }}">
                    @csrf
                    @method('DELETE')
                    @if($khuyenMai->dang_hoat_dong)
                        <button type="submit" 
                                class="inline-flex items-center px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-sm font-medium transition shadow-sm">
                            Tạm ngừng
                        </button>
                    @else
                        <button type="submit" 
                                class="inline-flex items-center px-4 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-sm font-medium transition shadow-sm">
                            Kích hoạt lại
                        </button>
                    @endif
                </form>
            @endif
        </div>
    </div>

    {{-- Diễn giải quy tắc khuyến mãi --}}
    <div class="bg-gradient-to-r from-emerald-500 to-teal-600 text-white p-6 rounded-2xl shadow-sm">
        <p class="text-xs uppercase tracking-wider text-emerald-100 font-semibold mb-1">Tóm tắt quy tắc áp dụng</p>
        <p class="text-lg font-medium leading-relaxed">{{ $khuyenMai->dien_giai_quy_tac }}</p>
    </div>

    {{-- Thẻ chi tiết thông tin --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/75">
            <h2 class="text-base font-semibold text-slate-800">Thông tin chi tiết chương trình</h2>
        </div>
        <div class="p-6 divide-y divide-slate-100">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6">
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Mã khuyến mãi (Code)</label>
                    <p class="font-mono text-base font-bold text-slate-800">{{ $khuyenMai->ma_code }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Phạm vi áp dụng</label>
                    <p class="text-base font-semibold text-slate-800">{{ $khuyenMai->ten_pham_vi }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Tên chương trình</label>
                    <p class="text-base font-semibold text-slate-800">{{ $khuyenMai->ten_khuyen_mai }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Loại & Mức giảm</label>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-semibold text-slate-900">{{ $khuyenMai->mo_ta_giam_gia }}</span>
                        @if($khuyenMai->loai_giam === 'PHAN_TRAM' && $khuyenMai->giam_toi_da)
                            <span class="text-xs bg-slate-100 text-slate-600 px-2 py-0.5 rounded">
                                (Tối đa {{ number_format($khuyenMai->giam_toi_da, 0, ',', '.') }} đ)
                            </span>
                        @endif
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Trạng thái vận hành</label>
                    <div>
                        @php
                            $trangThai = $khuyenMai->nhan_trang_thai;
                        @endphp
                        @if($trangThai === 'Đang diễn ra')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                Đang diễn ra
                            </span>
                        @elseif($trangThai === 'Tạm ngừng')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                Tạm ngừng
                            </span>
                        @elseif($trangThai === 'Chưa bắt đầu')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                Chưa bắt đầu
                            </span>
                        @elseif($trangThai === 'Đã hết lượt')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                Đã hết lượt
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-100 text-rose-800">
                                Đã hết hạn
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 py-6">
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Thời gian hiệu lực</label>
                    <p class="text-sm text-slate-700">
                        <span class="font-medium text-slate-900">{{ optional($khuyenMai->tu_luc)->format('d/m/Y H:i') }}</span>
                        đến
                        <span class="font-medium text-slate-900">{{ optional($khuyenMai->den_luc)->format('d/m/Y H:i') }}</span>
                    </p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Đối tượng áp dụng</label>
                    <p class="text-sm font-medium text-slate-800">
                        @if($khuyenMai->ap_dung_cho === 'TAT_CA')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800">Mọi đối tượng</span>
                        @elseif($khuyenMai->ap_dung_cho === 'VANG_LAI')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">Khách vãng lai</span>
                        @elseif($khuyenMai->ap_dung_cho === 'THANH_VIEN')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-800 border border-blue-200">Khách thành viên</span>
                        @elseif($khuyenMai->ap_dung_cho === 'CO_DINH')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-purple-50 text-purple-800 border border-purple-200">Khách cố định</span>
                        @else
                            {{ $khuyenMai->ap_dung_cho }}
                        @endif
                    </p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Giá trị đơn hàng tối thiểu</label>
                    <p class="text-base font-semibold text-slate-800">
                        {{ number_format($khuyenMai->don_hang_toi_thieu ?? 0, 0, ',', '.') }} đ
                    </p>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Số lượt sử dụng</label>
                    <p class="text-base font-semibold text-slate-800">
                        {{ number_format($khuyenMai->so_luong_da_dung, 0, ',', '.') }}
                        <span class="text-sm font-normal text-slate-500">
                            / {{ $khuyenMai->so_luong_toi_da ? number_format($khuyenMai->so_luong_toi_da, 0, ',', '.') : 'Không giới hạn' }} lượt
                        </span>
                    </p>
                </div>
            </div>

            @if($khuyenMai->mo_ta)
                <div class="pt-6">
                    <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Mô tả / Ghi chú</label>
                    <p class="text-sm text-slate-700 whitespace-pre-line bg-slate-50 p-4 rounded-xl border border-slate-100">{{ $khuyenMai->mo_ta }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
