<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\DonDatSan;
use App\Models\GiaoDichDiem;
use App\Models\HangKhachHang;
use App\Models\HoSoKhachHang;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\VaiTro;
use App\Services\ChamSoc\TichDiemService;
use App\Services\NhatKyService;
use App\Services\ThongBaoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý khách hàng trong khu vực Chăm sóc khách hàng:
 * xem danh sách, tìm kiếm/lọc theo hạng & trạng thái, xem hồ sơ chi tiết + lịch sử đơn & điểm,
 * cập nhật thông tin, khóa/mở khóa tài khoản và điều chỉnh điểm thưởng.
 */
class KhachHangController extends Controller
{
    public function index(Request $request): View
    {
        $cacHang = HangKhachHang::orderBy('diem_toi_thieu')->get();
        $hangMacDinh = $cacHang->first();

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

        // Thống kê tổng quan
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

    public function show(NguoiDung $khachHang, TichDiemService $tichDiemService): View
    {
        $this->chiKhachHang($khachHang);

        $hoSo = $tichDiemService->hoSoKhach($khachHang)->load('hang');
        $cacHang = HangKhachHang::orderBy('diem_toi_thieu')->get();

        $thongKeDon = DonDatSan::where('ma_khach_hang', $khachHang->ma_nguoi_dung)
            ->selectRaw("
                COUNT(*) as tong_don,
                SUM(CASE WHEN trang_thai = 'HOAN_THANH' THEN 1 ELSE 0 END) as don_hoan_thanh,
                SUM(CASE WHEN trang_thai = 'DA_HUY' THEN 1 ELSE 0 END) as don_huy,
                COALESCE(SUM(CASE WHEN trang_thai = 'HOAN_THANH' THEN tong_thanh_toan ELSE 0 END), 0) as tong_chi_tieu
            ")
            ->first();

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

    public function update(Request $request, NguoiDung $khachHang, TichDiemService $tichDiemService, NhatKyService $nhatKy): RedirectResponse
    {
        $this->chiKhachHang($khachHang);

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

        $hoSo = $tichDiemService->hoSoKhach($khachHang);
        $cu = [
            'ho_ten' => $khachHang->ho_ten,
            'so_dien_thoai' => $khachHang->so_dien_thoai,
            'email' => $khachHang->email,
            'ngay_sinh' => $hoSo->ngay_sinh?->toDateString(),
            'gioi_tinh' => $hoSo->gioi_tinh,
            'ghi_chu' => $hoSo->ghi_chu,
        ];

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

        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::KHACH_HANG_SUA,
            doiTuongLoai: 'nguoi_dung',
            doiTuongId: (int) $khachHang->ma_nguoi_dung,
            moTa: "Cập nhật thông tin khách hàng {$khachHang->ho_ten} (#{$khachHang->ma_nguoi_dung}).",
            nguoiThucHien: $request->user(),
            duLieuCu: $cu,
            duLieuMoi: $duLieu,
        );

        return back()->with('thanh_cong', "Đã cập nhật thông tin khách hàng {$khachHang->ho_ten}.");
    }

    public function doiTrangThai(Request $request, NguoiDung $khachHang, NhatKyService $nhatKy): RedirectResponse
    {
        $this->chiKhachHang($khachHang);

        if (! in_array($khachHang->trang_thai, ['ACTIVE', 'LOCKED'], true)) {
            return back()->with('loi', 'Chỉ khóa hoặc mở khóa được tài khoản đang hoạt động hoặc đang khóa.');
        }

        $trangThaiCu = $khachHang->trang_thai;
        $trangThaiMoi = $trangThaiCu === 'ACTIVE' ? 'LOCKED' : 'ACTIVE';

        $khachHang->forceFill(['trang_thai' => $trangThaiMoi])->save();

        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::KHACH_HANG_DOI_TRANG_THAI,
            doiTuongLoai: 'nguoi_dung',
            doiTuongId: (int) $khachHang->ma_nguoi_dung,
            moTa: ($trangThaiMoi === 'LOCKED' ? 'Khóa' : 'Mở khóa')." tài khoản khách hàng {$khachHang->ho_ten} (#{$khachHang->ma_nguoi_dung}).",
            nguoiThucHien: $request->user(),
            duLieuCu: ['trang_thai' => $trangThaiCu],
            duLieuMoi: ['trang_thai' => $trangThaiMoi],
        );

        return back()->with(
            'thanh_cong',
            $trangThaiMoi === 'LOCKED'
                ? "Đã khóa tài khoản khách hàng {$khachHang->ho_ten}."
                : "Đã mở khóa tài khoản khách hàng {$khachHang->ho_ten}."
        );
    }

    public function dieuChinhDiem(
        Request $request,
        NguoiDung $khachHang,
        TichDiemService $tichDiemService,
        NhatKyService $nhatKy,
        ThongBaoService $thongBao,
    ): RedirectResponse {
        $this->chiKhachHang($khachHang);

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

            // Cộng điểm tăng cả tích lũy; trừ điểm chỉ giảm điểm khả dụng (không âm tích lũy).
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

        $dau = $soDiem > 0 ? '+' : '';
        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::KHACH_HANG_DIEU_CHINH_DIEM,
            doiTuongLoai: 'ho_so_khach_hang',
            doiTuongId: (int) $khachHang->ma_nguoi_dung,
            moTa: "Điều chỉnh {$dau}{$soDiem} điểm cho khách {$khachHang->ho_ten}. Lý do: {$lyDo}",
            nguoiThucHien: $request->user(),
            duLieuCu: ['diem_kha_dung' => $ketQua['kha_dung_cu']],
            duLieuMoi: ['so_diem' => $soDiem, 'diem_kha_dung' => $ketQua['kha_dung_moi'], 'ly_do' => $lyDo],
        );

        $thongBao->gui(
            nguoiNhan: $khachHang,
            tieuDe: "Điều chỉnh điểm thưởng ({$dau}{$soDiem} điểm)",
            noiDung: "Quản trị viên đã điều chỉnh {$dau}{$soDiem} điểm cho tài khoản của bạn. Lý do: {$lyDo}. Số dư điểm khả dụng hiện tại: {$ketQua['kha_dung_moi']} điểm.",
            loai: 'TICH_DIEM',
            lienKet: route('tich-diem.index', [], false),
        );

        return back()->with('thanh_cong', "Đã điều chỉnh {$dau}{$soDiem} điểm cho khách hàng {$khachHang->ho_ten}.");
    }

    private function khachHangQuery(): Builder
    {
        return NguoiDung::query()->whereHas('vaiTro', fn ($q) => $q->where('ma_code', VaiTro::CUSTOMER));
    }

    private function chiKhachHang(NguoiDung $nguoiDung): void
    {
        if (! $nguoiDung->isCustomer()) {
            abort(404);
        }
    }
}
