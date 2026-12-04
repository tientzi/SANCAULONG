@extends('layouts.quan-tri')

@section('tieu-de', 'Ma Trận Phân Quyền - Quản Trị')

@section('noi-dung')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Phân quyền động theo vai trò</h2>
        <p class="text-sm text-gray-500 mt-1">Bật/tắt quyền chi tiết cho Chủ sân (OWNER), Nhân viên (STAFF) và Thu ngân (CASHIER). Quản trị viên (ADMIN) luôn giữ toàn quyền.</p>
    </div>

    <form method="POST" action="{{ route('quan-tri.phan-quyen.cap-nhat') }}" class="space-y-6">
        @csrf
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left">Nhóm / Quyền</th>
                        @foreach ($vaiTros as $vt)
                            <th class="px-4 py-3 text-center">{{ $vt->ten_vai_tro }}<div class="font-mono text-[10px] text-gray-400">{{ $vt->ma_code }}</div></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($nhomQuyen as $tenNhom => $cacQuyen)
                        <tr class="bg-slate-50">
                            <td colspan="{{ $vaiTros->count() + 1 }}" class="px-4 py-2 text-xs font-bold uppercase text-slate-700">{{ $tenNhom }}</td>
                        </tr>
                        @foreach ($cacQuyen as $q)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-gray-900">{{ $q->ten_quyen }}</div>
                                    <div class="text-xs text-gray-500"><span class="font-mono">{{ $q->ma_code }}</span> — {{ $q->mo_ta }}</div>
                                </td>
                                @foreach ($vaiTros as $vt)
                                    @php $coQuyen = $vt->quyens->contains('ma_quyen', $q->ma_quyen); @endphp
                                    <td class="px-4 py-2.5 text-center">
                                        <input type="checkbox" name="quyen[{{ $vt->ma_vai_tro }}][]" value="{{ $q->ma_quyen }}" @checked($coQuyen) class="w-4 h-4 accent-emerald-600 cursor-pointer">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm cursor-pointer">
            Lưu ma trận phân quyền
        </button>
    </form>
</div>
@endsection
