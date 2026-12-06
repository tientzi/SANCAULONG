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
 * Controller quản lý đơn đặt sân của khách hàng: xem danh sách, chi tiết thanh toán VietQR và hủy đơn.
 */
class DonCuaToiController extends Controller
{
    /**
     * Hiển thị danh sách các đơn đặt sân của khách hàng hiện tại.
     */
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

    /**
     * Hiển thị chi tiết đơn đặt sân và sinh mã chuyển khoản VietQR theo phương án thanh toán.
     */
    public function show(Request $request, DonDatSan $don, VietQrService $vietQr, GiaiPhongGiuChoService $giaiPhong): View
    {
        // Kiểm tra quyền sở hữu đơn và cập nhật trạng thái nếu đã quá hạn giữ chỗ
        $this->chiChuDon($request, $don);
        if ($don->daQuaHanGiuCho()) {
            $giaiPhong->giaiPhongNeuCan(true);
            $don->refresh();
        }

        // Tính số tiền đã trả, còn lại và điều kiện cho phép thanh toán trực tuyến
        $don->load(['chiTietDatSans.san.coSo.chuSan', 'donDichVus', 'thanhToans', 'khuyenMai']);
        $daTra = $don->soTienDaTra();
        $conLai = $don->soTienConLai();
        $tienSanSauGiam = $don->tienSanPhaiTra();
        $coDichVu = (float) $don->tien_dich_vu > 0;
        $laChiTraSanTruoc = $coDichVu && $don->kieu_thanh_toan_dich_vu === DonDatSan::KIEU_TT_DICH_VU_TINH_SAU;
        $coTheThanhToan = $conLai > 0 && in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true) && ! $don->daQuaHanGiuCho() && ! $don->daQuaGioChoi();
        $coTheChonOptionThanhToan = $coTheThanhToan && $daTra <= 0 && $coDichVu && $don->trang_thai === 'GIU_CHO';

        // Tạo thông tin mã VietQR cho số tiền thanh toán chính theo phương án dịch vụ
        $soTienQrChinh = ($daTra <= 0 && $laChiTraSanTruoc)
            ? min($tienSanSauGiam, $conLai)
            : $conLai;
        $chuyenKhoan = ($coTheThanhToan && $soTienQrChinh > 0) ? $vietQr->thongTinChuyenKhoan($don, $soTienQrChinh) : null;

        // Tạo thêm mã VietQR cho khoản cọc tối thiểu khi khách chưa thanh toán lần nào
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

    /**
     * Cho phép khách đổi phương án thanh toán dịch vụ (gộp cọc hoặc trả tại sân) khi đơn đang giữ chỗ.
     */
    public function capNhatKieuThanhToanDichVu(Request $request, DonDatSan $don): RedirectResponse
    {
        // Kiểm tra quyền sở hữu và điều kiện đơn đang giữ chỗ, chưa thanh toán, có dịch vụ
        $this->chiChuDon($request, $don);

        if ($don->trang_thai !== 'GIU_CHO' || $don->daQuaHanGiuCho() || $don->soTienDaTra() > 0 || (float) $don->tien_dich_vu <= 0) {
            return back()->with('loi', 'Chỉ đổi được phương án thanh toán dịch vụ khi đơn đang giữ chỗ và chưa thanh toán.');
        }

        // Xác thực và cập nhật phương án thanh toán dịch vụ
        $duLieu = $request->validate([
            'kieu_thanh_toan_dich_vu' => ['required', 'in:'.DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC.','.DonDatSan::KIEU_TT_DICH_VU_TINH_SAU],
        ]);

        $don->update(['kieu_thanh_toan_dich_vu' => $duLieu['kieu_thanh_toan_dich_vu']]);

        $nhan = $duLieu['kieu_thanh_toan_dich_vu'] === DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC
            ? 'Option 1: Thanh toán toàn bộ sân + dịch vụ'
            : 'Option 2: Chỉ thanh toán tiền sân, dịch vụ trả khi tới nơi';

        return redirect()->route('don-cua-toi.show', $don)->with('thanh_cong', "Đã chuyển sang {$nhan}.");
    }

    /**
     * Xử lý yêu cầu khách hàng tự hủy đơn đặt sân.
     */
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

    /**
     * Đảm bảo khách chỉ thao tác trên đơn của chính mình (trả 404 nếu không khớp).
     */
    private function chiChuDon(Request $request, DonDatSan $don): void
    {
        if ((int) $don->ma_khach_hang !== (int) $request->user()->ma_nguoi_dung) {
            abort(404);
        }
    }
}
