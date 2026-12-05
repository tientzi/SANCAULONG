<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaiKhoan\CapNhatThongTinRequest;
use App\Http\Requests\TaiKhoan\DoiMatKhauRequest;
use App\Models\DonDatSan;
use App\Models\HoSoKhachHang;
use App\Models\LichDatCoDinh;
use App\Models\NguoiDung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang tài khoản cá nhân: thông tin, đổi mật khẩu, đơn sắp tới, gói thành viên.
 */
class TaiKhoanController extends Controller
{
    public function show(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = $request->user()->load('hoSoKhachHang');

        $donSapToi = DonDatSan::query()
            ->where('ma_khach_hang', $user->ma_nguoi_dung)
            ->whereIn('trang_thai', ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'])
            ->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', '>=', now()->toDateString()))
            ->with('chiTietDatSans.san.coSo')
            ->orderBy('ma_don_dat')
            ->limit(5)
            ->get()
            ->reject(fn (DonDatSan $don) => $don->daQuaHanGiuCho());

        $goiThanhVien = $user->dangKyThanhViens()
            ->with('goiThanhVien')
            ->where('trang_thai', 'HOAT_DONG')
            ->whereDate('den_ngay', '>=', now()->toDateString())
            ->orderByDesc('den_ngay')
            ->first();

        $lichCoDinh = LichDatCoDinh::with('san.coSo')
            ->where('ma_khach_hang', $user->ma_nguoi_dung)
            ->whereIn('trang_thai', ['CHO_THANH_TOAN', 'HOAT_DONG'])
            ->get();

        return view('tai-khoan.show', compact('user', 'donSapToi', 'goiThanhVien', 'lichCoDinh'));
    }

    public function capNhatThongTin(CapNhatThongTinRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $duLieu = $request->validated();

        $capNhat = ['ho_ten' => trim($duLieu['ho_ten']), 'email' => $duLieu['email']];
        if (empty($user->so_dien_thoai) && ! empty($duLieu['so_dien_thoai'])) {
            $capNhat['so_dien_thoai'] = $duLieu['so_dien_thoai'];
        }
        $user->forceFill($capNhat)->save();

        if ($user->isCustomer()) {
            HoSoKhachHang::updateOrCreate(
                ['ma_nguoi_dung' => $user->ma_nguoi_dung],
                ['ngay_sinh' => $duLieu['ngay_sinh'], 'gioi_tinh' => $duLieu['gioi_tinh']],
            );
        }

        return redirect()->route('tai-khoan.show')->with('thanh_cong', 'Đã cập nhật thông tin.');
    }

    public function doiMatKhau(DoiMatKhauRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();

        // Cast 'hashed' của model tự băm mật khẩu.
        $user->forceFill(['mat_khau_hash' => $request->validated('mat_khau')])->save();
        $request->session()->regenerate();

        return redirect()->route('tai-khoan.show')->with('thanh_cong', 'Đã đổi mật khẩu.');
    }
}
