<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\CoSoSan;
use App\Models\DanhGia;
use App\Models\HangKhachHang;
use App\Models\NguoiDung;
use App\Models\PhanThuong;
use App\Models\PhieuHoTro;
use App\Services\ChamSoc\DanhGiaVaHoTroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản trị Đánh giá sân & Phiếu hỗ trợ khách hàng.
 */
class ChamSocController extends Controller
{
    public function danhGia(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $maCoSos = $user->coSoDuocQuanLy()->pluck('ma_co_so');

        $danhSach = DanhGia::with(['khachHang', 'coSo', 'donDatSan', 'nguoiPhanHoi'])
            ->whereIn('ma_co_so', $maCoSos)
            ->latest('ma_danh_gia')
            ->paginate(15);

        return view('quan-tri.cham-soc.danh-gia', compact('danhSach'));
    }

    public function phanHoiDanhGia(Request $request, DanhGia $danhGia, DanhGiaVaHoTroService $service): RedirectResponse
    {
        $duLieu = $request->validate(['phan_hoi' => ['required', 'string', 'max:1000']]);

        try {
            $service->phanHoiDanhGia($danhGia, $request->user(), $duLieu['phan_hoi']);
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã gửi phản hồi đánh giá cho khách.');
    }

    public function anHienDanhGia(Request $request, DanhGia $danhGia): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $danhGia->loadMissing('coSo');
        if (! $danhGia->coSo || ! $user->coQuyenTrenCoSo($danhGia->coSo)) {
            abort(403);
        }

        $danhGia->update(['bi_an' => ! $danhGia->bi_an]);

        return back()->with('thanh_cong', $danhGia->bi_an ? 'Đã ẩn đánh giá.' : 'Đã hiện lại đánh giá.');
    }

    public function hoTro(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $maCoSos = $user->coSoDuocQuanLy()->pluck('ma_co_so');

        $query = PhieuHoTro::with(['khachHang', 'coSo', 'donDatSan', 'nhanVienPhuTrach'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where(fn ($q2) => $q2->whereIn('ma_co_so', $maCoSos)->orWhereNull('ma_co_so')));

        if ($request->filled('trang_thai')) {
            $query->where('trang_thai', $request->input('trang_thai'));
        }

        $danhSachPhieu = $query->latest('ngay_cap_nhat')->paginate(15)->withQueryString();

        return view('quan-tri.cham-soc.ho-tro-index', compact('danhSachPhieu'));
    }

    public function xemHoTro(PhieuHoTro $phieu): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        if ($phieu->coSo && ! $user->coQuyenTrenCoSo($phieu->coSo)) {
            abort(403);
        }

        $phieu->load(['khachHang', 'coSo', 'donDatSan', 'tinNhans.nguoiGui']);

        return view('quan-tri.cham-soc.ho-tro-show', compact('phieu'));
    }

