<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Services\SaoLuuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sao lưu & Khôi phục CSDL mã hóa AES-256 (chỉ dành cho ADMIN).
 */
class SaoLuuController extends Controller
{
    public function index(SaoLuuService $saoLuu): View
    {
        $danhSach = $saoLuu->danhSachSaoLuu();

        return view('quan-tri.sao-luu.index', compact('danhSach'));
    }

    public function tao(Request $request, SaoLuuService $saoLuu): RedirectResponse
    {
        try {
            $ketQua = $saoLuu->taoBanSaoLuu($request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.sao-luu.index')
            ->with('thanh_cong', "Đã tạo bản sao lưu mã hóa {$ketQua['ten_file']}.");
    }

    public function taiVe(string $tenFile, SaoLuuService $saoLuu): BinaryFileResponse
    {
        try {
            $duongDan = $saoLuu->duongDanAnToan($tenFile);
        } catch (DatSanException) {
            abort(404);
        }

        return response()->download($duongDan, $tenFile);
    }

    public function khoiPhuc(Request $request, string $tenFile, SaoLuuService $saoLuu): RedirectResponse
    {
        $duLieu = $request->validate([
            'mat_khau_admin' => ['required', 'string'],
            'chuoi_xac_nhan' => ['required', 'string'],
        ]);

        try {
            $ketQua = $saoLuu->khoiPhuc($tenFile, $request->user(), $duLieu['mat_khau_admin'], $duLieu['chuoi_xac_nhan']);
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.sao-luu.index')
            ->with('thanh_cong', "Đã khôi phục CSDL từ {$tenFile}. Bản sao lưu an toàn trước khi khôi phục: {$ketQua['banAnToan']}.");
    }

    public function xoa(Request $request, string $tenFile, SaoLuuService $saoLuu): RedirectResponse
    {
        try {
            $saoLuu->xoaBanSaoLuu($tenFile, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', "Đã xóa tệp sao lưu {$tenFile}.");
    }
}
