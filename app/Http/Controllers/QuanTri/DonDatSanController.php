<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\DoiLichRequest;
use App\Http\Requests\DatSan\HoanTienRequest;
use App\Http\Requests\DatSan\HuyDonRequest;
use App\Http\Requests\DatSan\XacNhanThanhToanRequest;
use App\Models\ChiTietDatSan;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\DonDichVu;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSan\DichVuDonService;
use App\Services\DatSan\DoiLichService;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\HoanTienService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\Kho\CaThuNganService;
use App\Services\XuatFileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Nhân viên / chủ sân / admin xem đơn đặt sân, xác nhận đã nhận tiền (kể cả tiền cọc) và hủy đơn.
 * ADMIN: mọi cơ sở; OWNER: cơ sở mình sở hữu; STAFF: đúng cơ sở được gắn.
 */
class DonDatSanController extends Controller
{
    public function index(Request $request, GiaiPhongGiuChoService $giaiPhong): View
    {
        $giaiPhong->giaiPhongNeuCan();

        /** @var NguoiDung $user */
        $user = Auth::user();

        $query = $this->donDuocQuanLy($user)
            ->with(['khachHang', 'chiTietDatSans.san'])
            ->withSum(['thanhToans as da_tra' => fn ($q) => $q->where('trang_thai', 'DA_THANH_TOAN')], 'so_tien')
            ->withSum('hoanTiens as da_hoan', 'so_tien');

        if ($request->input('trang_thai') === 'CHO_HOAN') {
            // Đơn hủy / hết hạn mà tiền đã thu > tiền đã hoàn
            $query->whereIn('trang_thai', ['DA_HUY', 'HET_HAN'])
                ->whereRaw("(SELECT COALESCE(SUM(tt.so_tien), 0) FROM thanh_toan tt WHERE tt.ma_don_dat = don_dat_san.ma_don_dat AND tt.trang_thai = 'DA_THANH_TOAN')
                    > (SELECT COALESCE(SUM(ht.so_tien), 0) FROM hoan_tien ht WHERE ht.ma_don_dat = don_dat_san.ma_don_dat) + don_dat_san.tien_giu_lai");
        } elseif ($request->filled('trang_thai')) {
            $query->where('trang_thai', $request->input('trang_thai'));
        }

        if ($request->filled('ngay')) {
            $query->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', $request->input('ngay')));
        }

        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ma_don_code', 'like', "%{$tuKhoa}%")
                    ->orWhereHas('khachHang', fn ($k) => $k->where('so_dien_thoai', 'like', "%{$tuKhoa}%")->orWhere('ho_ten', 'like', "%{$tuKhoa}%"));
            });
        }

        $danhSachDon = $query->orderByDesc('ma_don_dat')->paginate(15)->withQueryString();

        $homNay = now()->toDateString();
        $thongKeTab = [
            'tat_ca' => $this->donDuocQuanLy($user)->count(),
            'hom_nay' => $this->donDuocQuanLy($user)
                ->whereNotIn('trang_thai', ['DA_HUY', 'HET_HAN'])
                ->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', $homNay))
                ->count(),
            'GIU_CHO' => $this->donDuocQuanLy($user)
                ->where('trang_thai', 'GIU_CHO')
                ->where('thoi_gian_het_han_giu_cho', '>', now())
                ->count(),
            'DA_XAC_NHAN' => $this->donDuocQuanLy($user)
                ->where('trang_thai', 'DA_XAC_NHAN')
                ->count(),
            'DA_NHAN_SAN' => $this->donDuocQuanLy($user)
                ->where('trang_thai', 'DA_NHAN_SAN')
                ->count(),
            'CHO_HOAN' => $this->donDuocQuanLy($user)
                ->whereIn('trang_thai', ['DA_HUY', 'HET_HAN'])
                ->whereRaw("(SELECT COALESCE(SUM(tt.so_tien), 0) FROM thanh_toan tt WHERE tt.ma_don_dat = don_dat_san.ma_don_dat AND tt.trang_thai = 'DA_THANH_TOAN')
                    > (SELECT COALESCE(SUM(ht.so_tien), 0) FROM hoan_tien ht WHERE ht.ma_don_dat = don_dat_san.ma_don_dat) + don_dat_san.tien_giu_lai")
                ->count(),
        ];

        return view('quan-tri.don-dat-san.index', compact('danhSachDon', 'thongKeTab', 'homNay'));
    }

    public function show(DonDatSan $don, DoiLichService $doiLichService, GiaiPhongGiuChoService $giaiPhong): View
    {
        $this->kiemTraQuyen($don);
        if ($don->daQuaHanGiuCho()) {
            $giaiPhong->giaiPhongNeuCan(true);
            $don->refresh();
        }

        $don->load([
            'khachHang',
            'nhanVienTao',
            'khuyenMai',
            'chiTietDatSans.san.coSo',
            'donDichVus.nguoiThem',
            'donBanHangs.chiTiets',
            'lichSuDoiLichs.sanCu',
            'lichSuDoiLichs.sanMoi',
            'lichSuDoiLichs.nguoiThucHien',
            'thanhToans.nguoiXacNhan',
            'hoanTiens.nguoiThucHien',
        ]);
        $daTra = $don->soTienDaTra();
        $conLai = $don->soTienConLai();
        $quaHan = $don->daQuaHanGiuCho();
        $daHoan = $don->soTienDaHoan();
        $phaiHoan = $don->soTienPhaiHoan();
        $cocToiThieu = XacNhanThanhToanService::tienCocToiThieu($don);
        $tienSanSauGiam = $don->tienSanPhaiTra();
        $coSo = $don->coSo();
        $caDangMo = $coSo
            ? app(CaThuNganService::class)->caDangMo(Auth::user(), (int) $coSo->ma_co_so)
            : null;
        $danhSachDichVuCoSo = $coSo
            ? DichVu::where('ma_co_so', $coSo->ma_co_so)->where('dang_hoat_dong', true)->orderBy('ten_dich_vu')->get()
            : collect();

        return view('quan-tri.don-dat-san.show', compact(
            'don',
            'daTra',
            'conLai',
            'quaHan',
            'daHoan',
            'phaiHoan',
            'cocToiThieu',
            'tienSanSauGiam',
            'caDangMo',
            'danhSachDichVuCoSo',
            'doiLichService',
        ));
    }

    public function formDoiLich(Request $request, DonDatSan $don, ChiTietDatSan $chiTiet, DoiLichService $doiLich): View
    {
        $this->kiemTraQuyen($don);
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

        return view('quan-tri.don-dat-san.doi-lich', compact('don', 'chiTiet', 'coSo', 'danhSachSan', 'xemTruoc', 'loiXemTruoc'));
    }

    public function xuLyDoiLich(DoiLichRequest $request, DonDatSan $don, ChiTietDatSan $chiTiet, DoiLichService $doiLich): RedirectResponse
    {
        $this->kiemTraQuyen($don);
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

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', $thongBao);
    }

    public function themDichVu(Request $request, DonDatSan $don, DichVuDonService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);
        $duLieu = $request->validate([
            'ma_dich_vu' => ['required', 'integer', 'exists:dich_vu,ma_dich_vu'],
            'so_luong' => ['required', 'numeric', 'gt:0', 'max:100'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $dichVu = DichVu::findOrFail($duLieu['ma_dich_vu']);

        try {
            $service->themPhatSinh($don, $dichVu, (float) $duLieu['so_luong'], $request->user(), $duLieu['ghi_chu'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', "Đã thêm dịch vụ \"{$dichVu->ten_dich_vu}\" vào đơn.");
    }

    public function goDichVu(Request $request, DonDatSan $don, DonDichVu $donDichVu, DichVuDonService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $service->goDichVu($don, $donDichVu, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', 'Đã gỡ dịch vụ khỏi đơn.');
    }

    public function hoaDonPdf(DonDatSan $don, XuatFileService $xuatFile): Response
    {
        $this->kiemTraQuyen($don);

        return $xuatFile->xuatHoaDonPdf($don);
    }

    public function xacNhanThanhToan(XacNhanThanhToanRequest $request, DonDatSan $don, XacNhanThanhToanService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);
        $duLieu = $request->validated();

        try {
            $service->xacNhan($don, $request->user(), (float) $duLieu['so_tien'], $duLieu['phuong_thuc'], $duLieu['ma_giao_dich'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã ghi nhận '.number_format((float) $duLieu['so_tien'], 0, ',', '.').' đ cho đơn '.$don->ma_don_code.'.');
    }

    public function huy(HuyDonRequest $request, DonDatSan $don, HuyDonService $huyDon): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $donSau = $huyDon->huy($don, $request->user(), $request->validated('ly_do_huy'), $request->boolean('giu_coc'));
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        $giuLai = (float) $donSau->tien_giu_lai;

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã hủy đơn '.$don->ma_don_code.'.'
                .($giuLai > 0 ? ' Sân giữ lại tiền cọc '.number_format($giuLai, 0, ',', '.').' đ.' : ' Tiền đã thu (nếu có) cần hoàn lại khách.'));
    }

    /** Khách không đến: hủy đơn và giữ cọc (đơn chưa chơi buổi nào) hoặc chốt đơn (đơn nhiều buổi đã chơi). */
    public function khachKhongDen(Request $request, DonDatSan $don, HuyDonService $huyDon): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $donSau = $huyDon->khachKhongDen($don, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        $thongBao = $donSau->trang_thai === 'HOAN_THANH'
            ? 'Đã chốt đơn '.$don->ma_don_code.': khách không đến buổi cuối, buổi bỏ không hoàn tiền.'
            : 'Đã đánh dấu khách không đến đơn '.$don->ma_don_code.'. Sân giữ lại tiền cọc '.number_format((float) $donSau->tien_giu_lai, 0, ',', '.').' đ.';

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', $thongBao);
    }

    /** Khách chuyển khoản sau khi đơn đã hủy / hết hạn: ghi lại để hoàn tiền (không khôi phục đơn). */
    public function ghiNhanTienSauHuy(XacNhanThanhToanRequest $request, DonDatSan $don, XacNhanThanhToanService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);
        $duLieu = $request->validated();

        try {
            $service->ghiNhanTienSauKhiHuy($don, $request->user(), (float) $duLieu['so_tien'], $duLieu['phuong_thuc'], $duLieu['ma_giao_dich'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã ghi nhận tiền khách chuyển. Khoản này cần được hoàn lại cho khách.');
    }

    public function hoanTien(HoanTienRequest $request, DonDatSan $don, HoanTienService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);
        $duLieu = $request->validated();

        try {
            $service->hoan(
                $don,
                $request->user(),
                (float) $duLieu['so_tien'],
                $duLieu['phuong_thuc'],
                $duLieu['ma_giao_dich'] ?? null,
                $duLieu['tai_khoan_nhan'] ?? null,
                $duLieu['ghi_chu'] ?? null,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã ghi nhận hoàn '.number_format((float) $duLieu['so_tien'], 0, ',', '.').' đ cho khách.');
    }

    /** Khách đến sân: DA_XAC_NHAN -> DA_NHAN_SAN. */
    public function nhanSan(Request $request, DonDatSan $don, TrangThaiDonService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $service->nhanSan($don, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', 'Khách đã nhận sân.');
    }

    /** Kết thúc buổi chơi: DA_NHAN_SAN -> DA_XAC_NHAN (còn buổi sau) hoặc HOAN_THANH (buổi cuối, phải thu đủ). */
    public function hoanThanh(Request $request, DonDatSan $don, TrangThaiDonService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $donSau = $service->hoanThanh($don, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        $thongBao = $donSau->trang_thai === 'HOAN_THANH'
            ? 'Đơn đã hoàn thành.'
            : 'Đã kết thúc buổi chơi hôm nay. Đơn vẫn giữ các buổi sau, khách check-in lại vào ngày chơi tiếp theo.';

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', $thongBao);
    }

    /** Đơn thuộc các cơ sở người dùng được quản lý. */
    private function donDuocQuanLy(NguoiDung $user): Builder
    {
        $query = DonDatSan::query();

        if ($user->isAdmin()) {
            return $query;
        }

        $maCoSos = $user->coSoDuocQuanLy()->pluck('ma_co_so');

        return $query->whereHas('chiTietDatSans.san', fn ($q) => $q->whereIn('ma_co_so', $maCoSos));
    }

    private function kiemTraQuyen(DonDatSan $don): void
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $coSo = $don->coSo();

        if (! $coSo || ! $user->coQuyenTrenCoSo($coSo)) {
            abort(403, 'Bạn không có quyền xem đơn của cơ sở này.');
        }
    }
}
