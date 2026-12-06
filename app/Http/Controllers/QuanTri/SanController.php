<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Concerns\KiemTraQuyenCoSo;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\StoreSanRequest;
use App\Http\Requests\QuanTri\UpdateSanRequest;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DongGiaCoSoService;
use App\Services\KiemTraDonSapToiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Quản lý danh sách sân trực thuộc từng cơ sở sân cầu lông.
 */
class SanController extends Controller
{
    use KiemTraQuyenCoSo;

    /** Hiển thị danh sách sân thuộc cơ sở theo bộ lọc và sắp xếp theo số sân. */
    public function index(Request $request, CoSoSan $coSo): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Kiểm tra quyền quản lý cơ sở và áp dụng bộ lọc danh sách sân
        $this->kiemTraQuyenCoSo($user, $coSo);

        $query = $coSo->sans();

        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ten_san', 'like', "%{$tuKhoa}%")
                    ->orWhere('ma_san_code', 'like', "%{$tuKhoa}%");
            });
        }

        if ($request->filled('trang_thai')) {
            $query->where('trang_thai', $request->input('trang_thai'));
        }

        if ($request->filled('loai_san')) {
            $query->where('loai_san', $request->input('loai_san'));
        }

        $danhSachSan = $query->orderBy('so_san')->paginate(15)->withQueryString();

        return view('quan-tri.san.index', compact('coSo', 'danhSachSan'));
    }

    /** Hiển thị form thêm mới sân vào cơ sở. */
    public function create(CoSoSan $coSo): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Kiểm tra quyền thêm sân trên cơ sở
        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        // Gợi ý số thứ tự sân tiếp theo trong cơ sở
        $soSanGoiY = ($coSo->sans()->max('so_san') ?? 0) + 1;

        return view('quan-tri.san.create', compact('coSo', 'soSanGoiY'));
    }

    /** Lưu sân mới và tự động áp dụng bảng giá đồng bộ hiện hành của cơ sở. */
    public function store(StoreSanRequest $request, CoSoSan $coSo, DongGiaCoSoService $dongGiaService): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        // Tạo sân mới và áp dụng ngay khung giá chung của cơ sở
        $validated = $request->validated();

        $san = $coSo->sans()->create($validated);
        $dongGiaService->apDungChoMotSan($coSo, (int) $san->ma_san);

        return redirect()
            ->route('quan-tri.san.index', $coSo)
            ->with('thanh_cong', "Thêm sân mới vào cơ sở '{$coSo->ten_co_so}' thành công.");
    }

    /** Xem thông tin chi tiết một sân. */
    public function show(CoSoSan $coSo, San $san): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraSohuuSanVaCoSo($user, $coSo, $san);

        return view('quan-tri.san.show', compact('coSo', 'san'));
    }

    /** Hiển thị form chỉnh sửa thông tin sân. */
    public function edit(CoSoSan $coSo, San $san): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa sân.');
        }

        $this->kiemTraSohuuSanVaCoSo($user, $coSo, $san);

        return view('quan-tri.san.edit', compact('coSo', 'san'));
    }

    /** Cập nhật thông tin sân và kiểm tra đơn sắp tới nếu tạm khóa hoặc ngừng hoạt động. */
    public function update(UpdateSanRequest $request, CoSoSan $coSo, San $san, KiemTraDonSapToiService $kiemTraDon): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Kiểm tra quyền chỉnh sửa sân thuộc cơ sở
        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa sân.');
        }

        $this->kiemTraSohuuSanVaCoSo($user, $coSo, $san);

        $validated = $request->validated();

        // Chặn chuyển sang tạm khóa hoặc ngừng hoạt động nếu sân còn đơn sắp tới
        if ($validated['trang_thai'] !== San::TRANG_THAI_HOAT_DONG
            && $validated['trang_thai'] !== $san->trang_thai) {
            $thongBao = $kiemTraDon->thongBaoChan($kiemTraDon->layTheoSan($san), 'ngừng hoặc khóa sân này');
            if ($thongBao) {
                return back()->withInput()->with('loi', $thongBao);
            }
        }

        $san->update($validated);

        return redirect()
            ->route('quan-tri.san.index', $coSo)
            ->with('thanh_cong', "Cập nhật thông tin sân '{$san->ten_san}' thành công.");
    }

    /** Chuyển đổi trạng thái hoạt động của sân (không xóa cứng bản ghi). */
    public function destroy(CoSoSan $coSo, San $san, KiemTraDonSapToiService $kiemTraDon): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Kiểm tra quyền thao tác trên sân và cơ sở
        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thay đổi trạng thái sân.');
        }

        $this->kiemTraSohuuSanVaCoSo($user, $coSo, $san);

        // Chặn ngừng hoạt động nếu còn đơn sắp tới, ngược lại kích hoạt lại sân
        if ($san->trang_thai === San::TRANG_THAI_HOAT_DONG) {
            $thongBao = $kiemTraDon->thongBaoChan($kiemTraDon->layTheoSan($san), 'ngừng hoạt động sân này');
            if ($thongBao) {
                return back()->with('loi', $thongBao);
            }

            $san->trang_thai = San::TRANG_THAI_NGUNG_HOAT_DONG;
            $thongBao = "Đã chuyển sân '{$san->ten_san}' sang trạng thái Ngừng hoạt động.";
        } else {
            $san->trang_thai = San::TRANG_THAI_HOAT_DONG;
            $thongBao = "Đã kích hoạt lại trạng thái Hoạt động cho sân '{$san->ten_san}'.";
        }

        $san->save();

        return redirect()
            ->route('quan-tri.san.index', $coSo)
            ->with('thanh_cong', $thongBao);
    }

    /** Kiểm tra sân thuộc đúng cơ sở và người dùng có quyền quản lý cơ sở đó. */
    private function kiemTraSohuuSanVaCoSo(NguoiDung $user, CoSoSan $coSo, San $san): void
    {
        $this->kiemTraQuyenCoSo($user, $coSo);

        if ((int) $san->ma_co_so !== (int) $coSo->ma_co_so) {
            abort(404, 'Sân không thuộc cơ sở này.');
        }
    }
}
