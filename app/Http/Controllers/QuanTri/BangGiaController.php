<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Concerns\KiemTraQuyenCoSo;
use App\Http\Controllers\Controller;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DongGiaCoSoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BangGiaController extends Controller
{
    use KiemTraQuyenCoSo;

    /**
     * Hiển thị cấu hình đồng giá 2 mức (Giờ thường / Giờ cao điểm) của cơ sở chứa sân.
     */
    public function index(Request $request, CoSoSan $coSo, San $san, DongGiaCoSoService $dongGiaService): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraLienKetVaQuyen($user, $coSo, $san);

        $dongGiaHienTai = $dongGiaService->layDongGiaHienTai($coSo);
        $danhSachMocCaoDiem = $dongGiaService->danhSachMocCaoDiem($coSo);

        return view('quan-tri.bang-gia.index', compact(
            'coSo',
            'san',
            'dongGiaHienTai',
            'danhSachMocCaoDiem',
        ));
    }

    private function kiemTraLienKetVaQuyen(NguoiDung $user, CoSoSan $coSo, San $san): void
    {
        if ((int) $san->ma_co_so !== (int) $coSo->ma_co_so) {
            abort(404);
        }

        $this->kiemTraQuyenCoSo($user, $coSo);
    }
}
