<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\HuyDonKhongHopLeException;
use App\Models\ChiTietDatSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Services\ChamSoc\TichDiemService;
use App\Services\ThongBaoService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Xử lý hủy đơn đặt sân qua stored procedure và xử lý trường hợp khách không đến.
 * Tự động ghi nhận tiền cọc giữ lại theo chính sách, trả lượt khuyến mãi và đồng bộ lịch cố định.
 */
class HuyDonService
{
    /** Số phút tối thiểu trước giờ chơi mà khách hàng được phép tự hủy đơn. */
    public const SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI = 15;

    public function __construct(private KhuyenMaiService $khuyenMaiService) {}

    /** Tính phần tiền cọc tối đa sân giữ lại khi hủy theo chính sách giữ cọc. */
    public static function tienCocSeMat(DonDatSan $don): float
    {
        return round(min(max($don->soTienDaTra(), 0), XacNhanThanhToanService::tienCocToiThieu($don)), 2);
    }

    /**
     * Hủy đơn đặt sân, ghi nhận tiền giữ cọc (nếu áp dụng) và đồng bộ khuyến mãi, lịch cố định.
     *
     * @param  bool  $giuCoc  true khi áp chính sách giữ tiền cọc (khách tự hủy luôn giữ cọc)
     *
     * @throws HuyDonKhongHopLeException
     */
    public function huy(DonDatSan $don, NguoiDung $nguoiHuy, string $lyDo, bool $giuCoc = false): DonDatSan
    {
        // Kiểm tra lý do hủy, quyền thao tác và tính số tiền giữ cọc
        $lyDo = trim($lyDo);
        if ($lyDo === '') {
            throw new HuyDonKhongHopLeException('Vui lòng nhập lý do hủy.');
        }

        $this->kiemTraQuyenHuy($don, $nguoiHuy);
        $giuCoc = $giuCoc || ! $nguoiHuy->isQuanTri();
        $tienGiuLai = $giuCoc ? self::tienCocSeMat($don) : 0.0;

        // Gọi stored procedure hủy đơn độc lập (procedure tự quản lý transaction riêng)
        try {
            DB::statement('CALL sp_huy_don_dat_san(?, ?)', [$don->ma_don_dat, mb_substr($lyDo, 0, 1000)]);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1644) {
                throw new HuyDonKhongHopLeException("Đơn {$don->ma_don_code} không thể hủy ở trạng thái hiện tại.", 0, $e);
            }

            throw $e;
        }

        // Lưu tiền cọc giữ lại, trả lượt khuyến mãi và đồng bộ trạng thái lịch cố định
        if ($tienGiuLai > 0) {
            DonDatSan::whereKey($don->ma_don_dat)->update([
                'tien_giu_lai' => $tienGiuLai,
                'thoi_gian_giu_lai' => now(),
            ]);
        }

        if ($don->ma_khuyen_mai !== null) {
            $this->khuyenMaiService->dongBoLuotDung((int) $don->ma_khuyen_mai);
        }

        if ($don->ma_lich_co_dinh && $don->lichCoDinh) {
            app(LichCoDinhService::class)->dongBoTrangThai($don->lichCoDinh);
        }

        // Gửi thông báo cho khách hàng nếu đơn do nhân viên / quản trị hủy
        $ghiChuCoc = $tienGiuLai > 0 ? sprintf(' Sân giữ lại tiền cọc %s đ.', number_format($tienGiuLai, 0, ',', '.')) : '';
        $donMoi = $don->fresh('khachHang');
        if ($nguoiHuy->isQuanTri()) {
            app(ThongBaoService::class)->gui(
                nguoiNhan: $donMoi?->khachHang,
                tieuDe: 'Đơn '.$don->ma_don_code.' đã bị hủy',
                noiDung: 'Đơn đặt sân của bạn đã được hủy bởi nhân viên sân. Lý do: '.$lyDo.'.'.$ghiChuCoc,
                loai: 'DON_HUY',
                lienKet: route('don-cua-toi.show', $don, false),
            );
        }

