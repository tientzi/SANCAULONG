<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\BangGiaSan;
use App\Models\CaThuNgan;
use App\Models\DichVu;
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
                    'goi_y' => 'Hết hạn giữ lúc '.$d->thoi_gian_het_han_giu_cho?->format('H:i d/m'),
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

        // Checklist thiết lập 4 bước cho ADMIN / OWNER
        $checklistThietLap = null;
        if ($user->coQuyen('co_so.quan_ly')) {
            $coSoDauTien = $coSos->first();
            $maSanCoGia = empty($maSans)
                ? []
                : BangGiaSan::whereIn('ma_san', $maSans)
                    ->where('dang_hoat_dong', true)
                    ->distinct()
                    ->pluck('ma_san')
                    ->map(fn ($id) => (int) $id)
                    ->all();

            $sanThieuGia = $sansHoatDong->first(fn ($s) => ! in_array((int) $s->ma_san, $maSanCoGia, true));
            $soSanThieuGia = $sansHoatDong->filter(fn ($s) => ! in_array((int) $s->ma_san, $maSanCoGia, true))->count();

            $soDichVu = empty($maCoSos)
                ? 0
                : DichVu::whereIn('ma_co_so', $maCoSos)->where('dang_hoat_dong', true)->count();

            $cacBuoc = [
                [
                    'so' => 1,
                    'tieu_de' => 'Tạo cơ sở sân',
                    'hoan_thanh' => $coSos->isNotEmpty(),
                    'mo_ta' => $coSos->isNotEmpty()
                        ? "Đã có {$coSos->count()} cơ sở đang hoạt động"
                        : 'Chưa có cơ sở nào đang hoạt động',
                    'url' => $coSoDauTien ? route('quan-tri.co-so.show', $coSoDauTien) : route('quan-tri.co-so.create'),
                    'nhan_nut' => $coSoDauTien ? 'Xem cơ sở' : '+ Tạo cơ sở',
                ],
                [
                    'so' => 2,
                    'tieu_de' => 'Thêm sân cầu lông',
                    'hoan_thanh' => $sansHoatDong->isNotEmpty(),
                    'mo_ta' => $sansHoatDong->isNotEmpty()
                        ? "Đã có {$sansHoatDong->count()} sân hoạt động"
                        : 'Cần tạo ít nhất 1 sân trong cơ sở',
                    'url' => $coSoDauTien ? route('quan-tri.san.index', $coSoDauTien) : route('quan-tri.co-so.index'),
                    'nhan_nut' => $sansHoatDong->isNotEmpty() ? 'Quản lý sân' : '+ Thêm sân',
                ],
                [
                    'so' => 3,
                    'tieu_de' => 'Cấu hình bảng giá sân',
                    'hoan_thanh' => $sansHoatDong->isNotEmpty() && $soSanThieuGia === 0,
                    'mo_ta' => $sansHoatDong->isEmpty()
                        ? 'Hoàn thành bước 2 trước khi tạo bảng giá'
                        : ($soSanThieuGia === 0
                            ? 'Tất cả sân đều đã có bảng giá hiệu lực'
                            : "Còn {$soSanThieuGia} sân chưa có bảng giá (khách sẽ không đặt được)"),
                    'url' => $sanThieuGia
                        ? route('quan-tri.bang-gia.index', [$sanThieuGia->ma_co_so, $sanThieuGia->ma_san])
                        : ($sansHoatDong->first()
                            ? route('quan-tri.bang-gia.index', [$sansHoatDong->first()->ma_co_so, $sansHoatDong->first()->ma_san])
                            : route('quan-tri.co-so.index')),
                    'nhan_nut' => $soSanThieuGia > 0 ? 'Thiết lập giá ngay' : 'Xem bảng giá',
                ],
                [
                    'so' => 4,
                    'tieu_de' => 'Thiết lập dịch vụ đi kèm',
                    'hoan_thanh' => $soDichVu > 0,
                    'mo_ta' => $soDichVu > 0
                        ? "Đã có {$soDichVu} dịch vụ (thuê vợt, cầu, nước...)"
                        : 'Thêm dịch vụ đi kèm để khách chọn ngay khi đặt sân',
                    'url' => route('quan-tri.dich-vu.index'),
                    'nhan_nut' => $soDichVu > 0 ? 'Quản lý dịch vụ' : '+ Thêm dịch vụ',
                ],
            ];

            $soBuocXong = collect($cacBuoc)->where('hoan_thanh', true)->count();
            $checklistThietLap = [
                'cac_buoc' => $cacBuoc,
                'so_xong' => $soBuocXong,
                'tong' => count($cacBuoc),
                'da_san_sang' => $soBuocXong === count($cacBuoc),
            ];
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
            'checklistThietLap',
            'homNay',
        ));
    }
}
