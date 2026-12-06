<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use App\Models\LichDatCoDinh;
use App\Models\San;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\LichCoDinhService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller trang đăng ký lịch đặt sân cố định định kỳ cho khách hàng.
 */
class LichCoDinhController extends Controller
{
    /**
     * Hiển thị giao diện đăng ký lịch cố định kèm bảng giá ước tính và danh sách lịch đã đăng ký của khách.
     */
    public function index(Request $request, GiaiPhongGiuChoService $giaiPhong): View
    {
        // Giải phóng đơn giữ chỗ quá hạn và lấy danh sách cơ sở có sân đang hoạt động
        $giaiPhong->giaiPhongNeuCan();

        $danhSachCoSo = CoSoSan::with([
            'sans' => fn ($q) => $q->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->orderBy('so_san'),
        ])
            ->where('dang_hoat_dong', true)
            ->whereHas('sans', fn ($q) => $q->where('trang_thai', San::TRANG_THAI_HOAT_DONG))
            ->orderBy('ten_co_so')
            ->get();

        // Lấy bảng giá ngày thường của từng sân để frontend tính chi phí ước tính
        $maSans = $danhSachCoSo->flatMap->sans->pluck('ma_san');
        $bangGiaTheoSan = $maSans->isEmpty()
            ? collect()
            : BangGiaSan::whereIn('ma_san', $maSans)
                ->where('loai_ngay', 'NGAY_THUONG')
                ->where('dang_hoat_dong', true)
                ->whereIn('loai_khach', ['CO_DINH', 'VANG_LAI'])
                ->orderByRaw("FIELD(loai_khach, 'CO_DINH', 'VANG_LAI')")
                ->orderBy('gio_bat_dau')
                ->get()
                ->groupBy('ma_san');

        // Chuẩn bị dữ liệu cơ sở, sân và bảng giá cho JavaScript tính tạm tính
        $duLieuCoSoJs = $danhSachCoSo->map(function (CoSoSan $cs) use ($bangGiaTheoSan) {
            return [
                'ma_co_so' => (int) $cs->ma_co_so,
                'ten_co_so' => $cs->ten_co_so,
                'gio_mo_cua' => substr((string) $cs->gio_mo_cua, 0, 5),
                'gio_dong_cua' => substr((string) $cs->gio_dong_cua, 0, 5),
                'phan_tram_giam_co_dinh' => $cs->phanTramGiamCoDinh(),
                'sans' => $cs->sans->map(function (San $s) use ($bangGiaTheoSan) {
                    $gias = $bangGiaTheoSan->get($s->ma_san, collect());
                    $giaCoDinh = $gias->where('loai_khach', 'CO_DINH');
                    $giaDung = $giaCoDinh->isNotEmpty() ? $giaCoDinh : $gias->where('loai_khach', 'VANG_LAI');

                    return [
                        'ma_san' => (int) $s->ma_san,
                        'ten_san' => $s->ten_san,
                        'bang_gia' => $giaDung->values()->map(fn ($g) => [
                            'tu' => substr((string) $g->gio_bat_dau, 0, 5),
                            'den' => substr((string) $g->gio_ket_thuc, 0, 5),
                            'gia_gio' => (float) $g->gia_moi_gio,
                        ])->all(),
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        // Lấy danh sách lịch cố định gần đây nếu khách hàng đã đăng nhập
        $lichCuaToi = Auth::check() && Auth::user()->isCustomer()
            ? LichDatCoDinh::with(['san.coSo'])
                ->where('ma_khach_hang', Auth::id())
                ->latest('ma_lich_co_dinh')
                ->limit(15)
                ->get()
            : collect();

        return view('lich-co-dinh.index', compact('danhSachCoSo', 'duLieuCoSoJs', 'lichCuaToi'));
    }

    /**
     * Xác thực thông tin và tạo đơn đăng ký lịch cố định cho khách hàng.
     */
    public function store(Request $request, LichCoDinhService $service): RedirectResponse
    {
        // Kiểm tra dữ liệu đăng ký lịch cố định
        $duLieu = $request->validate([
            'ma_san' => ['required', 'integer', 'exists:san,ma_san'],
            'tu_ngay' => ['required', 'date_format:Y-m-d'],
            'so_ngay' => ['required', 'integer', 'min:7', 'max:31'],
            'cac_thu' => ['required', 'array', 'min:1'],
            'cac_thu.*' => ['integer', 'between:1,7'],
            'gio_bat_dau' => ['required', 'regex:/^\d{2}:(00|30)$/'],
            'gio_ket_thuc' => ['required', 'regex:/^\d{2}:(00|30)$/'],
        ], [
            'cac_thu.required' => 'Vui lòng chọn ít nhất một thứ trong tuần.',
        ]);

        $san = San::with('coSo')->findOrFail((int) $duLieu['ma_san']);

        // Tạo lịch cố định và đơn thanh toán đầu tiên qua LichCoDinhService
        try {
            $kq = $service->khachTuDangKy(
                $request->user(),
                $san,
                $duLieu['cac_thu'],
                $duLieu['gio_bat_dau'],
                $duLieu['gio_ket_thuc'],
                $duLieu['tu_ngay'],
                (int) $duLieu['so_ngay'],
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        // Tổng hợp thông báo kết quả (kèm các ngày trùng lịch đã tự động bỏ qua nếu có)
        $phanTram = $san->coSo?->phanTramGiamCoDinh() ?? 10.0;
        $nhanGiam = rtrim(rtrim(number_format($phanTram, 2, '.', ''), '0'), '.');
        $thongBao = $phanTram > 0
            ? "Đã tạo đơn lịch cố định (giảm {$nhanGiam}% tổng hóa đơn)! Vui lòng thanh toán để khóa sân."
            : 'Đã tạo đơn lịch cố định! Vui lòng thanh toán để khóa sân.';
        if (! empty($kq['boQua'])) {
            $thongBao .= ' Đã tự động bỏ qua '.count($kq['boQua']).' ngày bị trùng lịch: '.implode(', ', array_slice($kq['boQua'], 0, 5)).(count($kq['boQua']) > 5 ? '...' : '');
        }

        return redirect()
            ->route('don-cua-toi.show', $kq['don'])
            ->with('thanh_cong', $thongBao);
    }
}
