<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\HuyDonRequest;
use App\Http\Requests\DatSan\XacNhanThanhToanRequest;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\DonDichVu;
use App\Models\NguoiDung;
use App\Services\DatSan\DichVuDonService;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\TrangThaiDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Quản lý đơn đặt sân tại khu vực quản trị: tra cứu, thu tiền, nhận sân, hoàn thành, thêm dịch vụ và hủy đơn.
 */
class DonDatSanController extends Controller
{
    /** Hiển thị danh sách đơn đặt sân theo bộ lọc và số liệu đếm theo từng tab trạng thái. */
    public function index(Request $request, GiaiPhongGiuChoService $giaiPhong): View
    {
        // Giải phóng đơn giữ chỗ quá hạn trước khi tải danh sách
        $giaiPhong->giaiPhongNeuCan();

        /** @var NguoiDung $user */
        $user = Auth::user();

        // Khởi tạo truy vấn đơn trong phạm vi quản lý và áp dụng bộ lọc
        $query = $this->donDuocQuanLy($user)
            ->with(['khachHang', 'chiTietDatSans.san'])
            ->withSum(['thanhToans as da_tra' => fn ($q) => $q->where('trang_thai', 'DA_THANH_TOAN')], 'so_tien');

        if ($request->filled('trang_thai')) {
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

        // Đếm số lượng đơn cho các tab trạng thái nhanh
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
        ];

        return view('quan-tri.don-dat-san.index', compact('danhSachDon', 'thongKeTab', 'homNay'));
    }

    /** Xem chi tiết đơn đặt sân, tình trạng thanh toán và dịch vụ đi kèm. */
    public function show(DonDatSan $don, GiaiPhongGiuChoService $giaiPhong): View
    {
        // Kiểm tra quyền xem đơn và cập nhật trạng thái nếu đã quá hạn giữ chỗ
        $this->kiemTraQuyen($don);
        if ($don->daQuaHanGiuCho()) {
            $giaiPhong->giaiPhongNeuCan(true);
            $don->refresh();
        }

        // Tải các quan hệ liên quan và tính toán số tiền đã trả, còn lại, mức cọc
        $don->load([
            'khachHang',
            'nhanVienTao',
            'khuyenMai',
            'chiTietDatSans.san.coSo',
            'donDichVus.nguoiThem',
            'thanhToans.nguoiXacNhan',
        ]);
        $daTra = $don->soTienDaTra();
        $conLai = $don->soTienConLai();
        $quaHan = $don->daQuaHanGiuCho();
        $cocToiThieu = XacNhanThanhToanService::tienCocToiThieu($don);
        $tienSanSauGiam = $don->tienSanPhaiTra();
        $coSo = $don->coSo();
        $danhSachDichVuCoSo = $coSo
            ? DichVu::where('ma_co_so', $coSo->ma_co_so)->where('dang_hoat_dong', true)->orderBy('ten_dich_vu')->get()
            : collect();

        return view('quan-tri.don-dat-san.show', compact(
            'don',
            'daTra',
            'conLai',
            'quaHan',
            'cocToiThieu',
            'tienSanSauGiam',
            'danhSachDichVuCoSo',
        ));
    }

    /** Thêm dịch vụ phát sinh vào đơn đặt sân. */
    public function themDichVu(Request $request, DonDatSan $don, DichVuDonService $service): RedirectResponse
    {
        // Kiểm tra quyền và dữ liệu dịch vụ phát sinh
        $this->kiemTraQuyen($don);
        $duLieu = $request->validate([
            'ma_dich_vu' => ['required', 'integer', 'exists:dich_vu,ma_dich_vu'],
            'so_luong' => ['required', 'numeric', 'gt:0', 'max:100'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $dichVu = DichVu::findOrFail($duLieu['ma_dich_vu']);

        // Ghi nhận dịch vụ vào đơn thông qua service
        try {
            $service->themPhatSinh($don, $dichVu, (float) $duLieu['so_luong'], $request->user(), $duLieu['ghi_chu'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', "Đã thêm dịch vụ \"{$dichVu->ten_dich_vu}\" vào đơn.");
    }

    /** Gỡ dịch vụ khỏi đơn đặt sân. */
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

    /** Ghi nhận giao dịch thu tiền (đặt cọc hoặc thanh toán phần còn lại) cho đơn. */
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

    /** Hủy đơn đặt sân kèm tùy chọn giữ lại hoặc không giữ tiền cọc. */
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

    /** Đánh dấu khách không đến để hủy giữ cọc hoặc chốt đơn nhiều buổi. */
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

    /** Xác nhận khách đã đến nhận sân (chuyển trạng thái sang DA_NHAN_SAN). */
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

    /** Kết thúc buổi chơi hoặc hoàn thành toàn bộ đơn khi đã thu đủ tiền. */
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

    /** Lọc danh sách đơn thuộc phạm vi cơ sở mà người dùng được quyền quản lý. */
    private function donDuocQuanLy(NguoiDung $user): Builder
    {
        $query = DonDatSan::query();

        if ($user->isAdmin()) {
            return $query;
        }

        $maCoSos = $user->coSoDuocQuanLy()->pluck('ma_co_so');

        return $query->whereHas('chiTietDatSans.san', fn ($q) => $q->whereIn('ma_co_so', $maCoSos));
    }

    /** Kiểm tra người dùng hiện tại có quyền thao tác trên đơn đặt sân hay không. */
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