    public function traLoiHoTro(Request $request, PhieuHoTro $phieu, DanhGiaVaHoTroService $service): RedirectResponse
    {
        $duLieu = $request->validate([
            'noi_dung' => ['required', 'string', 'max:3000'],
            'trang_thai' => ['nullable', 'in:MOI,DANG_XU_LY,DA_GIAI_QUYET,DONG'],
        ]);

        try {
            $service->traLoiPhieu($phieu, $request->user(), $duLieu['noi_dung'], $duLieu['trang_thai'] ?? null);
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã trả lời phiếu hỗ trợ.');
    }

    // ---- Quản lý Hạng & Phần thưởng Loyalty ----

    public function loyalty(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $maCoSos = $danhSachCoSo->pluck('ma_co_so');

        $cacHang = HangKhachHang::orderBy('diem_toi_thieu')->get();
        $phanThuongs = PhanThuong::with('coSo')
            ->when(! $user->isAdmin(), fn ($q) => $q->where(fn ($q2) => $q2->whereIn('ma_co_so', $maCoSos)->orWhereNull('ma_co_so')))
            ->orderBy('so_diem_can')
            ->get();

        return view('quan-tri.cham-soc.loyalty', compact('cacHang', 'phanThuongs', 'danhSachCoSo'));
    }

    public function luuPhanThuong(Request $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $duLieu = $request->validate([
            'ma_co_so' => ['nullable', 'integer', 'exists:co_so_san,ma_co_so'],
            'ten_phan_thuong' => ['required', 'string', 'max:150'],
            'pham_vi_ap_dung' => ['nullable', Rule::in([PhanThuong::PHAM_VI_SAN, PhanThuong::PHAM_VI_DICH_VU])],
            'so_diem_can' => ['required', 'integer', 'min:1'],
            'loai_giam' => ['required', Rule::in(['PHAN_TRAM', 'SO_TIEN'])],
            'gia_tri_giam' => ['required', 'numeric', 'min:1'],
            'giam_toi_da' => ['nullable', 'numeric', 'min:0'],
            'don_hang_toi_thieu' => ['nullable', 'numeric', 'min:0'],
            'so_ngay_hieu_luc' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        if (! empty($duLieu['ma_co_so'])) {
            $coSo = CoSoSan::findOrFail((int) $duLieu['ma_co_so']);
            if (! $user->coQuyenTrenCoSo($coSo)) {
                abort(403);
            }
        } elseif (! $user->isAdmin()) {
            $coSoDau = $user->coSoDuocQuanLy()->first();
            $duLieu['ma_co_so'] = $coSoDau?->ma_co_so;
        }

        PhanThuong::create([
            'ma_co_so' => $duLieu['ma_co_so'] ?? null,
            'ten_phan_thuong' => trim($duLieu['ten_phan_thuong']),
            'pham_vi_ap_dung' => $duLieu['pham_vi_ap_dung'] ?? PhanThuong::PHAM_VI_SAN,
            'so_diem_can' => (int) $duLieu['so_diem_can'],
            'loai_giam' => $duLieu['loai_giam'],
            'gia_tri_giam' => $duLieu['gia_tri_giam'],
            'giam_toi_da' => $duLieu['giam_toi_da'] ?? null,
            'don_hang_toi_thieu' => $duLieu['don_hang_toi_thieu'] ?? 0,
            'so_ngay_hieu_luc' => (int) $duLieu['so_ngay_hieu_luc'],
            'dang_hoat_dong' => true,
        ]);

        return back()->with('thanh_cong', 'Đã thêm phần thưởng đổi điểm mới.');
    }

    public function capNhatPhanThuong(Request $request, PhanThuong $phanThuong): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        if ($phanThuong->ma_co_so) {
            $coSo = CoSoSan::find($phanThuong->ma_co_so);
            if (! $coSo || ! $user->coQuyenTrenCoSo($coSo)) {
                abort(403);
            }
        } elseif (! $user->isAdmin()) {
            abort(403, 'Chỉ quản trị viên mới được chỉnh sửa phần thưởng toàn hệ thống.');
        }

        $duLieu = $request->validate([
            'ten_phan_thuong' => ['required', 'string', 'max:150'],
            'pham_vi_ap_dung' => ['nullable', Rule::in([PhanThuong::PHAM_VI_SAN, PhanThuong::PHAM_VI_DICH_VU])],
            'so_diem_can' => ['required', 'integer', 'min:1'],
            'gia_tri_giam' => ['required', 'numeric', 'min:1'],
            'so_ngay_hieu_luc' => ['required', 'integer', 'min:1', 'max:365'],
            'dang_hoat_dong' => ['nullable', 'boolean'],
        ]);

        $phanThuong->update([
            'ten_phan_thuong' => trim($duLieu['ten_phan_thuong']),
            'pham_vi_ap_dung' => $duLieu['pham_vi_ap_dung'] ?? ($phanThuong->pham_vi_ap_dung ?: PhanThuong::PHAM_VI_SAN),
            'so_diem_can' => (int) $duLieu['so_diem_can'],
            'gia_tri_giam' => $duLieu['gia_tri_giam'],
            'so_ngay_hieu_luc' => (int) $duLieu['so_ngay_hieu_luc'],
            'dang_hoat_dong' => $request->boolean('dang_hoat_dong'),
        ]);

        return back()->with('thanh_cong', "Đã cập nhật phần thưởng \"{$phanThuong->ten_phan_thuong}\".");
    }

    public function capNhatHang(Request $request, HangKhachHang $hang): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Chỉ quản trị viên mới được điều chỉnh mốc điểm hạng thành viên.');
        }

        $duLieu = $request->validate([
            'ten_hang' => ['required', 'string', 'max:80'],
            'diem_toi_thieu' => ['required', 'integer', 'min:0'],
            'mo_ta' => ['nullable', 'string', 'max:255'],
        ]);

        $hang->update([
            'ten_hang' => trim($duLieu['ten_hang']),
            'diem_toi_thieu' => (int) $duLieu['diem_toi_thieu'],
            'mo_ta' => ! empty($duLieu['mo_ta']) ? trim($duLieu['mo_ta']) : null,
        ]);

        return back()->with('thanh_cong', "Đã cập nhật hạng \"{$hang->ten_hang}\".");
    }
}
