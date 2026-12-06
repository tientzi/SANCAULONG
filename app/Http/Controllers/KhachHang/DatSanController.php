<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\DatSanRequest;
use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\LuoiGioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller trang đặt sân trực tuyến cho khách hàng: xem lưới giờ trống và tạo đơn giữ chỗ.
 */
class DatSanController extends Controller
{
    /**
     * Hiển thị lưới khung giờ đặt sân theo cơ sở, ngày chơi cùng dịch vụ và khoảng giá tham khảo.
     */
    public function index(Request $request, LuoiGioService $luoiGio, GiaiPhongGiuChoService $giaiPhong): View
    {
        // Giải phóng các đơn giữ chỗ quá hạn trước khi dựng lưới giờ
        $giaiPhong->giaiPhongNeuCan();

        // Lấy danh sách cơ sở hoạt động và dựng lưới giờ cho ngày đã chọn
        $danhSachCoSo = CoSoSan::query()
            ->where('dang_hoat_dong', true)
            ->whereHas('sans', fn ($q) => $q->where('trang_thai', 'HOAT_DONG'))
            ->orderBy('ten_co_so')
            ->get();

        $coSo = $danhSachCoSo->firstWhere('ma_co_so', (int) $request->input('ma_co_so')) ?? $danhSachCoSo->first();
        $ngay = $luoiGio->chuanHoaNgay($request->input('ngay'));
        $luoi = $coSo ? $luoiGio->dungLuoi($coSo, $ngay) : null;
        $cacNgay = $luoiGio->cacNgayDatDuoc();
        $danhSachDichVu = $coSo
            ? DichVu::where('ma_co_so', $coSo->ma_co_so)->where('dang_hoat_dong', true)->orderBy('ten_dich_vu')->get()
            : collect();

        // Lấy khoảng giá tham khảo (thấp nhất - cao nhất) của cơ sở đang chọn
        $khoangGiaSan = null;
        if ($coSo) {
            $giaStats = BangGiaSan::query()
                ->where('dang_hoat_dong', true)
                ->whereHas('san', fn ($q) => $q->where('ma_co_so', $coSo->ma_co_so)->where('trang_thai', 'HOAT_DONG'))
                ->selectRaw('MIN(gia_moi_gio) as gia_min, MAX(gia_moi_gio) as gia_max')
                ->first();
            if ($giaStats && $giaStats->gia_min !== null) {
                $khoangGiaSan = [
                    'min' => (float) $giaStats->gia_min,
                    'max' => (float) $giaStats->gia_max,
                ];
            }
        }

        return view('dat-san.index', compact('danhSachCoSo', 'coSo', 'ngay', 'luoi', 'cacNgay', 'danhSachDichVu', 'khoangGiaSan'));
    }

    /**
     * Chuyển đổi các ô giờ khách chọn và tạo đơn đặt sân giữ chỗ trong 15 phút.
     */
    public function store(DatSanRequest $request, DatSanService $datSan): RedirectResponse
    {
        $duLieu = $request->validated();

        // Quy đổi từng ô "maSan|HH:MM" (30 phút) thành đối tượng khung giờ đặt
        $khungGios = array_map(function (string $o) use ($duLieu) {
            [$maSan, $gio] = explode('|', $o);
            [$h, $p] = array_map('intval', explode(':', $gio));
            $ketThuc = $h * 60 + $p + LuoiGioService::BUOC_PHUT;

            return new KhungGioDat((int) $maSan, $duLieu['ngay'], $gio, sprintf('%02d:%02d', intdiv($ketThuc, 60), $ketThuc % 60));
        }, $duLieu['o']);

        // Tạo đơn giữ chỗ qua DatSanService
        try {
            $don = $datSan->taoDonGiuCho(
                $request->user(),
                $khungGios,
                $duLieu['ma_khuyen_mai'] ?? null,
                null,
                DatSanService::GIU_CHO_15_PHUT,
                $duLieu['ghi_chu'] ?? null,
                $duLieu['dich_vu'] ?? [],
                $duLieu['kieu_thanh_toan_dich_vu'] ?? DonDatSan::KIEU_TT_DICH_VU_TINH_SAU,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('don-cua-toi.show', $don)
            ->with('thanh_cong', 'Đã giữ chỗ! Vui lòng thanh toán trong '.DatSanService::SO_PHUT_GIU_CHO.' phút để chốt sân.');
    }
}
