@extends('layouts.quan-tri')

@section('tieu-de', 'Bảng giá: ' . $coSo->ten_co_so)

@section('noi-dung')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
                <span class="text-slate-300">&rsaquo;</span>
                <a href="{{ route('quan-tri.co-so.index') }}" class="hover:text-emerald-600 transition">Cơ sở sân</a>
                <span class="text-slate-300">&rsaquo;</span>
                <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="hover:text-emerald-600 transition">{{ $coSo->ten_co_so }}</a>
                <span class="text-slate-300">&rsaquo;</span>
                <a href="{{ route('quan-tri.san.index', $coSo) }}" class="hover:text-emerald-600 transition">Danh sách sân</a>
                <span class="text-slate-300">&rsaquo;</span>
                <span class="text-emerald-700 font-semibold">Bảng giá: {{ $san->ten_san }}</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900">Bảng giá {{ $coSo->ten_co_so }}</h1>
        </div>

        <a href="{{ route('quan-tri.co-so.index') }}"
           class="inline-flex items-center px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm">
            Quay lại cơ sở &amp; sân
        </a>
    </div>

    @include('quan-tri.partials.form-dong-gia', [
        'coSo' => $coSo,
        'dongGiaHienTai' => $dongGiaHienTai,
        'danhSachMocCaoDiem' => $danhSachMocCaoDiem,
    ])
</div>
@endsection
