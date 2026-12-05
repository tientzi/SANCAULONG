@if ($danhSachDichVu->isNotEmpty())
    @php
        $kieuChon = old('kieu_thanh_toan_dich_vu', \App\Models\DonDatSan::KIEU_TT_DICH_VU_TINH_SAU);
    @endphp
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 space-y-3">
        <div>
            <h3 class="font-semibold text-sm text-gray-800">Dịch vụ đi kèm (tùy chọn)</h3>
            <p class="text-xs text-gray-500">Tiền dịch vụ tách riêng, không áp dụng mã giảm giá của tiền sân.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach ($danhSachDichVu as $dv)
                <div class="border border-gray-200 rounded-lg p-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-gray-800 truncate">{{ $dv->ten_dich_vu }}</div>
                        <div class="text-xs text-emerald-700 font-semibold">
                            {{ number_format((float) $dv->don_gia, 0, ',', '.') }} đ / {{ $dv->don_vi }}
                        </div>
                        @if ($dv->mo_ta)
                            <div class="text-[11px] text-gray-400 truncate">{{ $dv->mo_ta }}</div>
                        @endif
                    </div>
                    <div class="w-20 shrink-0">
                        <input
                            type="number"
                            name="dich_vu[{{ $dv->ma_dich_vu }}]"
                            value="{{ old('dich_vu.'.$dv->ma_dich_vu, 0) }}"
                            min="0"
                            max="100"
                            step="{{ $dv->cach_tinh === \App\Models\DichVu::CACH_TINH_THEO_GIO ? '0.5' : '1' }}"
                            data-don-gia="{{ (float) $dv->don_gia }}"
                            data-ten-truong="{{ $dv->ten_dich_vu }}"
                            data-ten-dich-vu="{{ $dv->ten_dich_vu }}"
                            class="w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm text-center input-dich-vu"
                            aria-label="Số lượng {{ $dv->ten_dich_vu }}"
                        >
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-3 border-t border-gray-100 space-y-2">
            <div class="text-xs font-semibold text-gray-700">Chọn phương án thanh toán khi đặt có dịch vụ:</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-gray-700">
                <label class="flex items-start gap-2.5 p-3 rounded-lg border border-gray-200 hover:border-emerald-400 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/60 cursor-pointer transition">
                    <input type="radio" name="kieu_thanh_toan_dich_vu" value="{{ \App\Models\DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC }}" @checked($kieuChon === \App\Models\DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC) class="mt-0.5 text-emerald-600">
                    <span>
                        <strong class="block text-gray-900">Option 1: Thanh toán toàn bộ sân + dịch vụ</strong>
                        <span class="text-gray-500">Gộp cả tiền sân và dịch vụ thanh toán trước (nếu cọc = 50% sân + 100% dịch vụ).</span>
                    </span>
                </label>
                <label class="flex items-start gap-2.5 p-3 rounded-lg border border-gray-200 hover:border-emerald-400 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/60 cursor-pointer transition">
                    <input type="radio" name="kieu_thanh_toan_dich_vu" value="{{ \App\Models\DonDatSan::KIEU_TT_DICH_VU_TINH_SAU }}" @checked($kieuChon === \App\Models\DonDatSan::KIEU_TT_DICH_VU_TINH_SAU) class="mt-0.5 text-emerald-600">
                    <span>
                        <strong class="block text-gray-900">Option 2: Chỉ thanh toán tiền sân, dịch vụ tới nơi trả</strong>
                        <span class="text-gray-500">Chỉ cần thanh toán / cọc tiền sân trước; tiền dịch vụ thanh toán tại quầy khi tới sân.</span>
                    </span>
                </label>
            </div>
        </div>
    </div>
@endif
