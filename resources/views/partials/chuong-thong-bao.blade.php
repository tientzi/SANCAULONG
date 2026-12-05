@php
    $nguoiDungHienTai = Auth::user();
    $duLieuChuong = $nguoiDungHienTai
        ? \Illuminate\Support\Facades\Cache::remember(
            \App\Services\ThongBaoService::cacheKey((int) $nguoiDungHienTai->ma_nguoi_dung),
            20,
            fn () => [
                'chuaDoc' => $nguoiDungHienTai->unreadNotifications()->count(),
                'ganDay' => $nguoiDungHienTai->notifications()->limit(5)->get()->map(fn ($tb) => [
                    'id' => (string) $tb->id,
                    'tieu_de' => (string) ($tb->data['tieu_de'] ?? 'Thông báo'),
                    'noi_dung' => (string) ($tb->data['noi_dung'] ?? ''),
                    'chua_doc' => $tb->read_at === null,
                    'thoi_gian' => (string) ($tb->created_at?->diffForHumans() ?? ''),
                ])->all(),
            ]
        )
        : ['chuaDoc' => 0, 'ganDay' => []];
    $soThongBaoChuaDoc = (int) ($duLieuChuong['chuaDoc'] ?? 0);
    $thongBaoGanDay = is_array($duLieuChuong['ganDay'] ?? null) ? $duLieuChuong['ganDay'] : [];
@endphp

@if ($nguoiDungHienTai)
    <details class="relative">
        <summary class="list-none cursor-pointer relative inline-flex items-center justify-center w-9 h-9 rounded-full text-gray-600 hover:text-emerald-600 hover:bg-gray-100 transition" title="Thông báo">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            @if ($soThongBaoChuaDoc > 0)
                <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center leading-none">
                    {{ $soThongBaoChuaDoc > 9 ? '9+' : $soThongBaoChuaDoc }}
                </span>
            @endif
        </summary>

        <div class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-lg border border-gray-200 z-50 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <span class="font-semibold text-sm text-gray-800">
                    Thông báo @if ($soThongBaoChuaDoc > 0) <span class="text-rose-600">({{ $soThongBaoChuaDoc }})</span> @endif
                </span>
                @if ($soThongBaoChuaDoc > 0)
                    <form method="POST" action="{{ route('thong-bao.doc-tat-ca') }}">
                        @csrf
                        <button type="submit" class="text-xs text-emerald-700 hover:underline font-medium cursor-pointer">Đọc tất cả</button>
                    </form>
                @endif
            </div>

            <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                @forelse ($thongBaoGanDay as $tb)
                    <form method="POST" action="{{ route('thong-bao.da-doc', $tb['id']) }}" class="block">
                        @csrf
                        <input type="hidden" name="mo" value="1">
                        <button type="submit" class="w-full text-left px-4 py-3 hover:bg-gray-50 transition cursor-pointer {{ ! empty($tb['chua_doc']) ? 'bg-emerald-50/60' : '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-sm font-semibold text-gray-800">{{ $tb['tieu_de'] }}</span>
                                @if (! empty($tb['chua_doc']))
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 mt-1.5 shrink-0"></span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-600 mt-0.5 line-clamp-2">{{ $tb['noi_dung'] }}</p>
                            <div class="text-[11px] text-gray-400 mt-1">{{ $tb['thoi_gian'] }}</div>
                        </button>
                    </form>
                @empty
                    <div class="px-4 py-6 text-center text-sm text-gray-500">Chưa có thông báo nào.</div>
                @endforelse
            </div>

            <div class="px-4 py-2.5 bg-gray-50 border-t border-gray-100 text-center">
                <a href="{{ route('thong-bao.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Xem tất cả thông báo</a>
            </div>
        </div>
    </details>
@endif
