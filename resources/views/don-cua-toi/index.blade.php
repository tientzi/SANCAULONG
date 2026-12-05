@extends('layouts.khach')

@section('tieu-de', 'Đơn Đặt Sân Của Tôi')

@section('noi-dung')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Đơn đặt sân của tôi</h1>
        </div>
        <a href="{{ route('dat-san.index') }}" class="inline-flex justify-center bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2 rounded-lg text-sm">Đặt sân mới</a>
    </div>

    @include('partials.thong-bao')

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm divide-y divide-gray-100">
        @forelse ($danhSachDon as $don)
            @php
                $tomTatCd = $don->tomTatLichCoDinh();            @endphp
            <a href="{{ route('don-cua-toi.show', $don) }}" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 px-5 py-4 hover:bg-gray-50">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-bold text-emerald-700">{{ $don->ma_don_code }}</span>
                        @if ($tomTatCd)
                            <span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-800 font-semibold text-[11px]">Lịch cố định</span>
                        @endif
                    </div>
                    @if ($tomTatCd)
                        <div class="text-sm text-gray-600 mt-0.5">
                            {{ $tomTatCd['ten_san'] }} - {{ $tomTatCd['tu_ngay']->format('d/m/Y') }} – {{ $tomTatCd['den_ngay']->format('d/m/Y') }} - {{ $tomTatCd['gio_bat_dau'] }}–{{ $tomTatCd['gio_ket_thuc'] }}
                        </div>
                    @else
                        @foreach ($don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']]) as $ct)
                            <div class="text-sm text-gray-600">
                                {{ $ct->san?->ten_san }} - {{ $ct->ngay_choi->format('d/m/Y') }} - {{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}
                            </div>
                        @endforeach
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <span class="font-semibold text-gray-900">{{ number_format((float) $don->tong_thanh_toan, 0, ',', '.') }} đ</span>
                    @include('partials.trang-thai-don', ['don' => $don])
                    <span class="text-xs font-semibold text-emerald-700 hidden sm:inline">Chi tiết &rarr;</span>
                </div>
            </a>
        @empty
            <div class="px-5 py-10 text-center text-gray-500">Bạn chưa có đơn đặt sân nào.</div>
        @endforelse
    </div>

    @if ($danhSachDon->hasPages())
        <div>{{ $danhSachDon->links() }}</div>
    @endif
</div>
@endsection
