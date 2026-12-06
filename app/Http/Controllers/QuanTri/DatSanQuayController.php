<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\DatSanQuayRequest;
use App\Models\DichVu;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\GiaiPhongGiuChoService;
use App\Services\DatSan\KhachTaiQuayService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\LuoiGioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Xử lý nghiệp vụ đặt sân trực tiếp tại quầy cho nhân viên và chủ sân.
 */
class DatSanQuayController extends Controller
{
    /** Hiển thị lưới giờ trống và danh sách dịch vụ để tạo đơn tại quầy. */
    public function index(Request $request, LuoiGioService $luoiGio, GiaiPhongGiuChoService $giaiPhong): View
    {
        // Giải phóng đơn giữ chỗ quá hạn trước khi dựng lưới giờ
        $giaiPhong->giaiPhongNeuCan();

        /** @var NguoiDung $user */
        $user = Auth::user();

        // Chọn cơ sở, ngày chơi và nạp lưới giờ cùng dịch vụ đi kèm
        $danhSachCoSo = $user->coSoDuocQuanLy()->where('dang_hoat_dong', true)->get();
        $coSo = $danhSachCoSo->firstWhere('ma_co_so', (int) $request->input('ma_co_so')) ?? $danhSachCoSo->first();
        $ngay = $luoiGio->chuanHoaNgay($request->input('ngay'));
        $luoi = $coSo ? $luoiGio->dungLuoi($coSo, $ngay) : null;
        $cacNgay = $luoiGio->cacNgayDatDuoc();
        $danhSachDichVu = $coSo
            ? DichVu::where('ma_co_so', $coSo->ma_co_so)->where('dang_hoat_dong', true)->orderBy('ten_dich_vu')->get()
            : collect();

        return view('quan-tri.dat-san-quay.index', compact('danhSachCoSo', 'coSo', 'ngay', 'luoi', 'cacNgay', 'danhSachDichVu'));
    }

    /** Tra cứu nhanh thông tin khách hàng theo số điện thoại khi nhập form tại quầy. */
    public function timKhach(Request $request): JsonResponse
    {
        // Chuẩn hóa và kiểm tra định dạng số điện thoại
        $sdt = preg_replace('/\D+/', '', (string) $request->query('sdt', ''));
        if (! preg_match('/^0\d{9,10}$/', $sdt)) {
            return response()->json(['tim_thay' => false]);
        }

        // Tìm tài khoản khách hàng kèm thông tin hạng và điểm thưởng
        $nguoiDung = NguoiDung::with(['vaiTro', 'hoSoKhachHang.hang'])
            ->where('so_dien_thoai', $sdt)
            ->first();

        if (! $nguoiDung) {
            return response()->json(['tim_thay' => false]);
        }

        if (! $nguoiDung->isCustomer()) {
            return response()->json([
                'tim_thay' => false,
                'la_nhan_su' => true,
                'thong_bao' => 'Số điện thoại này thuộc tài khoản nhân sự/quản trị, không thể dùng để đặt hộ khách.',
            ]);
        }

        return response()->json([
            'tim_thay' => true,
            'ho_ten' => $nguoiDung->ho_ten,
            'hang' => $nguoiDung->hoSoKhachHang?->hang?->ten_hang ?? 'Thành viên mới',
            'diem_kha_dung' => (int) ($nguoiDung->hoSoKhachHang?->diem_kha_dung ?? 0),
        ]);
    }

    /** Tạo đơn giữ chỗ tại quầy từ các ô giờ đã chọn trên lưới. */
    public function store(DatSanQuayRequest $request, KhachTaiQuayService $khachTaiQuay, DatSanService $datSan): RedirectResponse
    {
        $duLieu = $request->validated();
        $nhanVien = $request->user();

        // Chuyển danh sách ô chọn trên lưới thành các khung giờ đặt
        $khungGios = array_map(function (string $o) use ($duLieu) {
            [$maSan, $gio] = explode('|', $o);
            [$h, $p] = array_map('intval', explode(':', $gio));
            $ketThuc = $h * 60 + $p + LuoiGioService::BUOC_PHUT;

            return new KhungGioDat((int) $maSan, $duLieu['ngay'], $gio, sprintf('%02d:%02d', intdiv($ketThuc, 60), $ketThuc % 60));
        }, $duLieu['o']);

        // Tìm hoặc tạo nhanh tài khoản khách và khởi tạo đơn giữ chỗ
        try {
            $khach = $khachTaiQuay->timHoacTao($duLieu['so_dien_thoai'], $duLieu['ho_ten'] ?? '', $nhanVien);
            $don = $datSan->taoDonGiuCho(
                $khach,
                $khungGios,
                $duLieu['ma_khuyen_mai'] ?? null,
                $nhanVien,
                $duLieu['kieu_giu_cho'],
                $duLieu['ghi_chu'] ?? null,
                $duLieu['dich_vu'] ?? [],
                $duLieu['kieu_thanh_toan_dich_vu'] ?? DonDatSan::KIEU_TT_DICH_VU_TINH_SAU,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', "Đã giữ chỗ cho {$khach->ho_ten} ({$khach->so_dien_thoai}). Thu tiền (cọc tối thiểu 50%) để chốt đơn.");
    }
}
