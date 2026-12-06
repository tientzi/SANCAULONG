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
 * Controller quản lý trang tài khoản cá nhân: xem hồ sơ, cập nhật thông tin và đổi mật khẩu.
 */
class TaiKhoanController extends Controller
{
    /**
     * Hiển thị hồ sơ cá nhân, danh sách đơn đặt sân sắp tới và lịch cố định đang hiệu lực.
     */
    public function show(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = $request->user()->load('hoSoKhachHang');

        // Lấy tối đa 5 đơn đặt sân sắp tới còn hiệu lực
        $donSapToi = DonDatSan::query()
            ->where('ma_khach_hang', $user->ma_nguoi_dung)
            ->whereIn('trang_thai', ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'])
            ->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', '>=', now()->toDateString()))
            ->with('chiTietDatSans.san.coSo')
            ->orderBy('ma_don_dat')
            ->limit(5)
            ->get()
            ->reject(fn (DonDatSan $don) => $don->daQuaHanGiuCho());

        // Lấy danh sách lịch cố định đang chờ thanh toán hoặc đang hoạt động
        $lichCoDinh = LichDatCoDinh::with('san.coSo')
            ->where('ma_khach_hang', $user->ma_nguoi_dung)
            ->whereIn('trang_thai', ['CHO_THANH_TOAN', 'HOAT_DONG'])
            ->get();

        return view('tai-khoan.show', compact('user', 'donSapToi', 'lichCoDinh'));
    }

    /**
     * Cập nhật thông tin tài khoản và hồ sơ khách hàng (nếu là khách).
     */
    public function capNhatThongTin(CapNhatThongTinRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $duLieu = $request->validated();

        // Cập nhật họ tên, email và bổ sung số điện thoại nếu tài khoản chưa có
        $capNhat = ['ho_ten' => trim($duLieu['ho_ten']), 'email' => $duLieu['email']];
        if (empty($user->so_dien_thoai) && ! empty($duLieu['so_dien_thoai'])) {
            $capNhat['so_dien_thoai'] = $duLieu['so_dien_thoai'];
        }
        $user->forceFill($capNhat)->save();

        // Cập nhật thông tin bổ sung trong hồ sơ khách hàng
        if ($user->isCustomer()) {
            HoSoKhachHang::updateOrCreate(
                ['ma_nguoi_dung' => $user->ma_nguoi_dung],
                ['ngay_sinh' => $duLieu['ngay_sinh'], 'gioi_tinh' => $duLieu['gioi_tinh']],
            );
        }

        return redirect()->route('tai-khoan.show')->with('thanh_cong', 'Đã cập nhật thông tin.');
    }

    /**
     * Đổi mật khẩu đăng nhập và làm mới phiên làm việc.
     */
    public function doiMatKhau(DoiMatKhauRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();

        // Cập nhật mật khẩu mới (cast 'hashed' của model tự băm) và làm mới session
        $user->forceFill(['mat_khau_hash' => $request->validated('mat_khau')])->save();
        $request->session()->regenerate();

        return redirect()->route('tai-khoan.show')->with('thanh_cong', 'Đã đổi mật khẩu.');
    }
}
