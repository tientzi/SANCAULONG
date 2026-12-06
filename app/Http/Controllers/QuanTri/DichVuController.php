<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\DichVuRequest;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\NguoiDung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Danh mục dịch vụ đi kèm sân theo cơ sở (thuê vợt, thuê đèn...).
 * STAFF xem danh sách của cơ sở mình; ADMIN / OWNER tạo, sửa, bật/tắt.
 */
class DichVuController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $maCoSos = $danhSachCoSo->pluck('ma_co_so');

        $maCoSoLoc = (int) $request->input('ma_co_so');
        $query = DichVu::query()
            ->with('coSo')
            ->whereIn('ma_co_so', $maCoSoLoc && $maCoSos->contains($maCoSoLoc) ? [$maCoSoLoc] : $maCoSos);

        if ($request->filled('tu_khoa')) {
            $query->where('ten_dich_vu', 'like', '%'.trim($request->input('tu_khoa')).'%');
        }

        $danhSachDichVu = $query->orderBy('ma_co_so')->orderBy('ten_dich_vu')->paginate(20)->withQueryString();

        return view('quan-tri.dich-vu.index', compact('danhSachDichVu', 'danhSachCoSo'));
    }

    public function store(DichVuRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $duLieu = $request->validated();
        $coSo = CoSoSan::findOrFail($duLieu['ma_co_so']);

        if (! $user->coQuyenTrenCoSo($coSo)) {
            abort(403, 'Bạn không có quyền thêm dịch vụ cho cơ sở này.');
        }

        $dichVu = DichVu::create($duLieu + ['dang_hoat_dong' => true]);

        return redirect()->route('quan-tri.dich-vu.index')->with('thanh_cong', "Đã thêm dịch vụ \"{$dichVu->ten_dich_vu}\".");
    }

    public function edit(DichVu $dichVu): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $this->kiemTraQuyen($user, $dichVu);
        $danhSachCoSo = $user->coSoDuocQuanLy()->get();

        return view('quan-tri.dich-vu.edit', compact('dichVu', 'danhSachCoSo'));
    }

    public function update(DichVuRequest $request, DichVu $dichVu): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $this->kiemTraQuyen($user, $dichVu);

        $duLieu = $request->validated();
        $coSoMoi = CoSoSan::findOrFail($duLieu['ma_co_so']);
        if (! $user->coQuyenTrenCoSo($coSoMoi)) {
            abort(403, 'Bạn không có quyền chuyển dịch vụ sang cơ sở này.');
        }

        $dichVu->update($duLieu);

        return redirect()->route('quan-tri.dich-vu.index')->with('thanh_cong', "Đã cập nhật dịch vụ \"{$dichVu->ten_dich_vu}\".");
    }

    public function doiTrangThai(Request $request, DichVu $dichVu): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $this->kiemTraQuyen($user, $dichVu);

        $moi = ! (bool) $dichVu->dang_hoat_dong;
        $dichVu->update(['dang_hoat_dong' => $moi]);

        return back()->with('thanh_cong', $moi ? 'Đã mở lại dịch vụ.' : 'Đã tạm ngừng dịch vụ.');
    }

    private function kiemTraQuyen(NguoiDung $user, DichVu $dichVu): void
    {
        $dichVu->loadMissing('coSo');
        if (! $dichVu->coSo || ! $user->coQuyenTrenCoSo($dichVu->coSo)) {
            abort(403, 'Bạn không có quyền thao tác dịch vụ của cơ sở này.');
        }
    }
}
