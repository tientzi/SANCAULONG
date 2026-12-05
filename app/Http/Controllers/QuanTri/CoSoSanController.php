<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Concerns\KiemTraQuyenCoSo;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\StoreCoSoSanRequest;
use App\Http\Requests\QuanTri\UpdateCoSoSanRequest;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use App\Services\KiemTraDonSapToiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CoSoSanController extends Controller
{
    use KiemTraQuyenCoSo;

    /**
     * Danh sách cơ sở sân.
     * ADMIN và STAFF xem được tất cả; OWNER chỉ xem cơ sở của mình.
     */
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $query = CoSoSan::query()
            ->with('chuSan')
            ->withCount('sans');

        // Phân quyền dữ liệu theo vai trò
        if ($user->isOwner()) {
            $query->where('ma_chu_san', $user->ma_nguoi_dung);
        }

        // Tìm kiếm theo từ khóa (tên hoặc mã cơ sở)
        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ten_co_so', 'like', "%{$tuKhoa}%")
                    ->orWhere('ma_co_so_code', 'like', "%{$tuKhoa}%")
                    ->orWhere('dia_chi', 'like', "%{$tuKhoa}%");
            });
        }

        $danhSachCoSo = $query->orderByDesc('ma_co_so')->paginate(10)->withQueryString();

        return view('quan-tri.co-so.index', compact('danhSachCoSo'));
    }

    /**
     * Hiển thị form tạo mới cơ sở sân.
     * Chỉ ADMIN và OWNER được tạo mới; STAFF bị từ chối.
     */
    public function create(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới cơ sở sân.');
        }

        $danhSachChuSan = collect();
        if ($user->isAdmin()) {
            $danhSachChuSan = NguoiDung::where('trang_thai', 'ACTIVE')
                ->whereHas('vaiTro', fn ($q) => $q->where('ma_code', VaiTro::OWNER))
                ->orderBy('ho_ten')
                ->get();
        }

        return view('quan-tri.co-so.create', compact('danhSachChuSan'));
    }

    /**
     * Lưu cơ sở sân mới vào cơ sở dữ liệu.
     */
    public function store(StoreCoSoSanRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới cơ sở sân.');
        }

        $validated = $request->validated();

        // Với OWNER: luôn bảo đảm ma_chu_san là ID của chính mình
        if ($user->isOwner()) {
            $validated['ma_chu_san'] = $user->ma_nguoi_dung;
        }

        $validated['dang_hoat_dong'] = $request->has('dang_hoat_dong')
            ? $request->boolean('dang_hoat_dong')
            : true;

        CoSoSan::create($validated);

        return redirect()
            ->route('quan-tri.co-so.index')
            ->with('thanh_cong', 'Thêm mới cơ sở sân thành công.');
    }

    /**
     * Xem thông tin chi tiết một cơ sở sân.
     * OWNER chỉ được xem cơ sở của chính mình.
     */
    public function show(CoSoSan $coSo): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraQuyenCoSo($user, $coSo);

        $coSo->load([
            'chuSan',
            'sans' => fn ($q) => $q->orderBy('so_san')->withCount([
                'bangGiaSans as so_bang_gia_hieu_luc' => fn ($bq) => $bq->where('dang_hoat_dong', true),
            ]),
        ]);
        $coSo->loadCount('sans');
        $soDichVuHoatDong = DichVu::where('ma_co_so', $coSo->ma_co_so)
            ->where('dang_hoat_dong', true)
            ->count();

        return view('quan-tri.co-so.show', compact('coSo', 'soDichVuHoatDong'));
    }

    /**
     * Hiển thị form chỉnh sửa cơ sở sân.
     */
    public function edit(CoSoSan $coSo): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa cơ sở sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        $danhSachChuSan = collect();
        if ($user->isAdmin()) {
            $danhSachChuSan = NguoiDung::where('trang_thai', 'ACTIVE')
                ->whereHas('vaiTro', fn ($q) => $q->where('ma_code', VaiTro::OWNER))
                ->orderBy('ho_ten')
                ->get();
        }

        return view('quan-tri.co-so.edit', compact('coSo', 'danhSachChuSan'));
    }

    /**
     * Cập nhật thông tin cơ sở sân.
     */
    public function update(UpdateCoSoSanRequest $request, CoSoSan $coSo, KiemTraDonSapToiService $kiemTraDon): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa cơ sở sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        $validated = $request->validated();

        // Với OWNER: luôn bảo toàn ma_chu_san là chính mình
        if ($user->isOwner()) {
            $validated['ma_chu_san'] = $user->ma_nguoi_dung;
        }

        $validated['dang_hoat_dong'] = $request->boolean('dang_hoat_dong');

        // Tắt cơ sở: phải không còn đơn đặt sắp tới ở bất kỳ sân nào.
        if ($coSo->dang_hoat_dong && ! $validated['dang_hoat_dong']) {
            $thongBao = $kiemTraDon->thongBaoChan($kiemTraDon->layTheoCoSo($coSo), 'ngừng hoạt động cơ sở này');
            if ($thongBao) {
                return back()->withInput()->with('loi', $thongBao);
            }
        }

        $coSo->update($validated);

        return redirect()
            ->route('quan-tri.co-so.index')
            ->with('thanh_cong', 'Cập nhật cơ sở sân thành công.');
    }

    /**
     * Chuyển đổi trạng thái hoạt động (Ngừng hoạt động / Kích hoạt lại).
     * Tuyệt đối không xóa cứng bản ghi để bảo toàn dữ liệu.
     */
    public function destroy(CoSoSan $coSo, KiemTraDonSapToiService $kiemTraDon): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thay đổi trạng thái cơ sở sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        if ($coSo->dang_hoat_dong) {
            $thongBao = $kiemTraDon->thongBaoChan($kiemTraDon->layTheoCoSo($coSo), 'ngừng hoạt động cơ sở này');
            if ($thongBao) {
                return back()->with('loi', $thongBao);
            }
        }

        $coSo->dang_hoat_dong = ! $coSo->dang_hoat_dong;
        $coSo->save();

        $thongBao = $coSo->dang_hoat_dong
            ? "Đã kích hoạt lại cơ sở '{$coSo->ten_co_so}'."
            : "Đã ngừng hoạt động cơ sở '{$coSo->ten_co_so}'.";

        return redirect()
            ->route('quan-tri.co-so.index')
            ->with('thanh_cong', $thongBao);
    }
}