        return $donMoi;
    }

    /**
     * Đánh dấu khách không đến sau giờ bắt đầu: hủy giữ cọc nếu chưa chơi buổi nào, hoặc chốt đơn nếu đã chơi buổi trước.
     *
     * @throws HuyDonKhongHopLeException
     */
    public function khachKhongDen(DonDatSan $don, NguoiDung $nhanVien): DonDatSan
    {
        // Kiểm tra quyền nhân viên và trạng thái đơn hợp lệ
        if (! $nhanVien->isQuanTri()) {
            throw new HuyDonKhongHopLeException('Chỉ nhân viên sân mới được đánh dấu khách không đến.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new HuyDonKhongHopLeException('Bạn không có quyền thao tác đơn của cơ sở này.');
        }

        $don->refresh();
        if ($don->trang_thai !== 'DA_XAC_NHAN') {
            throw new HuyDonKhongHopLeException('Chỉ đánh dấu khách không đến cho đơn đã xác nhận (đã cọc) và chưa nhận sân.');
        }

        // Kiểm tra toàn bộ buổi chờ nhận sân đã tới giờ bắt đầu
        $chiTiets = ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->get();
        $buoiChuaChoi = $chiTiets->where('trang_thai', 'DA_DAT');
        if ($buoiChuaChoi->isEmpty()) {
            throw new HuyDonKhongHopLeException('Đơn không còn buổi chơi nào chờ nhận sân.');
        }

        $conBuoiChuaToiGio = $buoiChuaChoi->contains(
            fn (ChiTietDatSan $ct) => Carbon::parse($ct->ngay_choi->toDateString().' '.$ct->gio_bat_dau)->gt(now())
        );
        if ($conBuoiChuaToiGio) {
            throw new HuyDonKhongHopLeException('Chỉ đánh dấu khách không đến sau khi đã tới giờ bắt đầu của buổi chơi cuối cùng còn lại.');
        }

        // Chưa chơi buổi nào thì hủy đơn và áp chính sách giữ cọc
        if ($chiTiets->where('trang_thai', 'HOAN_THANH')->isEmpty()) {
            return $this->huy($don, $nhanVien, 'Khách không đến', giuCoc: true);
        }

        // Đã chơi các buổi trước thì yêu cầu thu đủ tiền rồi chốt hoàn thành đơn
        $conLai = $don->soTienConLai();
        if ($conLai > 0) {
            throw new HuyDonKhongHopLeException('Khách còn nợ '.number_format($conLai, 0, ',', '.').' đ cho các buổi đã đặt, hãy thu đủ trước khi chốt đơn.');
        }

        DB::transaction(function () use ($don) {
            ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->where('trang_thai', 'DA_DAT')->update(['trang_thai' => 'HOAN_THANH']);
            $don->update(['trang_thai' => 'HOAN_THANH']);
        });

        $donMoi = $don->fresh();
        app(TichDiemService::class)->tichDiemTuDonSan($donMoi);

        return $donMoi;
    }

    /** Kiểm tra quyền hủy đơn và điều kiện thời gian đối với quản trị viên hoặc khách hàng. */
    private function kiemTraQuyenHuy(DonDatSan $don, NguoiDung $nguoiHuy): void
    {
        if ($don->trang_thai === 'DA_NHAN_SAN') {
            throw new HuyDonKhongHopLeException('Khách đang chơi (đã nhận sân), không thể hủy đơn. Hãy kết thúc buổi chơi và thu tiền.');
        }

        if ($nguoiHuy->isQuanTri()) {
            $coSo = $don->coSo();
            if (! $coSo || ! $nguoiHuy->coQuyenTrenCoSo($coSo)) {
                throw new HuyDonKhongHopLeException('Bạn không có quyền hủy đơn của cơ sở này.');
            }

            return;
        }

        // Khách hàng tự hủy
        if ((int) $don->ma_khach_hang !== (int) $nguoiHuy->ma_nguoi_dung) {
            throw new HuyDonKhongHopLeException('Bạn chỉ được hủy đơn của chính mình.');
        }

        if (! in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true)) {
            throw new HuyDonKhongHopLeException('Đơn này không còn hủy được. Vui lòng liên hệ sân.');
        }

        $batDau = $don->gioBatDauSomNhat();
        if ($batDau && now()->gt($batDau->copy()->subMinutes(self::SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI))) {
            throw new HuyDonKhongHopLeException('Chỉ được tự hủy trước giờ chơi ít nhất '.self::SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI.' phút. Vui lòng liên hệ sân.');
        }
    }
}
