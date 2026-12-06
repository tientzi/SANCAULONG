<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\DonDatSan;
use App\Models\GiaoDichDiem;
use App\Models\HangKhachHang;
use App\Models\HoSoKhachHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use App\Services\ChamSoc\TichDiemService;
use App\Services\ThongBaoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý thông tin khách hàng, lịch sử đặt sân, trạng thái tài khoản và điểm tích lũy.
 */
class KhachHangController extends Controller
{
    /** Hiển thị danh sách khách hàng kèm bộ lọc, sắp xếp và thống kê theo hạng. */
    public function index(Request $request): View
    {
        $cacHang = HangKhachHang::orderBy('diem_toi_thieu')->get();
        $hangMacDinh = $cacHang->first();

        // Khởi tạo truy vấn khách hàng kèm tổng đơn và tổng chi tiêu hoàn thành
        $query = $this->khachHangQuery()
            ->with(['hoSoKhachHang.hang'])
            ->withCount([
                'donDatSans as tong_don_count',
                'donDatSans as don_hoan_thanh_count' => fn ($q) => $q->where('trang_thai', 'HOAN_THANH'),
            ])
            ->withSum(
                ['donDatSans as tong_chi_tieu' => fn ($q) => $q->where('trang_thai', 'HOAN_THANH')],
                'tong_thanh_toan'
            );

        // Lọc theo từ khóa, hạng thành viên và trạng thái tài khoản
        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim((string) $request->input('tu_khoa'));
            $query->where(function (Builder $q) use ($tuKhoa) {
                $q->where('ho_ten', 'like', "%{$tuKhoa}%")
                    ->orWhere('so_dien_thoai', 'like', "%{$tuKhoa}%")
                    ->orWhere('email', 'like', "%{$tuKhoa}%");
            });
        }

        if ($request->filled('ma_hang')) {
            $maHang = (int) $request->input('ma_hang');
            if ($hangMacDinh && $maHang === (int) $hangMacDinh->ma_hang) {
                $query->where(function (Builder $q) use ($maHang) {
                    $q->whereHas('hoSoKhachHang', fn ($q2) => $q2->where('ma_hang', $maHang)->orWhereNull('ma_hang'))
                        ->orDoesntHave('hoSoKhachHang');
                });
            } else {
                $query->whereHas('hoSoKhachHang', fn ($q) => $q->where('ma_hang', $maHang));
            }
        }

        if (in_array($request->input('trang_thai'), ['ACTIVE', 'CHUA_KICH_HOAT', 'LOCKED'], true)) {
            $query->where('trang_thai', $request->input('trang_thai'));
        }

        // Sắp xếp danh sách theo tiêu chí được chọn
        $sapXep = (string) $request->input('sap_xep', 'moi_nhat');
        if ($sapXep === 'diem_cao') {
            $query->orderByDesc(
                HoSoKhachHang::select('diem_tich_luy')
                    ->whereColumn('ho_so_khach_hang.ma_nguoi_dung', 'nguoi_dung.ma_nguoi_dung')
                    ->limit(1)
            )->orderByDesc('nguoi_dung.ma_nguoi_dung');
        } elseif ($sapXep === 'chi_tieu') {
            $query->orderByDesc('tong_chi_tieu')->orderByDesc('nguoi_dung.ma_nguoi_dung');
        } else {
            $query->orderByDesc('nguoi_dung.ma_nguoi_dung');
        }

        $danhSachKhach = $query->paginate(15)->withQueryString();

        // Thống kê tổng quan số khách theo trạng thái và từng hạng thành viên
        $tongKhach = $this->khachHangQuery()->count();
        $soDangHoatDong = $this->khachHangQuery()->where('trang_thai', 'ACTIVE')->count();
        $soBiKhoa = $this->khachHangQuery()->where('trang_thai', 'LOCKED')->count();

        $demTheoHangRaw = DB::table('nguoi_dung as nd')
            ->join('vai_tro as vt', 'vt.ma_vai_tro', '=', 'nd.ma_vai_tro')
            ->leftJoin('ho_so_khach_hang as hs', 'hs.ma_nguoi_dung', '=', 'nd.ma_nguoi_dung')
            ->where('vt.ma_code', VaiTro::CUSTOMER)
            ->selectRaw('COALESCE(hs.ma_hang, ?) as ma_hang_hieu_luc, COUNT(*) as tong', [$hangMacDinh?->ma_hang ?? 0])
            ->groupBy('ma_hang_hieu_luc')
            ->pluck('tong', 'ma_hang_hieu_luc');

