<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Concerns\KiemTraQuyenCoSo;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\StoreBangGiaRequest;
use App\Http\Requests\QuanTri\UpdateBangGiaRequest;
use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\San;
use App\Services\DongGiaCoSoService;
use App\Services\KiemTraDoPhuGia;
use App\Services\NhatKyService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BangGiaController extends Controller
{
    use KiemTraQuyenCoSo;

    /**
     * Hiển thị bảng giá của một sân thuộc cơ sở.
     * Sắp xếp theo gio_bat_dau, sau đó gio_ket_thuc.
     * Nhóm qua Collection: loai_ngay -> loai_khach.
     */
    public function index(Request $request, CoSoSan $coSo, San $san, KiemTraDoPhuGia $kiemTraDoPhuGia, DongGiaCoSoService $dongGiaService): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraLienKetVaQuyen($user, $coSo, $san);

        // Kiểm tra độ phủ giờ của bảng giá
        $canhBaoDoPhu = $kiemTraDoPhuGia->kiemTra($san);

        // Truy vấn danh sách bảng giá của sân (1 query duy nhất)
        $danhSachBangGia = $san->bangGiaSans()
            ->orderBy('gio_bat_dau')
            ->orderBy('gio_ket_thuc')
            ->get();

        // Nhóm theo loai_ngay rồi nhóm tiếp theo loai_khach
        $bangGiaNhom = $danhSachBangGia
            ->groupBy('loai_ngay')
            ->map(function ($itemsTheoNgay) {
                return $itemsTheoNgay->groupBy('loai_khach');
            });

        $danhSachLoaiNgay = BangGiaSan::DANH_SACH_LOAI_NGAY;
        $danhSachLoaiKhach = BangGiaSan::DANH_SACH_LOAI_KHACH;
        $dongGiaHienTai = $dongGiaService->layDongGiaHienTai($coSo);
        $danhSachMocCaoDiem = $dongGiaService->danhSachMocCaoDiem($coSo);

        return view('quan-tri.bang-gia.index', compact(
            'coSo',
            'san',
            'danhSachBangGia',
            'bangGiaNhom',
            'danhSachLoaiNgay',
            'danhSachLoaiKhach',
            'canhBaoDoPhu',
            'dongGiaHienTai',
            'danhSachMocCaoDiem'
        ));
    }

    /**
     * Hiển thị form thêm mới khung giá cho sân.
     */
    public function create(CoSoSan $coSo, San $san): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraLienKetVaQuyen($user, $coSo, $san);

        $danhSachLoaiNgay = BangGiaSan::DANH_SACH_LOAI_NGAY;
        $danhSachLoaiKhach = BangGiaSan::DANH_SACH_LOAI_KHACH;

        return view('quan-tri.bang-gia.create', compact('coSo', 'san', 'danhSachLoaiNgay', 'danhSachLoaiKhach'));
    }

    /**
     * Lưu khung giá mới vào cơ sở dữ liệu.
     */
    public function store(StoreBangGiaRequest $request, CoSoSan $coSo, San $san): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraLienKetVaQuyen($user, $coSo, $san);

        $duLieu = $request->validated();
        $duLieu['dang_hoat_dong'] = $request->boolean('dang_hoat_dong');

        try {
            $bangGia = $san->bangGiaSans()->create($duLieu);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::BANG_GIA_THEM,
                doiTuongLoai: 'bang_gia_san',
                doiTuongId: (int) $bangGia->ma_gia,
                moTa: sprintf('Thêm khung giá %s–%s (%s / %s) = %s đ/giờ cho %s.', substr($bangGia->gio_bat_dau, 0, 5), substr($bangGia->gio_ket_thuc, 0, 5), $bangGia->loai_ngay, $bangGia->loai_khach, number_format((float) $bangGia->gia_moi_gio, 0, ',', '.'), $san->ten_san),
                nguoiThucHien: $user,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuMoi: $duLieu,
            );

            return redirect()
                ->route('quan-tri.bang-gia.index', [$coSo, $san])
                ->with('thanh_cong', 'Thêm mới khung giá thành công.');
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $errorCode = (int) ($e->errorInfo[1] ?? 0);

            if ($sqlState === '45000' || $errorCode === 1644) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'gio_bat_dau' => 'Khung giờ này bị chồng với một khung giá đang hoạt động khác (cùng loại ngày, cùng loại khách, cùng thời gian hiệu lực).'
                    ]);
            }

            if ($errorCode === 3819) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'gio_ket_thuc' => 'Dữ liệu không thỏa mãn ràng buộc hệ thống (phút phải tròn 00 hoặc 30 và giờ kết thúc phải sau giờ bắt đầu).'
                    ]);
            }

            return back()
                ->withInput()
                ->with('loi', 'Có lỗi xảy ra khi lưu khung giá vào hệ thống: ' . $e->getMessage());
        }
    }

    /**
     * Hiển thị form chỉnh sửa khung giá.
     */
    public function edit(CoSoSan $coSo, San $san, BangGiaSan $bangGia): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraLienKetVaQuyen($user, $coSo, $san, $bangGia);

        $danhSachLoaiNgay = BangGiaSan::DANH_SACH_LOAI_NGAY;
        $danhSachLoaiKhach = BangGiaSan::DANH_SACH_LOAI_KHACH;

        return view('quan-tri.bang-gia.edit', compact('coSo', 'san', 'bangGia', 'danhSachLoaiNgay', 'danhSachLoaiKhach'));
    }

    /**
     * Cập nhật thông tin khung giá.
     */
    public function update(UpdateBangGiaRequest $request, CoSoSan $coSo, San $san, BangGiaSan $bangGia): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraLienKetVaQuyen($user, $coSo, $san, $bangGia);

        $duLieu = $request->validated();
        $duLieu['dang_hoat_dong'] = $request->boolean('dang_hoat_dong');

        try {
            $duLieuCu = $bangGia->only(['loai_ngay', 'loai_khach', 'gio_bat_dau', 'gio_ket_thuc', 'gia_moi_gio', 'tu_ngay', 'den_ngay', 'dang_hoat_dong']);
            $bangGia->update($duLieu);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::BANG_GIA_SUA,
                doiTuongLoai: 'bang_gia_san',
                doiTuongId: (int) $bangGia->ma_gia,
                moTa: sprintf('Cập nhật khung giá #%d (%s–%s) = %s đ/giờ cho %s.', $bangGia->ma_gia, substr($bangGia->gio_bat_dau, 0, 5), substr($bangGia->gio_ket_thuc, 0, 5), number_format((float) $bangGia->gia_moi_gio, 0, ',', '.'), $san->ten_san),
                nguoiThucHien: $user,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuCu: $duLieuCu,
                duLieuMoi: $duLieu,
            );

            return redirect()
                ->route('quan-tri.bang-gia.index', [$coSo, $san])
                ->with('thanh_cong', 'Cập nhật khung giá thành công.');
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $errorCode = (int) ($e->errorInfo[1] ?? 0);

            if ($sqlState === '45000' || $errorCode === 1644) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'gio_bat_dau' => 'Khung giờ này bị chồng với một khung giá đang hoạt động khác (cùng loại ngày, cùng loại khách, cùng thời gian hiệu lực).'
                    ]);
            }

            if ($errorCode === 3819) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'gio_ket_thuc' => 'Dữ liệu không thỏa mãn ràng buộc hệ thống (phút phải tròn 00 hoặc 30 và giờ kết thúc phải sau giờ bắt đầu).'
                    ]);
            }

            return back()
                ->withInput()
                ->with('loi', 'Có lỗi xảy ra khi cập nhật khung giá: ' . $e->getMessage());
        }
    }

    /**
     * Bật / Tắt trạng thái hoạt động của khung giá (không xóa cứng).
     */
    public function destroy(CoSoSan $coSo, San $san, BangGiaSan $bangGia): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraLienKetVaQuyen($user, $coSo, $san, $bangGia);

        $trangThaiCu = (bool) $bangGia->dang_hoat_dong;
        $trangThaiMoi = !$trangThaiCu;
        $bangGia->dang_hoat_dong = $trangThaiMoi;

        try {
            $bangGia->save();

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::BANG_GIA_DOI_TRANG_THAI,
                doiTuongLoai: 'bang_gia_san',
                doiTuongId: (int) $bangGia->ma_gia,
                moTa: sprintf('%s khung giá #%d của %s.', $trangThaiMoi ? 'Kích hoạt lại' : 'Tạm ngừng', $bangGia->ma_gia, $san->ten_san),
                nguoiThucHien: $user,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuCu: ['dang_hoat_dong' => $trangThaiCu],
                duLieuMoi: ['dang_hoat_dong' => $trangThaiMoi],
            );

            $thongBao = $trangThaiMoi
                ? 'Đã kích hoạt lại khung giá thành công.'
                : 'Đã tạm ngừng khung giá thành công.';

            return redirect()
                ->route('quan-tri.bang-gia.index', [$coSo, $san])
                ->with('thanh_cong', $thongBao);
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $errorCode = (int) ($e->errorInfo[1] ?? 0);

            if ($sqlState === '45000' || $errorCode === 1644) {
                return back()->with('loi', 'Không thể kích hoạt lại vì khung giờ này bị chồng với một khung giá đang hoạt động khác (cùng loại ngày, cùng loại khách, cùng thời gian hiệu lực).');
            }

            return back()->with('loi', 'Có lỗi xảy ra khi thay đổi trạng thái khung giá: ' . $e->getMessage());
        }
    }

    /**
     * Kiểm tra tính toàn vẹn liên kết và quyền hạn của người dùng.
     */
    private function kiemTraLienKetVaQuyen(NguoiDung $user, CoSoSan $coSo, San $san, ?BangGiaSan $bangGia = null): void
    {
        // Kiểm tra quyền của OWNER trên cơ sở
        $this->kiemTraQuyenCoSo($user, $coSo);

        // Kiểm tra sân phải thuộc đúng cơ sở
        if ((int) $san->ma_co_so !== (int) $coSo->ma_co_so) {
            abort(404, 'Sân không thuộc cơ sở này.');
        }

        // Kiểm tra bảng giá phải thuộc đúng sân
        if ($bangGia && (int) $bangGia->ma_san !== (int) $san->ma_san) {
            abort(404, 'Khung giá không thuộc sân này.');
        }
    }
}
