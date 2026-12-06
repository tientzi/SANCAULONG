<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\HuyDonRequest;
use App\Models\DonDatSan;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\VietQrService;
use App\Services\DatSan\XacNhanThanhToanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Khách xem các đơn của mình, quét mã VietQR để thanh toán và tự hủy đơn.
 */
class DonCuaToiController extends Controller
{
    public function index(Request $request, GiaiPhongGiuChoService $giaiPhong): View
    {
        $giaiPhong->giaiPhongNeuCan();

        $danhSachDon = DonDatSan::query()
            ->where('ma_khach_hang', $request->user()->ma_nguoi_dung)
            ->with(['chiTietDatSans.san.coSo'])
            ->orderByDesc('ma_don_dat')
            ->paginate(10);

        return view('don-cua-toi.index', compact('danhSachDon'));
    }

    public function show(Request $request, DonDatSan $don, VietQrService $vietQr, GiaiPhongGiuChoService $giaiPhong): View
    {
        $this->chiChuDon($request, $don);
        if ($don->daQuaHanGiuCho()) {
            $giaiPhong->giaiPhongNeuCan(true);
            $don->refresh();
        }

        $don->load(['chiTietDatSans.san.coSo.chuSan', 'donDichVus', 'thanhToans', 'khuyenMai']);
        $daTra = $don->soTienDaTra();
        $conLai = $don->soTienConLai();
        $tienSanSauGiam = $don->tienSanPhaiTra();
        $coDichVu = (float) $don->tien_dich_vu > 0;
        $laChiTraSanTruoc = $coDichVu && $don->kieu_thanh_toan_dich_vu === DonDatSan::KIEU_TT_DICH_VU_TINH_SAU;
        $coTheThanhToan = $conLai > 0 && in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true) && ! $don->daQuaHanGiuCho() && ! $don->daQuaGioChoi();
        $coTheChonOptionThanhToan = $coTheThanhToan && $daTra <= 0 && $coDichVu && $don->trang_thai === 'GIU_CHO';

        // Option 1 (GOM_VOI_COC): thanh toán toàn bộ sân + dịch vụ.
        // Option 2 (TINH_SAU): khi chưa cọc, chỉ thanh toán 100% tiền sân (dịch vụ trả tại sân).
        $soTienQrChinh = ($daTra <= 0 && $laChiTraSanTruoc)
            ? min($tienSanSauGiam, $conLai)
            : $conLai;
        $chuyenKhoan = ($coTheThanhToan && $soTienQrChinh > 0) ? $vietQr->thongTinChuyenKhoan($don, $soTienQrChinh) : null;

        // Chưa trả đồng nào: thêm mã QR cho khoản cọc tối thiểu theo đúng option đã chọn
        $tienCoc = XacNhanThanhToanService::tienCocToiThieu($don);
        $chuyenKhoanCoc = ($chuyenKhoan && $daTra <= 0 && $tienCoc > 0 && $tienCoc < $soTienQrChinh)
            ? $vietQr->thongTinChuyenKhoan($don, $tienCoc)
            : null;

        return view('don-cua-toi.show', compact(
            'don',
            'daTra',
            'conLai',
            'tienSanSauGiam',
            'coDichVu',
            'laChiTraSanTruoc',
            'coTheThanhToan',
            'coTheChonOptionThanhToan',
            'chuyenKhoan',
            'chuyenKhoanCoc',
        ));
    }

    public function capNhatKieuThanhToanDichVu(Request $request, DonDatSan $don): RedirectResponse
    {
        $this->chiChuDon($request, $don);

        if ($don->trang_thai !== 'GIU_CHO' || $don->daQuaHanGiuCho() || $don->soTienDaTra() > 0 || (float) $don->tien_dich_vu <= 0) {
            return back()->with('loi', 'Chỉ đổi được phương án thanh toán dịch vụ khi đơn đang giữ chỗ và chưa thanh toán.');
        }

        $duLieu = $request->validate([
            'kieu_thanh_toan_dich_vu' => ['required', 'in:'.DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC.','.DonDatSan::KIEU_TT_DICH_VU_TINH_SAU],
        ]);

        $don->update(['kieu_thanh_toan_dich_vu' => $duLieu['kieu_thanh_toan_dich_vu']]);

        $nhan = $duLieu['kieu_thanh_toan_dich_vu'] === DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC
            ? 'Option 1: Thanh toán toàn bộ sân + dịch vụ'
            : 'Option 2: Chỉ thanh toán tiền sân, dịch vụ trả khi tới nơi';

        return redirect()->route('don-cua-toi.show', $don)->with('thanh_cong', "Đã chuyển sang {$nhan}.");
    }

    public function huy(HuyDonRequest $request, DonDatSan $don, HuyDonService $huyDon): RedirectResponse
    {
        $this->chiChuDon($request, $don);

        try {
            $huyDon->huy($don, $request->user(), $request->validated('ly_do_huy'));
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('don-cua-toi.show', $don)->with('thanh_cong', 'Đã hủy đơn '.$don->ma_don_code.'.');
    }

    /** Khách chỉ được xem / hủy đơn của chính mình (trả 404 để không lộ đơn người khác). */
    private function chiChuDon(Request $request, DonDatSan $don): void
    {
        if ((int) $don->ma_khach_hang !== (int) $request->user()->ma_nguoi_dung) {
            abort(404);
        }
    }
}