        return view('quan-tri.khach-hang.index', compact(
            'danhSachKhach',
            'cacHang',
            'hangMacDinh',
            'tongKhach',
            'soDangHoatDong',
            'soBiKhoa',
            'demTheoHangRaw',
            'sapXep',
        ));
    }

    /** Xem hồ sơ chi tiết, thống kê chi tiêu, lịch sử đơn và lịch sử điểm của khách hàng. */
    public function show(NguoiDung $khachHang, TichDiemService $tichDiemService): View
    {
        $this->chiKhachHang($khachHang);

        // Lấy hồ sơ tích điểm và bảng hạng thành viên
        $hoSo = $tichDiemService->hoSoKhach($khachHang)->load('hang');
        $cacHang = HangKhachHang::orderBy('diem_toi_thieu')->get();

        // Tổng hợp số liệu đơn đặt sân và chi tiêu của khách
        $thongKeDon = DonDatSan::where('ma_khach_hang', $khachHang->ma_nguoi_dung)
            ->selectRaw("
                COUNT(*) as tong_don,
                SUM(CASE WHEN trang_thai = 'HOAN_THANH' THEN 1 ELSE 0 END) as don_hoan_thanh,
                SUM(CASE WHEN trang_thai = 'DA_HUY' THEN 1 ELSE 0 END) as don_huy,
                COALESCE(SUM(CASE WHEN trang_thai = 'HOAN_THANH' THEN tong_thanh_toan ELSE 0 END), 0) as tong_chi_tieu
            ")
            ->first();

        // Lấy danh sách đơn gần đây và lịch sử giao dịch điểm
        $donGanDay = DonDatSan::with(['chiTietDatSans.san.coSo'])
            ->where('ma_khach_hang', $khachHang->ma_nguoi_dung)
            ->orderByDesc('ma_don_dat')
            ->paginate(10, ['*'], 'trang_don')
            ->withQueryString();

        $lichSuDiem = GiaoDichDiem::where('ma_khach_hang', $khachHang->ma_nguoi_dung)
            ->orderByDesc('ma_giao_dich_diem')
            ->limit(20)
            ->get();

        return view('quan-tri.khach-hang.show', compact(
            'khachHang',
            'hoSo',
            'cacHang',
            'thongKeDon',
            'donGanDay',
            'lichSuDiem',
        ));
    }

    /** Cập nhật thông tin tài khoản và hồ sơ cá nhân của khách hàng. */
    public function update(Request $request, NguoiDung $khachHang, TichDiemService $tichDiemService): RedirectResponse
    {
        $this->chiKhachHang($khachHang);

        // Kiểm tra dữ liệu đầu vào và đảm bảo có ít nhất số điện thoại hoặc email
        $duLieu = $request->validate([
            'ho_ten' => ['required', 'string', 'max:150'],
            'so_dien_thoai' => [
                'nullable',
                'string',
                'regex:/^0\d{9,10}$/',
                Rule::unique('nguoi_dung', 'so_dien_thoai')->ignore($khachHang->ma_nguoi_dung, 'ma_nguoi_dung'),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('nguoi_dung', 'email')->ignore($khachHang->ma_nguoi_dung, 'ma_nguoi_dung'),
            ],
            'ngay_sinh' => ['nullable', 'date', 'before:today'],
            'gioi_tinh' => ['nullable', 'in:NAM,NU,KHAC'],
            'ghi_chu' => ['nullable', 'string', 'max:1000'],
        ], [
            'so_dien_thoai.regex' => 'Số điện thoại phải gồm 10–11 chữ số và bắt đầu bằng số 0.',
            'so_dien_thoai.unique' => 'Số điện thoại này đã thuộc về tài khoản khác.',
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
        ]);

        if (empty($duLieu['so_dien_thoai']) && empty($duLieu['email'])) {
            return back()->withInput()->withErrors([
                'so_dien_thoai' => 'Khách hàng phải có ít nhất số điện thoại hoặc email.',
            ]);
        }

        // Lưu đồng bộ thông tin tài khoản và hồ sơ khách hàng trong transaction
        $hoSo = $tichDiemService->hoSoKhach($khachHang);

        DB::transaction(function () use ($khachHang, $hoSo, $duLieu) {
            $khachHang->update([
                'ho_ten' => trim($duLieu['ho_ten']),
                'so_dien_thoai' => ! empty($duLieu['so_dien_thoai']) ? trim($duLieu['so_dien_thoai']) : null,
                'email' => ! empty($duLieu['email']) ? strtolower(trim($duLieu['email'])) : null,
            ]);

            $hoSo->update([
                'ngay_sinh' => $duLieu['ngay_sinh'] ?: null,
                'gioi_tinh' => $duLieu['gioi_tinh'] ?: null,
                'ghi_chu' => isset($duLieu['ghi_chu']) && trim($duLieu['ghi_chu']) !== '' ? trim($duLieu['ghi_chu']) : null,
            ]);
        });

        return back()->with('thanh_cong', "Đã cập nhật thông tin khách hàng {$khachHang->ho_ten}.");
    }

    /** Khóa hoặc mở khóa tài khoản khách hàng. */
    public function doiTrangThai(Request $request, NguoiDung $khachHang): RedirectResponse
    {
        $this->chiKhachHang($khachHang);

        if (! in_array($khachHang->trang_thai, ['ACTIVE', 'LOCKED'], true)) {
            return back()->with('loi', 'Chỉ khóa hoặc mở khóa được tài khoản đang hoạt động hoặc đang khóa.');
        }

        $trangThaiMoi = $khachHang->trang_thai === 'ACTIVE' ? 'LOCKED' : 'ACTIVE';

        $khachHang->forceFill(['trang_thai' => $trangThaiMoi])->save();

        return back()->with(
            'thanh_cong',
            $trangThaiMoi === 'LOCKED'
                ? "Đã khóa tài khoản khách hàng {$khachHang->ho_ten}."
                : "Đã mở khóa tài khoản khách hàng {$khachHang->ho_ten}."
        );
    }

    /** Cộng hoặc trừ điểm thưởng thủ công cho khách hàng và gửi thông báo. */
    public function dieuChinhDiem(
        Request $request,
        NguoiDung $khachHang,
        TichDiemService $tichDiemService,
        ThongBaoService $thongBao,
    ): RedirectResponse {
        $this->chiKhachHang($khachHang);

        // Kiểm tra số điểm điều chỉnh và lý do
        $duLieu = $request->validate([
            'so_diem' => ['required', 'integer', 'not_in:0', 'between:-10000,10000'],
            'ly_do' => ['required', 'string', 'max:400'],
        ], [
            'so_diem.not_in' => 'Số điểm điều chỉnh phải khác 0.',
            'ly_do.required' => 'Vui lòng nhập lý do điều chỉnh điểm.',
        ]);

        $soDiem = (int) $duLieu['so_diem'];
        $lyDo = trim($duLieu['ly_do']);
        $tichDiemService->hoSoKhach($khachHang);

        // Khóa hồ sơ trong transaction để cập nhật điểm, hạng và lưu lịch sử giao dịch
        $ketQua = DB::transaction(function () use ($khachHang, $soDiem, $lyDo) {
            /** @var HoSoKhachHang $hoSo */
            $hoSo = HoSoKhachHang::whereKey($khachHang->ma_nguoi_dung)->lockForUpdate()->firstOrFail();

            $khaDungCu = (int) $hoSo->diem_kha_dung;
            $tichLuyCu = (int) $hoSo->diem_tich_luy;
            $khaDungMoi = $khaDungCu + $soDiem;

            if ($khaDungMoi < 0) {
                $soTru = abs($soDiem);

                return ['loi' => "Khách chỉ còn {$khaDungCu} điểm khả dụng, không thể trừ {$soTru} điểm."];
            }

            // Cộng điểm làm tăng cả điểm tích lũy; trừ điểm chỉ giảm điểm khả dụng
            $tichLuyMoi = $soDiem > 0 ? $tichLuyCu + $soDiem : $tichLuyCu;

            $hangPhuHop = HangKhachHang::query()
                ->where('diem_toi_thieu', '<=', $tichLuyMoi)
                ->orderByDesc('diem_toi_thieu')
                ->first();

            $hoSo->update([
                'diem_kha_dung' => $khaDungMoi,
                'diem_tich_luy' => $tichLuyMoi,
                'ma_hang' => $hangPhuHop?->ma_hang ?? $hoSo->ma_hang,
            ]);

            GiaoDichDiem::create([
                'ma_khach_hang' => $khachHang->ma_nguoi_dung,
                'loai' => 'DIEU_CHINH',
                'so_diem' => $soDiem,
                'so_du_sau' => $khaDungMoi,
                'tham_chieu_loai' => 'quan_tri',
                'tham_chieu_id' => $khachHang->ma_nguoi_dung,
                'mo_ta' => 'Điều chỉnh thủ công: '.$lyDo,
            ]);

            return [
                'loi' => null,
                'kha_dung_cu' => $khaDungCu,
                'kha_dung_moi' => $khaDungMoi,
                'tich_luy_moi' => $tichLuyMoi,
                'ten_hang' => $hangPhuHop?->ten_hang,
            ];
        });

        if ($ketQua['loi'] !== null) {
            return back()->withInput()->with('loi', $ketQua['loi']);
        }

        // Gửi thông báo biến động điểm cho khách hàng
        $dau = $soDiem > 0 ? '+' : '';

        $thongBao->gui(
            nguoiNhan: $khachHang,
            tieuDe: "Điều chỉnh điểm thưởng ({$dau}{$soDiem} điểm)",
            noiDung: "Quản trị viên đã điều chỉnh {$dau}{$soDiem} điểm cho tài khoản của bạn. Lý do: {$lyDo}. Số dư điểm khả dụng hiện tại: {$ketQua['kha_dung_moi']} điểm.",
            loai: 'TICH_DIEM',
            lienKet: route('tich-diem.index', [], false),
        );

        return back()->with('thanh_cong', "Đã điều chỉnh {$dau}{$soDiem} điểm cho khách hàng {$khachHang->ho_ten}.");
    }

    /** Khởi tạo truy vấn chỉ lấy người dùng có vai trò khách hàng. */
    private function khachHangQuery(): Builder
    {
        return NguoiDung::query()->whereHas('vaiTro', fn ($q) => $q->where('ma_code', VaiTro::CUSTOMER));
    }

    /** Đảm bảo đối tượng thao tác đúng là tài khoản khách hàng. */
    private function chiKhachHang(NguoiDung $nguoiDung): void
    {
        if (! $nguoiDung->isCustomer()) {
            abort(404);
        }
    }
}
