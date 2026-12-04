<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\ChiTietBanHang;
use App\Models\CoSoSan;
use App\Models\DonBanHang;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\SanPham;
use App\Services\Kho\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Bán hàng POS tại quầy (Bán lẻ & Gộp vào hóa đơn sân đang mở, gỡ hàng, đổi hàng ngang/cao giá).
 */
class PosController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $coSo = $danhSachCoSo->firstWhere('ma_co_so', (int) $request->input('ma_co_so')) ?? $danhSachCoSo->first();

        $sanPhams = $coSo
            ? SanPham::where('ma_co_so', $coSo->ma_co_so)->where('dang_hoat_dong', true)->orderBy('ten_san_pham')->get()
            : collect();

        $donSanDangMo = $coSo
            ? DonDatSan::query()
                ->whereIn('trang_thai', ['DA_XAC_NHAN', 'DA_NHAN_SAN'])
                ->whereHas('chiTietDatSans.san', fn ($q) => $q->where('ma_co_so', $coSo->ma_co_so))
                ->with(['khachHang', 'chiTietDatSans.san'])
                ->latest('ma_don_dat')
                ->limit(30)
                ->get()
            : collect();

        $donBanGanDay = $coSo
            ? DonBanHang::with(['chiTiets', 'donDatSan', 'nhanVien'])
                ->where('ma_co_so', $coSo->ma_co_so)
                ->latest('ma_don_ban')
                ->limit(15)
                ->get()
            : collect();

        $caDangMo = $coSo
            ? app(\App\Services\Kho\CaThuNganService::class)->caDangMo($user, (int) $coSo->ma_co_so)
            : null;

        return view('quan-tri.pos.index', compact('danhSachCoSo', 'coSo', 'sanPhams', 'donSanDangMo', 'donBanGanDay', 'caDangMo'));
    }

    public function banLe(Request $request, PosService $pos): RedirectResponse
    {
        $duLieu = $request->validate([
            'ma_co_so' => ['required', 'integer', 'exists:co_so_san,ma_co_so'],
            'san_pham' => ['required', 'array'],
            'san_pham.*' => ['nullable', 'integer', 'min:0'],
            'phuong_thuc' => ['required', Rule::in(['TIEN_MAT', 'CHUYEN_KHOAN'])],
            'so_dien_thoai_khach' => ['nullable', 'string', 'max:20'],
            'ma_giao_dich' => ['nullable', 'string', 'max:100'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $coSo = CoSoSan::findOrFail((int) $duLieu['ma_co_so']);
        $sdtKhach = preg_replace('/\s+/', '', (string) ($duLieu['so_dien_thoai_khach'] ?? ''));
        $khachHang = $sdtKhach !== '' ? NguoiDung::where('so_dien_thoai', $sdtKhach)->first() : null;
        if ($sdtKhach !== '' && ! $khachHang) {
            return back()->withInput()->with('loi', "Không tìm thấy khách hàng có SĐT {$sdtKhach} để tích điểm.");
        }

        try {
            $donBan = $pos->banLe($coSo, $duLieu['san_pham'], $duLieu['phuong_thuc'], $request->user(), $khachHang, $duLieu['ma_giao_dich'] ?? null, $duLieu['ghi_chu'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        $thongBao = "Đã tạo đơn bán lẻ {$donBan->ma_don_code} (".number_format((float) $donBan->tong_tien, 0, ',', '.').' đ).';
        if ($khachHang) {
            $thongBao .= " Đã ghi nhận tích điểm cho {$khachHang->ho_ten}.";
        }

        return redirect()->route('quan-tri.pos.index', ['ma_co_so' => $coSo->ma_co_so])
            ->with('thanh_cong', $thongBao);
    }

    public function gopDonSan(Request $request, PosService $pos): RedirectResponse
    {
        $duLieu = $request->validate([
            'ma_don_dat' => ['required', 'integer', 'exists:don_dat_san,ma_don_dat'],
            'san_pham' => ['required', 'array'],
            'san_pham.*' => ['nullable', 'integer', 'min:0'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $donSan = DonDatSan::findOrFail((int) $duLieu['ma_don_dat']);

        try {
            $donBan = $pos->gopVaoDonSan($donSan, $duLieu['san_pham'], $request->user(), $duLieu['ghi_chu'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.don-dat-san.show', $donSan)
            ->with('thanh_cong', "Đã gộp đơn hàng {$donBan->ma_don_code} vào đơn sân {$donSan->ma_don_code}.");
    }

    public function goHang(Request $request, DonDatSan $don, ChiTietBanHang $chiTiet, PosService $pos): RedirectResponse
    {
        try {
            $pos->goHangKhoiDonSan($don, $chiTiet, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã gỡ mặt hàng khỏi đơn sân và hoàn trả tồn kho.');
    }

    public function doiHang(Request $request, DonBanHang $donBan, ChiTietBanHang $chiTiet, PosService $pos): RedirectResponse
    {
        $duLieu = $request->validate([
            'ma_san_pham_moi' => ['required', 'integer', 'exists:san_pham,ma_san_pham'],
            'so_luong_moi' => ['required', 'integer', 'min:1'],
            'phuong_thuc' => ['required', Rule::in(['TIEN_MAT', 'CHUYEN_KHOAN'])],
            'ma_giao_dich' => ['nullable', 'string', 'max:100'],
        ]);

        $spMoi = SanPham::findOrFail((int) $duLieu['ma_san_pham_moi']);

        try {
            $ketQua = $pos->doiHangBanLe($donBan, $chiTiet, $spMoi, (int) $duLieu['so_luong_moi'], $duLieu['phuong_thuc'], $request->user(), $duLieu['ma_giao_dich'] ?? null);
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã đổi hàng thành công. Thu chênh lệch: '.number_format($ketQua['chenhLech'], 0, ',', '.').' đ.');
    }
}
