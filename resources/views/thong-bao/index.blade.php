@extends($layout)

@section('tieu-de', 'Thông báo')

@section('noi-dung')
<div class="{{ $layout === 'layouts.khach' ? 'max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8' : '' }} space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Thông báo của tôi</h1>
            <p class="text-sm text-gray-500 mt-0.5">
                @if ($soChuaDoc > 0)
                    Bạn có <strong>{{ $soChuaDoc }}</strong> thông báo chưa đọc.
                @else
                    Bạn đã đọc hết tất cả thông báo.
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('thong-bao.index') }}" class="px-3 py-1.5 rounded-lg text-sm font-medium border {{ ! $chiChuaDoc ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                Tất cả
            </a>
            <a href="{{ route('thong-bao.index', ['chua_doc' => 1]) }}" class="px-3 py-1.5 rounded-lg text-sm font-medium border {{ $chiChuaDoc ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                Chưa đọc ({{ $soChuaDoc }})
            </a>
            @if ($soChuaDoc > 0)
                <form method="POST" action="{{ route('thong-bao.doc-tat-ca') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-sm font-medium bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer">
                        Đánh dấu tất cả đã đọc
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if ($layout === 'layouts.khach')
        @include('partials.thong-bao')
    @endif

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm divide-y divide-gray-100 overflow-hidden">
        @forelse ($danhSachThongBao as $tb)
            <div class="p-4 sm:p-5 flex items-start justify-between gap-4 {{ $tb->read_at === null ? 'bg-emerald-50/50' : '' }}">
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2">
                        @if ($tb->read_at === null)
                            <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span>
                        @endif
                        <h2 class="font-semibold text-gray-900 text-sm sm:text-base">{{ $tb->data['tieu_de'] ?? 'Thông báo' }}</h2>
                    </div>
                    <p class="text-sm text-gray-600">{{ $tb->data['noi_dung'] ?? '' }}</p>
                    <div class="text-xs text-gray-400">{{ $tb->created_at?->format('H:i d/m/Y') }}</div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if (! empty($tb->data['lien_ket']))
                        <form method="POST" action="{{ route('thong-bao.da-doc', $tb->id) }}">
                            @csrf
                            <input type="hidden" name="mo" value="1">
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">
                                Xem chi tiết
                            </button>
                        </form>
                    @elseif ($tb->read_at === null)
                        <form method="POST" action="{{ route('thong-bao.da-doc', $tb->id) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-medium border border-gray-200 hover:bg-gray-50 text-gray-700 cursor-pointer">
                                Đã đọc
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-sm text-gray-500">Không có thông báo nào.</div>
        @endforelse
    </div>

    <div>
        {{ $danhSachThongBao->links() }}
    </div>
</div>
@endsection
