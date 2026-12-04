<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\DatLaiMatKhauNhanVienRequest;
use App\Http\Requests\QuanTri\StoreNhanVienRequest;
use App\Http\Requests\QuanTri\UpdateNhanVienRequest;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\VaiTro;
use App\Services\NhatKyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Quản lý tài khoản nhân viên (STAFF) dành cho ADMIN và OWNER.
 * - ADMIN: quản lý nhân viên của mọi cơ sở.
 * - OWNER: chỉ quản lý nhân viên thuộc các cơ sở mình làm chủ.
 */
class NhanVienController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $maCoSos = $danhSachCoSo->pluck('ma_co_so');

        $query = $this->nhanVienDuocQuanLy($user, $maCoSos)
            ->with(['coSo', 'coSoPhuTrachs', 'vaiTro']);

        if ($request->filled('ma_co_so') && $maCoSos->contains((int) $request->input('ma_co_so'))) {
            $locId = (int) $request->input('ma_co_so');
            $query->where(fn ($q) => $q->where('ma_co_so', $locId)->orWhereHas('coSoPhuTrachs', fn ($q2) => $q2->where('co_so_san.ma_co_so', $locId)));
        }

        if (in_array($request->input('trang_thai'), ['ACTIVE', 'LOCKED'], true)) {
            $query->where('trang_thai', $request->input('trang_thai'));
        }

        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ho_ten', 'like', "%{$tuKhoa}%")
                    ->orWhere('so_dien_thoai', 'like', "%{$tuKhoa}%")
                    ->orWhere('email', 'like', "%{$tuKhoa}%");
            });
        }

        $danhSachNhanVien = $query->orderByDesc('ma_nguoi_dung')->paginate(15)->withQueryString();

        return view('quan-tri.nhan-vien.index', compact('danhSachNhanVien', 'danhSachCoSo'));
    }

    public function create(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();

        return view('quan-tri.nhan-vien.create', compact('danhSachCoSo'));
    }

    public function store(StoreNhanVienRequest $request, NhatKyService $nhatKy): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $duLieu = $request->validated();

        $coSoIds = array_values(array_unique(array_map('intval', $duLieu['ma_co_sos'] ?? [$duLieu['ma_co_so']])));
        $coSos = CoSoSan::whereIn('ma_co_so', $coSoIds)->get();
        foreach ($coSos as $cs) {
            if (! $user->coQuyenTrenCoSo($cs)) {
                abort(403, 'Bạn không có quyền thêm nhân viên cho cơ sở này.');
            }
        }
        $coSoChinh = $coSos->firstOrFail();

        $vaiTroCode = $duLieu['vai_tro_code'] ?? VaiTro::STAFF;
        $vaiTro = VaiTro::where('ma_code', $vaiTroCode)->firstOrFail();

        $nhanVien = NguoiDung::create([
            'ma_vai_tro' => $vaiTro->ma_vai_tro,
            'ho_ten' => $duLieu['ho_ten'],
            'so_dien_thoai' => $duLieu['so_dien_thoai'],
            'email' => $duLieu['email'],
            'mat_khau_hash' => $duLieu['mat_khau'],
            'trang_thai' => 'ACTIVE',
            'da_xac_thuc_dien_thoai' => true,
            'ma_nguoi_tao' => $user->ma_nguoi_dung,
            'ma_co_so' => $coSoChinh->ma_co_so,
        ]);
        $nhanVien->coSoPhuTrachs()->sync($coSoIds);

        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::NHAN_VIEN_THEM,
            doiTuongLoai: 'nguoi_dung',
            doiTuongId: (int) $nhanVien->ma_nguoi_dung,
            moTa: sprintf('Tạo tài khoản %s %s (%s) phụ trách %d cơ sở.', $vaiTro->ten_vai_tro, $nhanVien->ho_ten, $nhanVien->so_dien_thoai, count($coSoIds)),
            nguoiThucHien: $user,
            maCoSo: (int) $coSoChinh->ma_co_so,
            duLieuMoi: $nhanVien->only(['ho_ten', 'so_dien_thoai', 'email', 'ma_co_so', 'trang_thai']) + ['vai_tro' => $vaiTroCode, 'co_sos' => $coSoIds],
        );

        return redirect()
            ->route('quan-tri.nhan-vien.index')
            ->with('thanh_cong', "Đã tạo tài khoản nhân viên {$nhanVien->ho_ten} thành công.");
    }

    public function edit(NguoiDung $nhanVien): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $this->kiemTraQuyenTrenNhanVien($user, $nhanVien);

        $danhSachCoSo = $user->coSoDuocQuanLy()->get();

        return view('quan-tri.nhan-vien.edit', compact('nhanVien', 'danhSachCoSo'));
    }

    public function update(UpdateNhanVienRequest $request, NguoiDung $nhanVien, NhatKyService $nhatKy): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $this->kiemTraQuyenTrenNhanVien($user, $nhanVien);

        $duLieu = $request->validated();
        $coSoIds = array_values(array_unique(array_map('intval', $duLieu['ma_co_sos'] ?? [$duLieu['ma_co_so']])));
        $coSos = CoSoSan::whereIn('ma_co_so', $coSoIds)->get();
        foreach ($coSos as $cs) {
            if (! $user->coQuyenTrenCoSo($cs)) {
                abort(403, 'Bạn không có quyền gán nhân viên vào cơ sở này.');
            }
        }
        $coSoMoi = $coSos->firstOrFail();

        $duLieuCu = $nhanVien->only(['ho_ten', 'so_dien_thoai', 'email', 'ma_co_so']) + ['co_sos' => $nhanVien->danhSachMaCoSoDuocGan()];
        $capNhat = [
            'ho_ten' => $duLieu['ho_ten'],
            'so_dien_thoai' => $duLieu['so_dien_thoai'],
            'email' => $duLieu['email'],
            'ma_co_so' => $coSoMoi->ma_co_so,
        ];
        if (! empty($duLieu['vai_tro_code'])) {
            $capNhat['ma_vai_tro'] = VaiTro::where('ma_code', $duLieu['vai_tro_code'])->value('ma_vai_tro');
        }
        $nhanVien->update($capNhat);
        $nhanVien->coSoPhuTrachs()->sync($coSoIds);

        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::NHAN_VIEN_SUA,
            doiTuongLoai: 'nguoi_dung',
            doiTuongId: (int) $nhanVien->ma_nguoi_dung,
            moTa: sprintf('Cập nhật thông tin nhân sự %s (%s).', $nhanVien->ho_ten, $nhanVien->so_dien_thoai),
            nguoiThucHien: $user,
            maCoSo: (int) $coSoMoi->ma_co_so,
            duLieuCu: $duLieuCu,
            duLieuMoi: $nhanVien->only(['ho_ten', 'so_dien_thoai', 'email', 'ma_co_so']) + ['co_sos' => $coSoIds],
        );

        return redirect()
            ->route('quan-tri.nhan-vien.index')
            ->with('thanh_cong', "Đã cập nhật thông tin nhân viên {$nhanVien->ho_ten}.");
    }

    public function doiTrangThai(Request $request, NguoiDung $nhanVien, NhatKyService $nhatKy): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $this->kiemTraQuyenTrenNhanVien($user, $nhanVien);

        if (! in_array($nhanVien->trang_thai, ['ACTIVE', 'LOCKED'], true)) {
            return back()->with('loi', 'Không thể thay đổi trạng thái tài khoản này.');
        }

        $trangThaiCu = $nhanVien->trang_thai;
        $trangThaiMoi = $trangThaiCu === 'ACTIVE' ? 'LOCKED' : 'ACTIVE';
        $nhanVien->forceFill(['trang_thai' => $trangThaiMoi])->save();

        $hanhDongText = $trangThaiMoi === 'LOCKED' ? 'Khóa' : 'Mở khóa';
        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::NHAN_VIEN_DOI_TRANG_THAI,
            doiTuongLoai: 'nguoi_dung',
            doiTuongId: (int) $nhanVien->ma_nguoi_dung,
            moTa: sprintf('%s tài khoản nhân viên %s (%s).', $hanhDongText, $nhanVien->ho_ten, $nhanVien->so_dien_thoai),
            nguoiThucHien: $user,
            maCoSo: $nhanVien->ma_co_so ? (int) $nhanVien->ma_co_so : null,
            duLieuCu: ['trang_thai' => $trangThaiCu],
            duLieuMoi: ['trang_thai' => $trangThaiMoi],
        );

        return back()->with('thanh_cong', "Đã {$hanhDongText} tài khoản nhân viên {$nhanVien->ho_ten}.");
    }

    public function datLaiMatKhau(DatLaiMatKhauNhanVienRequest $request, NguoiDung $nhanVien, NhatKyService $nhatKy): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $this->kiemTraQuyenTrenNhanVien($user, $nhanVien);

        $nhanVien->forceFill(['mat_khau_hash' => $request->validated('mat_khau_moi')])->save();

        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::NHAN_VIEN_DAT_LAI_MAT_KHAU,
            doiTuongLoai: 'nguoi_dung',
            doiTuongId: (int) $nhanVien->ma_nguoi_dung,
            moTa: sprintf('Đặt lại mật khẩu cho nhân viên %s (%s).', $nhanVien->ho_ten, $nhanVien->so_dien_thoai),
            nguoiThucHien: $user,
            maCoSo: $nhanVien->ma_co_so ? (int) $nhanVien->ma_co_so : null,
        );

        return back()->with('thanh_cong', "Đã đặt lại mật khẩu cho nhân viên {$nhanVien->ho_ten}.");
    }

    /** @param \Illuminate\Support\Collection<int, int> $maCoSos */
    private function nhanVienDuocQuanLy(NguoiDung $user, $maCoSos): Builder
    {
        $query = NguoiDung::query()
            ->whereHas('vaiTro', fn ($q) => $q->whereIn('ma_code', [VaiTro::STAFF, VaiTro::CASHIER]))
            ->where('trang_thai', '<>', 'DELETED');

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function ($q) use ($user, $maCoSos) {
            $q->whereIn('ma_co_so', $maCoSos)
                ->orWhereHas('coSoPhuTrachs', fn ($q3) => $q3->whereIn('co_so_san.ma_co_so', $maCoSos))
                ->orWhere(fn ($q2) => $q2->whereNull('ma_co_so')->where('ma_nguoi_tao', $user->ma_nguoi_dung));
        });
    }

    private function kiemTraQuyenTrenNhanVien(NguoiDung $user, NguoiDung $nhanVien): void
    {
        if (! $nhanVien->isNhanSuCoSo() || $nhanVien->trang_thai === 'DELETED') {
            abort(404);
        }

        if ($user->isAdmin()) {
            return;
        }

        $coSoIds = $nhanVien->danhSachMaCoSoDuocGan();
        $duocQuanLy = $coSoIds !== []
            && CoSoSan::whereIn('ma_co_so', $coSoIds)->where('ma_chu_san', $user->ma_nguoi_dung)->exists();
        $laNguoiTaoChuaGan = $coSoIds === [] && (int) $nhanVien->ma_nguoi_tao === (int) $user->ma_nguoi_dung;

        if (! $duocQuanLy && ! $laNguoiTaoChuaGan) {
            abort(403, 'Bạn không có quyền quản lý nhân viên này.');
        }
    }
}
