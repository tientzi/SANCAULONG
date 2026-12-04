<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\CaThuNgan;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Services\Kho\CaThuNganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Mở ca và chốt ca tiền mặt (cash_shifts).
 */
class CaThuNganController extends Controller
{
    public function index(Request $request, CaThuNganService $service): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $coSo = $danhSachCoSo->firstWhere('ma_co_so', (int) $request->input('ma_co_so')) ?? $danhSachCoSo->first();

        $caDangMo = $coSo ? $service->caDangMo($user, (int) $coSo->ma_co_so) : null;
        $chiTietCa = $caDangMo ? $service->tinhChiTietCa($caDangMo) : null;

        $lichSuCa = $coSo
            ? CaThuNgan::with(['nhanVien', 'coSo'])
                ->where('ma_co_so', $coSo->ma_co_so)
                ->latest('ma_ca')
                ->paginate(15)
                ->withQueryString()
            : collect();

        return view('quan-tri.ca-thu-ngan.index', compact('danhSachCoSo', 'coSo', 'caDangMo', 'chiTietCa', 'lichSuCa'));
    }

    public function moCa(Request $request, CaThuNganService $service): RedirectResponse
    {
        $duLieu = $request->validate([
            'ma_co_so' => ['required', 'integer', 'exists:co_so_san,ma_co_so'],
            'tien_dau_ca' => ['required', 'numeric', 'min:0'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $coSo = CoSoSan::findOrFail((int) $duLieu['ma_co_so']);

        try {
            $ca = $service->moCa($coSo, $request->user(), (float) $duLieu['tien_dau_ca'], $duLieu['ghi_chu'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.ca-thu-ngan.index', ['ma_co_so' => $coSo->ma_co_so])
            ->with('thanh_cong', "Đã mở ca tiền mặt #{$ca->ma_ca}.");
    }

    public function chotCa(Request $request, CaThuNgan $ca, CaThuNganService $service): RedirectResponse
    {
        $duLieu = $request->validate([
            'tien_thuc_te' => ['required', 'numeric', 'min:0'],
            'ly_do_chenh_lech' => ['nullable', 'string', 'max:500'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->chotCa($ca, $request->user(), (float) $duLieu['tien_thuc_te'], $duLieu['ly_do_chenh_lech'] ?? null, $duLieu['ghi_chu'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.ca-thu-ngan.index', ['ma_co_so' => $ca->ma_co_so])
            ->with('thanh_cong', "Đã chốt ca tiền mặt #{$ca->ma_ca}.");
    }
}
