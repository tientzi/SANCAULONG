<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\GiaoDichDiem;
use App\Models\HangKhachHang;
use App\Models\KhuyenMai;
use App\Models\PhanThuong;
use App\Services\ChamSoc\TichDiemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Các chức năng chăm sóc & giữ chân khách hàng: Tích điểm & Đổi thưởng.
 */
class ChamSocController extends Controller
{
    // ---- 1. Tích điểm & Đổi thưởng (Loyalty) ----

    public function tichDiem(Request $request, TichDiemService $service): View
    {
        $khach = $request->user();
        $hoSo = $service->hoSoKhach($khach)->load('hang');
        $cacHang = HangKhachHang::orderBy('diem_toi_thieu')->get();
        $phanThuongs = PhanThuong::with('coSo')->where('dang_hoat_dong', true)->orderBy('so_diem_can')->get();
        $vouchers = KhuyenMai::where('ma_khach_hang', $khach->ma_nguoi_dung)->latest('ma_khuyen_mai')->limit(20)->get();
        $lichSuDiem = GiaoDichDiem::where('ma_khach_hang', $khach->ma_nguoi_dung)->latest('ma_giao_dich_diem')->paginate(15);

        return view('cham-soc.tich-diem', compact('hoSo', 'cacHang', 'phanThuongs', 'vouchers', 'lichSuDiem'));
    }

    public function doiThuong(Request $request, PhanThuong $phanThuong, TichDiemService $service): RedirectResponse
    {
        try {
            $voucher = $service->doiThuong($request->user(), $phanThuong);
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('tich-diem.index')->with('thanh_cong', "Đổi thưởng thành công! Mã voucher của bạn là {$voucher->ma_code}.");
    }
}
