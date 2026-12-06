<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\LichCoDinhRequest;
use App\Models\CoSoSan;
use App\Models\LichDatCoDinh;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSan\KhachTaiQuayService;
use App\Services\DatSan\LichCoDinhService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Quản lý lịch đặt sân cố định hàng tuần và cấu hình mức ưu đãi theo cơ sở.
 */
class LichCoDinhController extends Controller
{
    /** Hiển thị danh sách lịch cố định trong phạm vi cơ sở được quản lý. */
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Lấy danh sách cơ sở và sân hoạt động để phục vụ tạo lịch cố định
        $coSoQuanLy = $user->coSoDuocQuanLy()->orderBy('ma_co_so')->get();
        $maCoSos = $coSoQuanLy->pluck('ma_co_so');
        $sans = San::with('coSo')->whereIn('ma_co_so', $maCoSos)->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->orderBy('ma_co_so')->orderBy('so_san')->get();

        // Truy vấn lịch cố định theo trạng thái đang chạy hoặc toàn bộ
        $danhSachLich = LichDatCoDinh::query()
            ->with(['khachHang', 'san.coSo', 'donThangs' => fn ($q) => $q->orderByDesc('ky_lich_co_dinh')])
            ->whereHas('san', fn ($q) => $q->whereIn('ma_co_so', $maCoSos))
            ->when($request->input('trang_thai', 'DANG_CHAY') === 'DANG_CHAY', fn ($q) => $q->whereIn('trang_thai', ['CHO_THANH_TOAN', 'HOAT_DONG']))
            ->orderByDesc('ma_lich_co_dinh')
            ->paginate(20)
            ->withQueryString();

        return view('quan-tri.lich-co-dinh.index', compact('danhSachLich', 'sans', 'coSoQuanLy'));
    }

    /** Cập nhật tỷ lệ giảm giá lịch cố định cho một hoặc toàn bộ cơ sở. */
    public function capNhatGiamGia(Request $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Kiểm tra mức phần trăm giảm giá hợp lệ
        $duLieu = $request->validate([
            'ma_co_so' => ['nullable', 'integer'],
            'phan_tram_giam_co_dinh' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'phan_tram_giam_co_dinh.required' => 'Vui lòng nhập phần trăm giảm lịch cố định.',
            'phan_tram_giam_co_dinh.min' => 'Phần trăm giảm phải từ 0% đến 100%.',
            'phan_tram_giam_co_dinh.max' => 'Phần trăm giảm phải từ 0% đến 100%.',
        ]);

        $phanTram = round((float) $duLieu['phan_tram_giam_co_dinh'], 2);
        $nhan = rtrim(rtrim(number_format($phanTram, 2, '.', ''), '0'), '.');

        // Áp dụng tỷ lệ giảm giá cho các cơ sở thuộc quyền quản lý
        $dsCoSo = CoSoSan::query()
            ->when($user->isOwner(), fn ($q) => $q->where('ma_chu_san', $user->ma_nguoi_dung))
            ->when(! empty($duLieu['ma_co_so']), fn ($q) => $q->where('ma_co_so', (int) $duLieu['ma_co_so']))
            ->get();

        if ($dsCoSo->isEmpty()) {
            return back()->with('loi', 'Không tìm thấy cơ sở phù hợp để cập nhật.');
        }

        foreach ($dsCoSo as $cs) {
            $cs->update(['phan_tram_giam_co_dinh' => $phanTram]);
        }

        return back()
            ->with('lcd_giam_ma_co_so', (string) ($duLieu['ma_co_so'] ?? ''))
            ->with('thanh_cong', "Đã cập nhật mức giảm lịch cố định thành {$nhan}% cho {$dsCoSo->count()} cơ sở.");
    }

    /** Tạo mới lịch cố định và sinh đơn thanh toán tháng đầu tiên tại quầy. */
    public function store(LichCoDinhRequest $request, KhachTaiQuayService $khachTaiQuay, LichCoDinhService $service): RedirectResponse
    {
        $duLieu = $request->validated();

        // Tìm hoặc tạo tài khoản khách và khởi tạo lịch cố định kèm đơn kỳ đầu
        try {
            $khach = $khachTaiQuay->timHoacTao($duLieu['so_dien_thoai'], $duLieu['ho_ten'] ?? '', $request->user());
            $ketQua = $service->tao(
                $khach,
                San::with('coSo')->findOrFail($duLieu['ma_san']),
                $duLieu['cac_thu'],
                $duLieu['gio_bat_dau'],
                $duLieu['gio_ket_thuc'],
                $duLieu['tu_ngay'],
                $request->user(),
                $duLieu['kieu_giu_cho'],
                null,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        // Tổng hợp thông báo kết quả và các buổi bỏ qua do trùng lịch (nếu có)
        $thongBao = 'Đã tạo lịch cố định và đơn tháng '.$ketQua['don']->ky_lich_co_dinh->format('m/Y').' ('.$ketQua['don']->chiTietDatSans->count().' buổi). Thu tiền (cọc tối thiểu 50%) để chốt.';
        if ($ketQua['boQua'] !== []) {
            $thongBao .= ' Bỏ qua: '.implode(', ', $ketQua['boQua']).'.';
        }

        return redirect()->route('quan-tri.don-dat-san.show', $ketQua['don'])->with('thanh_cong', $thongBao);
    }

    /** Dừng gia hạn lịch cố định từ kỳ tiếp theo kèm lý do dừng. */
    public function dung(Request $request, LichDatCoDinh $lichCoDinh, LichCoDinhService $service): RedirectResponse
    {
        $request->validate(['ly_do' => ['required', 'string', 'max:500']], ['ly_do.required' => 'Vui lòng nhập lý do dừng lịch.']);

        try {
            $service->dung($lichCoDinh, $request->user(), $request->input('ly_do'));
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã dừng lịch cố định. Các tháng đã đóng tiền vẫn giữ nguyên.');
    }
}
