<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Services\DatSan\TrangThaiDonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Màn hình Check-in nhanh tại quầy bằng quét mã QR hoặc nhập mã đơn (ADMIN, OWNER, STAFF).
 */
class CheckInQrController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $maDonNhap = trim((string) $request->input('ma_don', ''));
        $don = null;
        $loiTraCuu = null;

        if ($maDonNhap !== '') {
            $maCode = strtoupper(preg_replace('/\s+/', '', $maDonNhap));
            $donTim = DonDatSan::query()
                ->where('ma_don_code', $maCode)
                ->with(['khachHang', 'chiTietDatSans.san.coSo', 'donDichVus', 'thanhToans'])
                ->first();

            if (! $donTim) {
                $loiTraCuu = "Không tìm thấy đơn có mã \"{$maCode}\".";
            } else {
                $coSo = $donTim->coSo();
                if (! $coSo || ! $user->coQuyenTrenCoSo($coSo)) {
                    $loiTraCuu = 'Đơn này thuộc cơ sở khác, bạn không có quyền check-in.';
                } else {
                    $don = $donTim;
                }
            }
        }

        // Danh sách các đơn chờ nhận sân hôm nay để nhân viên bấm nhanh
        $donChoHomNay = $this->donChoNhanSanHomNay($user);

        return view('quan-tri.check-in.index', compact('don', 'maDonNhap', 'loiTraCuu', 'donChoHomNay'));
    }

    /** Mở từ link QR có chữ ký số. */
    public function quet(Request $request, DonDatSan $don): View
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Mã QR check-in không hợp lệ hoặc đã bị chỉnh sửa.');
        }

        /** @var NguoiDung $user */
        $user = Auth::user();
        $coSo = $don->coSo();
        if (! $coSo || ! $user->coQuyenTrenCoSo($coSo)) {
            abort(403, 'Bạn không có quyền check-in đơn của cơ sở này.');
        }

        $don->load(['khachHang', 'chiTietDatSans.san.coSo', 'donDichVus', 'thanhToans']);
        $maDonNhap = $don->ma_don_code;
        $loiTraCuu = null;
        if (! $don->qrCheckInConHieuLuc()) {
            if (in_array($don->trang_thai, ['DA_NHAN_SAN', 'HOAN_THANH'], true)) {
                $loiTraCuu = "Mã QR Check-in của đơn {$don->ma_don_code} đã được sử dụng và vô hiệu hóa.";
            } elseif ($don->daQuaGioChoi()) {
                $loiTraCuu = "Mã QR Check-in của đơn {$don->ma_don_code} đã hết hiệu lực vì đã qua thời gian chơi.";
            } else {
                $loiTraCuu = "Mã QR Check-in của đơn {$don->ma_don_code} không còn hiệu lực.";
            }
        }
        $donChoHomNay = $this->donChoNhanSanHomNay($user);

        return view('quan-tri.check-in.index', compact('don', 'maDonNhap', 'loiTraCuu', 'donChoHomNay'));
    }

    /** Thực hiện nhận sân ngay từ màn hình Check-in. */
    public function xacNhan(Request $request, DonDatSan $don, TrangThaiDonService $trangThai): RedirectResponse
    {
        try {
            $trangThai->nhanSan($don, $request->user());
        } catch (DatSanException $e) {
            return redirect()
                ->route('quan-tri.check-in.index', ['ma_don' => $don->ma_don_code])
                ->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', "Check-in thành công! Khách đã nhận sân cho đơn {$don->ma_don_code}.");
    }

    private function donChoNhanSanHomNay(NguoiDung $user)
    {
        $query = DonDatSan::query()
            ->where('trang_thai', 'DA_XAC_NHAN')
            ->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', now()->toDateString()))
            ->with(['khachHang', 'chiTietDatSans.san']);

        if (! $user->isAdmin()) {
            $maCoSos = $user->isOwner()
                ? CoSoSan::where('ma_chu_san', $user->ma_nguoi_dung)->pluck('ma_co_so')
                : collect([$user->ma_co_so])->filter();

            $query->whereHas('chiTietDatSans.san', fn ($q) => $q->whereIn('ma_co_so', $maCoSos));
        }

        return $query->orderBy('ma_don_dat')->limit(10)->get();
    }
}
