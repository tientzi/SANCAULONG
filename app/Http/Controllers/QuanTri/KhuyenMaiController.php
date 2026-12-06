<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\StoreKhuyenMaiRequest;
use App\Http\Requests\QuanTri\UpdateKhuyenMaiRequest;
use App\Models\KhuyenMai;
use App\Models\NguoiDung;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Quản lý mã khuyến mãi theo phạm vi toàn hệ thống hoặc từng cơ sở sân.
 */
class KhuyenMaiController extends Controller
{
    /** Hiển thị danh sách khuyến mãi theo quyền xem và bộ lọc tìm kiếm. */
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Lọc khuyến mãi theo phạm vi người dùng được phép xem
        $query = KhuyenMai::query()->hienThiCho($user)->with('coSo:ma_co_so,ten_co_so');

        // Áp dụng các điều kiện tìm kiếm từ khóa, loại giảm, đối tượng và trạng thái
        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ma_code', 'like', "%{$tuKhoa}%")
                    ->orWhere('ten_khuyen_mai', 'like', "%{$tuKhoa}%");
            });
        }

        if ($request->filled('loai_giam')) {
            $query->where('loai_giam', $request->input('loai_giam'));
        }

        if ($request->filled('ap_dung_cho')) {
            $query->where('ap_dung_cho', $request->input('ap_dung_cho'));
        }

        if ($request->filled('dang_hoat_dong')) {
            $query->where('dang_hoat_dong', (bool) $request->input('dang_hoat_dong'));
        }

        // Ưu tiên hiển thị mã đang hoạt động và thời gian bắt đầu mới nhất
        $danhSachKhuyenMai = $query->orderByDesc('dang_hoat_dong')
            ->orderByDesc('tu_luc')
            ->paginate(15)
            ->withQueryString();

        return view('quan-tri.khuyen-mai.index', compact('danhSachKhuyenMai'));
    }

    /** Hiển thị form tạo mới mã khuyến mãi. */
    public function create(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền tạo khuyến mãi mới.');
        }

        $danhSachCoSo = $user->coSoDuocTaoKhuyenMai()->get();

        // Chủ sân phải có ít nhất một cơ sở mới được tạo khuyến mãi
        if ($user->isOwner() && $danhSachCoSo->isEmpty()) {
            return redirect()
                ->route('quan-tri.khuyen-mai.index')
                ->with('loi', 'Bạn chưa sở hữu cơ sở nào nên chưa thể tạo khuyến mãi.');
        }

        return view('quan-tri.khuyen-mai.create', compact('danhSachCoSo'));
    }

    /** Lưu mã khuyến mãi mới vào cơ sở dữ liệu. */
    public function store(StoreKhuyenMaiRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền tạo khuyến mãi mới.');
        }

        // Chuẩn hóa dữ liệu mặc định trước khi lưu
        $validated = $request->validated();

        $validated['so_luong_da_dung'] = 0;
        $validated['dang_hoat_dong'] = $request->has('dang_hoat_dong')
            ? $request->boolean('dang_hoat_dong')
            : true;

        if ($validated['loai_giam'] === KhuyenMai::LOAI_SO_TIEN) {
            $validated['giam_toi_da'] = null;
        }

        // Khóa kiểm tra trùng mã trong transaction để tránh tạo trùng đồng thời
        try {
            DB::transaction(function () use ($validated) {
                if (KhuyenMai::maBiTrung($validated['ma_code'], isset($validated['ma_co_so']) ? (int) $validated['ma_co_so'] : null, null, true)) {
                    throw ValidationException::withMessages([
                        'ma_code' => 'Mã khuyến mãi này đã được dùng. Hãy chọn mã khác.',
                    ]);
                }

                KhuyenMai::create($validated);
            });
        } catch (QueryException $e) {
            return back()
                ->withInput()
                ->with('loi', 'Không thể tạo khuyến mãi: Dữ liệu vi phạm quy định hợp lệ hoặc mã khuyến mãi đã bị trùng lặp.');
        }

        return redirect()
            ->route('quan-tri.khuyen-mai.index')
            ->with('thanh_cong', "Tạo mã khuyến mãi '{$validated['ma_code']}' thành công.");
    }

    /** Xem thông tin chi tiết và điều kiện áp dụng của khuyến mãi. */
    public function show(KhuyenMai $khuyenMai): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if (! $user->coQuyenXemKhuyenMai($khuyenMai)) {
            abort(403, 'Bạn không có quyền xem khuyến mãi này.');
        }

        $khuyenMai->load('coSo:ma_co_so,ten_co_so');

        return view('quan-tri.khuyen-mai.show', compact('khuyenMai'));
    }

    /** Hiển thị form chỉnh sửa khuyến mãi. */
    public function edit(KhuyenMai $khuyenMai): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa khuyến mãi.');
        }

        $this->kiemTraQuyenSua($user, $khuyenMai);
        $khuyenMai->load('coSo:ma_co_so,ten_co_so');

        return view('quan-tri.khuyen-mai.edit', compact('khuyenMai'));
    }

    /** Cập nhật thông tin mã khuyến mãi. */
    public function update(UpdateKhuyenMaiRequest $request, KhuyenMai $khuyenMai): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa khuyến mãi.');
        }

        // Chuẩn hóa dữ liệu cập nhật và bảo toàn lượt đã sử dụng
        $validated = $request->validated();

        unset($validated['so_luong_da_dung']);

        $validated['dang_hoat_dong'] = $request->boolean('dang_hoat_dong');

        if ($validated['loai_giam'] === KhuyenMai::LOAI_SO_TIEN) {
            $validated['giam_toi_da'] = null;
        }

        // Lưu thay đổi vào cơ sở dữ liệu
        try {
            $khuyenMai->update($validated);
        } catch (QueryException $e) {
            return back()
                ->withInput()
                ->with('loi', 'Không thể cập nhật khuyến mãi: Dữ liệu vi phạm ràng buộc kiểm tra của hệ thống.');
        }

        return redirect()
            ->route('quan-tri.khuyen-mai.index')
            ->with('thanh_cong', "Cập nhật mã khuyến mãi '{$khuyenMai->ma_code}' thành công.");
    }

    /** Bật hoặc tạm ngừng trạng thái hoạt động của khuyến mãi (không xóa cứng). */
    public function destroy(KhuyenMai $khuyenMai): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thay đổi trạng thái khuyến mãi.');
        }

        $this->kiemTraQuyenSua($user, $khuyenMai);

        $khuyenMai->dang_hoat_dong = ! $khuyenMai->dang_hoat_dong;
        $khuyenMai->save();

        $thongBao = $khuyenMai->dang_hoat_dong
            ? "Đã kích hoạt lại mã khuyến mãi '{$khuyenMai->ma_code}'."
            : "Đã ngừng hoạt động mã khuyến mãi '{$khuyenMai->ma_code}'.";

        return redirect()
            ->route('quan-tri.khuyen-mai.index')
            ->with('thanh_cong', $thongBao);
    }

    /** Kiểm tra quyền chỉnh sửa khuyến mãi theo vai trò và phạm vi áp dụng. */
    private function kiemTraQuyenSua(NguoiDung $user, KhuyenMai $khuyenMai): void
    {
        if ($user->coQuyenSuaKhuyenMai($khuyenMai)) {
            return;
        }

        abort(403, $khuyenMai->laToanHeThong()
            ? 'Khuyến mãi toàn hệ thống chỉ quản trị viên được chỉnh sửa.'
            : 'Bạn không có quyền chỉnh sửa khuyến mãi của cơ sở này.');
    }
}
