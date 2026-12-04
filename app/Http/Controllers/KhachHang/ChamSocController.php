<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\CoSoSan;
use App\Models\DanhSachCho;
use App\Models\DonDatSan;
use App\Models\GiaoDichDiem;
use App\Models\HangKhachHang;
use App\Models\KhuyenMai;
use App\Models\PhanThuong;
use App\Models\PhieuHoTro;
use App\Models\San;
use App\Services\ChamSoc\DanhGiaVaHoTroService;
use App\Services\ChamSoc\DanhSachChoService;
use App\Services\ChamSoc\TichDiemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Các chức năng chăm sóc & giữ chân khách hàng: Danh sách chờ, Tích điểm & Đổi thưởng, Đánh giá sân, Phiếu hỗ trợ.
 */
class ChamSocController extends Controller
{
    // ---- 1. Danh sách chờ (Waitlist) ----

    public function danhSachCho(Request $request): View
    {
        $danhSachCoSo = CoSoSan::with(['sans' => fn ($q) => $q->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->orderBy('so_san')])
            ->where('dang_hoat_dong', true)
            ->orderBy('ten_co_so')
            ->get();

        $danhSach = DanhSachCho::with(['coSo', 'san'])
            ->where('ma_khach_hang', $request->user()->ma_nguoi_dung)
            ->latest('ma_cho')
            ->paginate(15);

        return view('cham-soc.danh-sach-cho', compact('danhSachCoSo', 'danhSach'));
    }

    public function dangKyCho(Request $request, DanhSachChoService $service): RedirectResponse
    {
        $duLieu = $request->validate([
            'ma_co_so' => ['required', 'integer', 'exists:co_so_san,ma_co_so'],
            'ma_san' => ['nullable', 'integer', 'exists:san,ma_san'],
            'ngay_choi' => ['required', 'date_format:Y-m-d'],
            'gio_bat_dau' => ['required', 'regex:/^\d{2}:(00|30)$/'],
            'gio_ket_thuc' => ['required', 'regex:/^\d{2}:(00|30)$/'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $coSo = CoSoSan::findOrFail((int) $duLieu['ma_co_so']);
        $san = ! empty($duLieu['ma_san']) ? San::find((int) $duLieu['ma_san']) : null;

        try {
            $service->dangKy($request->user(), $coSo, $san, $duLieu['ngay_choi'], $duLieu['gio_bat_dau'], $duLieu['gio_ket_thuc'], $duLieu['ghi_chu'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('danh-sach-cho.index')->with('thanh_cong', 'Đã đăng ký danh sách chờ! Hệ thống sẽ gửi thông báo ngay khi có sân trống.');
    }

    public function huyCho(Request $request, DanhSachCho $cho, DanhSachChoService $service): RedirectResponse
    {
        try {
            $service->huy($cho, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã hủy yêu cầu chờ.');
    }

    // ---- 2. Tích điểm & Đổi thưởng (Loyalty) ----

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

    // ---- 3. Đánh giá sân ----

    public function guiDanhGia(Request $request, DonDatSan $don, DanhGiaVaHoTroService $service): RedirectResponse
    {
        $duLieu = $request->validate([
            'so_sao' => ['required', 'integer', 'between:1,5'],
            'nhan_xet' => ['nullable', 'string', 'max:1000'],
            'hinh_anhs' => ['nullable', 'array', 'max:3'],
            'hinh_anhs.*' => ['image', 'max:3072'],
        ]);

        $anhPaths = [];
        if ($request->hasFile('hinh_anhs')) {
            foreach ($request->file('hinh_anhs') as $file) {
                $anhPaths[] = $file->store('danh-gia', 'public');
            }
        }

        try {
            $service->taoDanhGia($don, $request->user(), (int) $duLieu['so_sao'], $duLieu['nhan_xet'] ?? null, $anhPaths);
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('don-cua-toi.show', $don)->with('thanh_cong', 'Cảm ơn bạn đã gửi đánh giá cho cơ sở!');
    }

    // ---- 4. Phiếu hỗ trợ ----

    public function hoTro(Request $request): View
    {
        $khach = $request->user();
        $danhSachPhieu = PhieuHoTro::with(['coSo', 'donDatSan'])
            ->where('ma_khach_hang', $khach->ma_nguoi_dung)
            ->latest('ma_phieu')
            ->paginate(15);

        $donGanDay = DonDatSan::where('ma_khach_hang', $khach->ma_nguoi_dung)->latest('ma_don_dat')->limit(20)->get();
        $danhSachCoSo = CoSoSan::where('dang_hoat_dong', true)->orderBy('ten_co_so')->get();

        return view('cham-soc.ho-tro-index', compact('danhSachPhieu', 'donGanDay', 'danhSachCoSo'));
    }

    public function taoPhieuHoTro(Request $request, DanhGiaVaHoTroService $service): RedirectResponse
    {
        $duLieu = $request->validate([
            'tieu_de' => ['required', 'string', 'max:200'],
            'noi_dung' => ['required', 'string', 'max:3000'],
            'ma_don_dat' => ['nullable', 'integer', 'exists:don_dat_san,ma_don_dat'],
            'ma_co_so' => ['nullable', 'integer', 'exists:co_so_san,ma_co_so'],
        ]);

        $don = ! empty($duLieu['ma_don_dat']) ? DonDatSan::find((int) $duLieu['ma_don_dat']) : null;
        $coSo = ! empty($duLieu['ma_co_so']) ? CoSoSan::find((int) $duLieu['ma_co_so']) : null;

        try {
            $phieu = $service->taoPhieuHoTro($request->user(), $duLieu['tieu_de'], $duLieu['noi_dung'], $don, $coSo);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('ho-tro.show', $phieu)->with('thanh_cong', "Đã gửi phiếu hỗ trợ {$phieu->ma_phieu_code}.");
    }

    public function xemPhieuHoTro(Request $request, PhieuHoTro $phieu): View
    {
        if ((int) $phieu->ma_khach_hang !== (int) $request->user()->ma_nguoi_dung) {
            abort(404);
        }

        $phieu->load(['coSo', 'donDatSan', 'tinNhans.nguoiGui']);

        return view('cham-soc.ho-tro-show', compact('phieu'));
    }

    public function traLoiPhieu(Request $request, PhieuHoTro $phieu, DanhGiaVaHoTroService $service): RedirectResponse
    {
        $duLieu = $request->validate(['noi_dung' => ['required', 'string', 'max:3000']]);

        try {
            $service->traLoiPhieu($phieu, $request->user(), $duLieu['noi_dung']);
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã gửi phản hồi.');
    }
}
