<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\CaThuNgan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSan\GiaiPhongGiuChoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(GiaiPhongGiuChoService $giaiPhong): View
    {
        $giaiPhong->giaiPhongNeuCan();

        /** @var NguoiDung $user */
        $user = Auth::user();
        $homNay = now()->toDateString();

        $coSos = $user->coSoDuocQuanLy()
            ->where('dang_hoat_dong', true)
            ->orderBy('ten_co_so')
            ->get();
        $maCoSos = $coSos->pluck('ma_co_so')->map(fn ($id) => (int) $id)->all();

        $sansHoatDong = empty($maCoSos)
            ? collect()
            : San::whereIn('ma_co_so', $maCoSos)
                ->where('trang_thai', San::TRANG_THAI_HOAT_DONG)
                ->orderBy('ma_co_so')
                ->orderBy('so_san')
                ->get();
        $maSans = $sansHoatDong->pluck('ma_san')->map(fn ($id) => (int) $id)->all();

        // Số liệu đơn đặt sân trong phạm vi cơ sở được quản lý
        $donScope = function () use ($user, $maCoSos): Builder {
            $q = DonDatSan::query();
            if (! $user->isAdmin()) {
                if (empty($maCoSos)) {
                    return $q->whereRaw('1 = 0');
                }
                $q->whereHas('chiTietDatSans.san', fn ($sq) => $sq->whereIn('ma_co_so', $maCoSos));
            }

            return $q;
        };

        $donHomNay = $donScope()
            ->whereNotIn('trang_thai', ['DA_HUY', 'HET_HAN'])
            ->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', $homNay))
            ->count();

        $choXacNhanTien = $donScope()
            ->where('trang_thai', 'GIU_CHO')
            ->where('thoi_gian_het_han_giu_cho', '>', now())
            ->count();

        $sapNhanSan = $donScope()
            ->where('trang_thai', 'DA_XAC_NHAN')
            ->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', $homNay))
            ->count();

        $dangChoi = $donScope()
            ->where('trang_thai', 'DA_NHAN_SAN')
            ->count();

        $choHoanTien = $donScope()
            ->whereIn('trang_thai', ['DA_HUY', 'HET_HAN'])
            ->whereRaw("(SELECT COALESCE(SUM(tt.so_tien), 0) FROM thanh_toan tt WHERE tt.ma_don_dat = don_dat_san.ma_don_dat AND tt.trang_thai = 'DA_THANH_TOAN')
                > (SELECT COALESCE(SUM(ht.so_tien), 0) FROM hoan_tien ht WHERE ht.ma_don_dat = don_dat_san.ma_don_dat) + don_dat_san.tien_giu_lai")
            ->count();

        // Thực thu hôm nay (tiền thanh toán đơn sân + bán lẻ POS hôm nay trừ hoàn tiền hôm nay)
        $doanhThuHomNay = 0.0;
        if ($user->isAdmin() || ! empty($maCoSos)) {
            $thuDonSan = DB::table('thanh_toan as tt')
                ->where('tt.trang_thai', 'DA_THANH_TOAN')
                ->whereNotNull('tt.ma_don_dat')
                ->whereDate('tt.thoi_gian_thanh_toan', $homNay)
                ->when(! $user->isAdmin(), function ($q) use ($maCoSos) {
                    $q->whereExists(function ($sub) use ($maCoSos) {
                        $sub->selectRaw('1')
                            ->from('chi_tiet_dat_san as ct')
                            ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
                            ->whereColumn('ct.ma_don_dat', 'tt.ma_don_dat')
                            ->whereIn('s.ma_co_so', $maCoSos);
                    });
                })
                ->sum('tt.so_tien');

            $thuPosLe = DB::table('thanh_toan as tt')
                ->join('don_ban_hang as dbh', 'dbh.ma_don_ban', '=', 'tt.ma_don_ban')
                ->where('tt.trang_thai', 'DA_THANH_TOAN')
                ->whereNull('tt.ma_don_dat')
                ->whereDate('tt.thoi_gian_thanh_toan', $homNay)
                ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('dbh.ma_co_so', $maCoSos))
                ->sum('tt.so_tien');

            $hoanHomNay = DB::table('hoan_tien as ht')
                ->whereDate('ht.thoi_gian_hoan', $homNay)
                ->when(! $user->isAdmin(), function ($q) use ($maCoSos) {
                    $q->whereExists(function ($sub) use ($maCoSos) {
                        $sub->selectRaw('1')
                            ->from('chi_tiet_dat_san as ct')
                            ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
                            ->whereColumn('ct.ma_don_dat', 'ht.ma_don_dat')
                            ->whereIn('s.ma_co_so', $maCoSos);
                    });
                })
                ->sum('ht.so_tien');

            $doanhThuHomNay = max(0.0, (float) $thuDonSan + (float) $thuPosLe - (float) $hoanHomNay);
        }

        // Trạng thái ca thu ngân hiện tại của người dùng
        $caDangMo = null;
        if ($user->coQuyen('ca.quan_ly') && ! empty($maCoSos)) {
            $caDangMo = CaThuNgan::with('coSo')
                ->where('ma_nhan_vien', $user->ma_nguoi_dung)
                ->whereIn('ma_co_so', $maCoSos)
                ->where('trang_thai', 'DANG_MO')
                ->latest('ma_ca')
                ->first();
        }

        // Danh sách việc cần xử lý ngay (tối đa 6 đơn ưu tiên)
        $viecCanXuLy = collect();
        if ($user->coQuyen('don.xem')) {
            $donGiuCho = $donScope()
                ->with(['khachHang', 'chiTietDatSans.san'])
                ->where('trang_thai', 'GIU_CHO')
                ->where('thoi_gian_het_han_giu_cho', '>', now())
                ->orderBy('thoi_gian_het_han_giu_cho')
                ->limit(3)
                ->get()
                ->map(fn ($d) => [
                    'don' => $d,
                    'nhan' => 'Chờ xác nhận tiền',
                    'mau' => 'bg-amber-100 text-amber-800',
                    'goi_y' => 'Hết hạn giữ lúc '.$d->thoi_gian_het_han_giu_cho?->format('d/m/Y H:i'),
                    'nut' => 'Thu tiền / Duyệt',
                ]);

            $donCanHoan = $donScope()
                ->with(['khachHang', 'chiTietDatSans.san'])
                ->whereIn('trang_thai', ['DA_HUY', 'HET_HAN'])
                ->whereRaw("(SELECT COALESCE(SUM(tt.so_tien), 0) FROM thanh_toan tt WHERE tt.ma_don_dat = don_dat_san.ma_don_dat AND tt.trang_thai = 'DA_THANH_TOAN')
                    > (SELECT COALESCE(SUM(ht.so_tien), 0) FROM hoan_tien ht WHERE ht.ma_don_dat = don_dat_san.ma_don_dat) + don_dat_san.tien_giu_lai")
                ->latest('ma_don_dat')
                ->limit(2)
                ->get()
                ->map(fn ($d) => [
                    'don' => $d,
                    'nhan' => 'Chờ hoàn tiền',
                    'mau' => 'bg-rose-100 text-rose-800',
                    'goi_y' => 'Khách đã trả tiền trước khi hủy/hết hạn',
                    'nut' => 'Hoàn tiền ngay',
                ]);

            $donCheckInHoacChot = $donScope()
                ->with(['khachHang', 'chiTietDatSans.san'])
                ->whereIn('trang_thai', ['DA_XAC_NHAN', 'DA_NHAN_SAN'])
                ->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', $homNay))
                ->orderByRaw("FIELD(trang_thai, 'DA_NHAN_SAN', 'DA_XAC_NHAN')")
                ->limit(4)
                ->get()
                ->map(fn ($d) => [
                    'don' => $d,
                    'nhan' => $d->trang_thai === 'DA_NHAN_SAN' ? 'Đang chơi' : 'Chờ nhận sân hôm nay',
                    'mau' => $d->trang_thai === 'DA_NHAN_SAN' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800',
                    'goi_y' => $d->trang_thai === 'DA_NHAN_SAN' ? 'Kiểm tra thu phần còn lại & chốt đơn' : 'Xác nhận Check-in khi khách tới sân',
                    'nut' => $d->trang_thai === 'DA_NHAN_SAN' ? 'Chốt / Hoàn thành' : 'Nhận sân',
                ]);

            $viecCanXuLy = $donGiuCho->concat($donCanHoan)->concat($donCheckInHoacChot)->take(6);
        }

        return view('quan-tri.dashboard', compact(
            'coSos',
            'sansHoatDong',
            'donHomNay',
            'choXacNhanTien',
            'sapNhanSan',
            'dangChoi',
            'choHoanTien',
            'doanhThuHomNay',
            'caDangMo',
            'viecCanXuLy',
            'homNay',
        ));
    }
}
