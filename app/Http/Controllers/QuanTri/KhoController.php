<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\BienDongKho;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\NhaCungCap;
use App\Models\PhieuNhap;
use App\Models\SanPham;
use App\Services\Kho\KhoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý Sản phẩm bán lẻ, Nhà cung cấp, Phiếu nhập kho & Điều chỉnh tồn kho.
 */
class KhoController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $coSo = $danhSachCoSo->firstWhere('ma_co_so', (int) $request->input('ma_co_so')) ?? $danhSachCoSo->first();

        $sanPhams = $coSo
            ? SanPham::where('ma_co_so', $coSo->ma_co_so)->orderBy('ten_san_pham')->get()
            : collect();
        $nhaCungCaps = $coSo
            ? NhaCungCap::where('ma_co_so', $coSo->ma_co_so)->orderBy('ten_ncc')->get()
            : collect();
        $phieuNhaps = $coSo
            ? PhieuNhap::with(['nhaCungCap', 'nguoiNhap', 'chiTiets.sanPham'])
                ->where('ma_co_so', $coSo->ma_co_so)
                ->latest('ma_phieu_nhap')
                ->limit(15)
                ->get()
            : collect();
        $bienDongs = $coSo
            ? BienDongKho::with(['sanPham', 'nguoiThucHien'])
                ->where('ma_co_so', $coSo->ma_co_so)
                ->latest('ma_bien_dong')
                ->limit(20)
                ->get()
            : collect();

        return view('quan-tri.kho.index', compact('danhSachCoSo', 'coSo', 'sanPhams', 'nhaCungCaps', 'phieuNhaps', 'bienDongs'));
    }

    public function luuSanPham(Request $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $maCoSo = (int) $request->input('ma_co_so');
        $coSo = CoSoSan::findOrFail($maCoSo);
        if (! $user->coQuyenTrenCoSo($coSo)) {
            abort(403);
        }

        $duLieu = $request->validate([
            'ma_co_so' => ['required', 'integer'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('san_pham', 'sku')->where('ma_co_so', $maCoSo)],
            'ten_san_pham' => ['required', 'string', 'max:150'],
            'don_vi' => ['required', 'string', 'max:50'],
            'gia_ban' => ['required', 'numeric', 'min:0'],
            'ton_toi_thieu' => ['nullable', 'integer', 'min:0'],
        ]);

        SanPham::create([
            'ma_co_so' => $maCoSo,
            'sku' => strtoupper(trim($duLieu['sku'])),
            'ten_san_pham' => trim($duLieu['ten_san_pham']),
            'don_vi' => trim($duLieu['don_vi']),
            'gia_ban' => $duLieu['gia_ban'],
            'gia_von' => 0,
            'ton_kho' => 0,
            'ton_toi_thieu' => (int) ($duLieu['ton_toi_thieu'] ?? 5),
            'dang_hoat_dong' => true,
        ]);

        return redirect()->route('quan-tri.kho.index', ['ma_co_so' => $maCoSo])->with('thanh_cong', 'Đã thêm sản phẩm mới.');
    }

    public function capNhatSanPham(Request $request, SanPham $sanPham): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $coSo = CoSoSan::findOrFail($sanPham->ma_co_so);
        if (! $user->coQuyenTrenCoSo($coSo)) {
            abort(403);
        }

        $duLieu = $request->validate([
            'ten_san_pham' => ['required', 'string', 'max:150'],
            'don_vi' => ['required', 'string', 'max:50'],
            'gia_ban' => ['required', 'numeric', 'min:0'],
            'ton_toi_thieu' => ['nullable', 'integer', 'min:0'],
            'dang_hoat_dong' => ['nullable', 'boolean'],
        ]);

        $sanPham->update([
            'ten_san_pham' => trim($duLieu['ten_san_pham']),
            'don_vi' => trim($duLieu['don_vi']),
            'gia_ban' => $duLieu['gia_ban'],
            'ton_toi_thieu' => (int) ($duLieu['ton_toi_thieu'] ?? $sanPham->ton_toi_thieu),
            'dang_hoat_dong' => $request->boolean('dang_hoat_dong'),
        ]);

        return back()->with('thanh_cong', "Đã cập nhật sản phẩm \"{$sanPham->ten_san_pham}\".");
    }

    public function luuNhaCungCap(Request $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $coSo = CoSoSan::findOrFail((int) $request->input('ma_co_so'));
        if (! $user->coQuyenTrenCoSo($coSo)) {
            abort(403);
        }

        $duLieu = $request->validate([
            'ma_co_so' => ['required', 'integer'],
            'ten_ncc' => ['required', 'string', 'max:150'],
            'so_dien_thoai' => ['nullable', 'string', 'max:20'],
            'dia_chi' => ['nullable', 'string', 'max:500'],
        ]);

        NhaCungCap::create($duLieu + ['dang_hoat_dong' => true]);

        return redirect()->route('quan-tri.kho.index', ['ma_co_so' => $coSo->ma_co_so])->with('thanh_cong', 'Đã thêm nhà cung cấp.');
    }

    public function capNhatNhaCungCap(Request $request, NhaCungCap $nhaCungCap): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $coSo = CoSoSan::findOrFail($nhaCungCap->ma_co_so);
        if (! $user->coQuyenTrenCoSo($coSo)) {
            abort(403);
        }

        $duLieu = $request->validate([
            'ten_ncc' => ['required', 'string', 'max:150'],
            'so_dien_thoai' => ['nullable', 'string', 'max:20'],
            'dia_chi' => ['nullable', 'string', 'max:500'],
            'dang_hoat_dong' => ['nullable', 'boolean'],
        ]);

        $nhaCungCap->update([
            'ten_ncc' => trim($duLieu['ten_ncc']),
            'so_dien_thoai' => ! empty($duLieu['so_dien_thoai']) ? trim($duLieu['so_dien_thoai']) : null,
            'dia_chi' => ! empty($duLieu['dia_chi']) ? trim($duLieu['dia_chi']) : null,
            'dang_hoat_dong' => $request->boolean('dang_hoat_dong'),
        ]);

        return back()->with('thanh_cong', "Đã cập nhật nhà cung cấp \"{$nhaCungCap->ten_ncc}\".");
    }

    public function nhapKho(Request $request, KhoService $kho): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $coSo = CoSoSan::findOrFail((int) $request->input('ma_co_so'));
        $duLieu = $request->validate([
            'ma_co_so' => ['required', 'integer'],
            'ma_ncc' => ['nullable', 'integer', 'exists:nha_cung_cap,ma_ncc'],
            'phuong_thuc_thanh_toan' => ['required', Rule::in(['TIEN_MAT', 'CHUYEN_KHOAN'])],
            'ma_san_pham' => ['required_without:dong_nhap', 'nullable', 'integer', 'exists:san_pham,ma_san_pham'],
            'so_luong' => ['required_without:dong_nhap', 'nullable', 'integer', 'min:1'],
            'don_gia_nhap' => ['required_without:dong_nhap', 'nullable', 'numeric', 'min:0'],
            'dong_nhap' => ['required_without:ma_san_pham', 'nullable', 'array', 'min:1'],
            'dong_nhap.*.ma_san_pham' => ['required_with:dong_nhap', 'integer', 'exists:san_pham,ma_san_pham'],
            'dong_nhap.*.so_luong' => ['required_with:dong_nhap', 'integer', 'min:1'],
            'dong_nhap.*.don_gia_nhap' => ['required_with:dong_nhap', 'numeric', 'min:0'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $ncc = ! empty($duLieu['ma_ncc']) ? NhaCungCap::find($duLieu['ma_ncc']) : null;
        $danhSachDong = ! empty($duLieu['dong_nhap'])
            ? array_map(fn (array $d) => [
                'ma_san_pham' => (int) $d['ma_san_pham'],
                'so_luong' => (int) $d['so_luong'],
                'don_gia_nhap' => (float) $d['don_gia_nhap'],
            ], $duLieu['dong_nhap'])
            : [[
                'ma_san_pham' => (int) $duLieu['ma_san_pham'],
                'so_luong' => (int) $duLieu['so_luong'],
                'don_gia_nhap' => (float) $duLieu['don_gia_nhap'],
            ]];

        try {
            $phieu = $kho->nhapKho(
                $coSo,
                $ncc,
                $danhSachDong,
                $duLieu['phuong_thuc_thanh_toan'],
                $user,
                $duLieu['ghi_chu'] ?? null,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.kho.index', ['ma_co_so' => $coSo->ma_co_so])
            ->with('thanh_cong', "Đã lập phiếu nhập {$phieu->ma_phieu_code} và cập nhật giá vốn bình quân.");
    }

    public function dieuChinhTon(Request $request, SanPham $sanPham, KhoService $kho): RedirectResponse
    {
        $duLieu = $request->validate([
            'so_luong_thay_doi' => ['required', 'integer', 'not_in:0'],
            'ghi_chu' => ['required', 'string', 'max:500'],
        ]);

        try {
            $kho->dieuChinhTon($sanPham, (int) $duLieu['so_luong_thay_doi'], $duLieu['ghi_chu'], $request->user());
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', "Đã điều chỉnh tồn kho cho \"{$sanPham->ten_san_pham}\".");
    }
}
