<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\DoiLichRequest;
use App\Http\Requests\DatSan\HuyDonRequest;
use App\Models\ChiTietDatSan;
use App\Models\DonDatSan;
use App\Models\San;
use App\Services\DatSan\DoiLichService;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\QrCheckInService;
use App\Services\DatSan\VietQrService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\XuatFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    public function show(Request $request, DonDatSan $don, VietQrService $vietQr, QrCheckInService $qrCheckInService, DoiLichService $doiLichService, GiaiPhongGiuChoService $giaiPhong): View
    {
        $this->chiChuDon($request, $don);
        if ($don->daQuaHanGiuCho()) {
            $giaiPhong->giaiPhongNeuCan(true);
            $don->refresh();
        }

        $don->load(['chiTietDatSans.san.coSo.chuSan', 'donDichVus', 'donBanHangs.chiTiets', 'lichSuDoiLichs.sanCu', 'lichSuDoiLichs.sanMoi', 'thanhToans', 'hoanTiens', 'khuyenMai']);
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

        $qrCheckIn = $don->qrCheckInConHieuLuc() ? $qrCheckInService->taoAnhQrDataUri($don) : null;
        $trangThaiQr = match (true) {
            $qrCheckIn !== null => 'CON_HIEU_LUC',
            in_array($don->trang_thai, ['DA_NHAN_SAN', 'HOAN_THANH'], true) => 'DA_CHECK_IN',
            $don->trang_thai === 'DA_XAC_NHAN' && $don->daQuaGioChoi() => 'DA_QUA_GIO',
            default => 'KHONG_CO',
        };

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
            'qrCheckIn',
            'trangThaiQr',
            'doiLichService',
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

    public function formDoiLich(Request $request, DonDatSan $don, ChiTietDatSan $chiTiet, DoiLichService $doiLich): View
    {
        $this->chiChuDon($request, $don);
        if ((int) $chiTiet->ma_don_dat !== (int) $don->ma_don_dat) {
            abort(404);
        }

        $chiTiet->load('san.coSo');
        $coSo = $chiTiet->san->coSo;
        $danhSachSan = San::where('ma_co_so', $coSo->ma_co_so)
            ->where('trang_thai', San::TRANG_THAI_HOAT_DONG)
            ->orderBy('so_san')
            ->get();

        $xemTruoc = null;
        $loiXemTruoc = null;
        if ($request->boolean('xem_truoc')) {
            try {
                $xemTruoc = $doiLich->xemTruoc(
                    $don,
                    $chiTiet,
                    (int) $request->input('ma_san_moi'),
                    (string) $request->input('ngay_moi'),
                    (string) $request->input('gio_bat_dau_moi'),
                    (string) $request->input('gio_ket_thuc_moi'),
                    $request->user(),
                );
            } catch (DatSanException $e) {
                $loiXemTruoc = $e->getMessage();
            }
        }

        return view('don-cua-toi.doi-lich', compact('don', 'chiTiet', 'coSo', 'danhSachSan', 'xemTruoc', 'loiXemTruoc'));
    }

    public function xuLyDoiLich(DoiLichRequest $request, DonDatSan $don, ChiTietDatSan $chiTiet, DoiLichService $doiLich): RedirectResponse
    {
        $this->chiChuDon($request, $don);
        $duLieu = $request->validated();

        try {
            $ketQua = $doiLich->doiLich(
                $don,
                $chiTiet,
                (int) $duLieu['ma_san_moi'],
                $duLieu['ngay_moi'],
                $duLieu['gio_bat_dau_moi'],
                $duLieu['gio_ket_thuc_moi'],
                $request->user(),
                $duLieu['ly_do'] ?? null,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        $thongBao = 'Đã đổi lịch thành công cho đơn '.$don->ma_don_code.'.';
        if ($ketQua['boKhuyenMai']) {
            $thongBao .= ' Mã khuyến mãi cũ đã được gỡ do không còn đủ điều kiện.';
        }

        return redirect()->route('don-cua-toi.show', $don)->with('thanh_cong', $thongBao);
    }

    public function hoaDonPdf(Request $request, DonDatSan $don, XuatFileService $xuatFile): Response
    {
        $this->chiChuDon($request, $don);

        return $xuatFile->xuatHoaDonPdf($don);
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
