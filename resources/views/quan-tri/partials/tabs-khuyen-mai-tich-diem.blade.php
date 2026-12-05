@php
    $nguoiDungTab = Auth::user();
    $xemKm = $nguoiDungTab->coQuyen('bang_gia.quan_ly', 'don.van_hanh');
    $xemLoyalty = $nguoiDungTab->coQuyen('cham_soc.xu_ly', 'bang_gia.quan_ly');
    $laKm = request()->routeIs('quan-tri.khuyen-mai.*');
    $laLoyalty = request()->routeIs('quan-tri.loyalty.*');
    $tabLoyalty = request('tab', 'phan-thuong');
@endphp

<div class="inline-flex flex-wrap gap-1 bg-white border border-gray-200 rounded-xl p-1 shadow-xs" role="tablist" aria-label="Khuyến mãi & Tích điểm">
    @if ($xemKm)
        <a
            href="{{ route('quan-tri.khuyen-mai.index') }}"
            role="tab"
            aria-selected="{{ $laKm ? 'true' : 'false' }}"
            class="px-3.5 py-1.5 rounded-lg text-sm font-medium transition {{ $laKm ? 'bg-slate-900 text-white' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}"
        >
            Mã khuyến mãi
        </a>
    @endif
    @if ($xemLoyalty)
        <a
            href="{{ route('quan-tri.loyalty.index', ['tab' => 'phan-thuong']) }}"
            role="tab"
            aria-selected="{{ $laLoyalty && $tabLoyalty !== 'hang' ? 'true' : 'false' }}"
            class="px-3.5 py-1.5 rounded-lg text-sm font-medium transition {{ $laLoyalty && $tabLoyalty !== 'hang' ? 'bg-slate-900 text-white' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}"
        >
            Phần thưởng
        </a>
        <a
            href="{{ route('quan-tri.loyalty.index', ['tab' => 'hang']) }}"
            role="tab"
            aria-selected="{{ $laLoyalty && $tabLoyalty === 'hang' ? 'true' : 'false' }}"
            class="px-3.5 py-1.5 rounded-lg text-sm font-medium transition {{ $laLoyalty && $tabLoyalty === 'hang' ? 'bg-slate-900 text-white' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}"
        >
            Hạng khách
        </a>
    @endif
</div>
