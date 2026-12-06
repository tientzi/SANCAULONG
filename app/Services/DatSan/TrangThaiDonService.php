<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\TrangThaiDonKhongHopLeException;
use App\Models\ChiTietDatSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Services\ChamSoc\TichDiemService;
use App\Services\ThongBaoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Xử lý chuyển trạng thái vận hành tại sân theo từng buổi chơi: nhận sân và hoàn thành buổi chơi.
 * Đảm bảo điều kiện giờ nhận sân, kiểm tra thu đủ tiền ở buổi cuối và tích điểm khi hoàn tất đơn.
 */
class TrangThaiDonService
{
    /** Số phút tối đa cho phép nhận sân sớm trước giờ bắt đầu buổi chơi. */
    public const SO_PHUT_NHAN_SAN_SOM = 60;

    /** Xác nhận khách đến nhận sân cho các buổi chơi hợp lệ trong ngày hôm nay. */
    public function nhanSan(DonDatSan $don, NguoiDung $nguoi): DonDatSan
    {
        $this->kiemTraQuyen($don, $nguoi);

        $donSauNhan = DB::transaction(function () use ($don) {
            // Khóa đơn và kiểm tra đơn đang ở trạng thái đã xác nhận
            $don = $this->khoaDon($don);

            if ($don->trang_thai !== 'DA_XAC_NHAN') {
                throw new TrangThaiDonKhongHopLeException(
                    $don->trang_thai === 'GIU_CHO'
                        ? 'Đơn chưa đặt cọc (tối thiểu 50%), hãy thu tiền trước khi cho nhận sân.'
                        : 'Đơn đã được nhận sân hoặc không ở trạng thái chờ nhận sân.'
                );
            }

            // Kiểm tra có buổi chơi hôm nay chưa kết thúc và đã tới khung giờ cho phép nhận sân
            $homNay = now()->toDateString();
            $buoiHomNay = ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->whereDate('ngay_choi', $homNay)->get();
            if ($buoiHomNay->isEmpty()) {
                throw new TrangThaiDonKhongHopLeException('Hôm nay không phải ngày chơi của đơn này.');
            }

            $buoiChoNhan = $buoiHomNay
                ->where('trang_thai', 'DA_DAT')
                ->filter(fn (ChiTietDatSan $ct) => $this->thoiDiem($ct, 'gio_ket_thuc')->gt(now()))
                ->values();
            if ($buoiChoNhan->isEmpty()) {
                throw new TrangThaiDonKhongHopLeException('Buổi chơi hôm nay của đơn đã kết thúc.');
            }

            $batDauSomNhat = $buoiChoNhan->map(fn (ChiTietDatSan $ct) => $this->thoiDiem($ct, 'gio_bat_dau'))->min();
            $moNhanSan = $batDauSomNhat->copy()->subMinutes(self::SO_PHUT_NHAN_SAN_SOM);
            if (now()->lt($moNhanSan)) {
                throw new TrangThaiDonKhongHopLeException(sprintf(
                    'Chỉ nhận sân sớm tối đa %d phút trước giờ chơi (từ %s hôm nay).',
                    self::SO_PHUT_NHAN_SAN_SOM,
                    $moNhanSan->format('H:i'),
                ));
            }

            // Chuyển trạng thái đơn và các buổi chơi hôm nay sang DA_NHAN_SAN
            $don->update(['trang_thai' => 'DA_NHAN_SAN']);
            ChiTietDatSan::whereIn('ma_chi_tiet', $buoiChoNhan->pluck('ma_chi_tiet'))->update(['trang_thai' => 'DA_NHAN_SAN']);

            return $don->fresh('khachHang');
        });

        // Gửi thông báo xác nhận nhận sân cho khách hàng
        app(ThongBaoService::class)->gui(
            nguoiNhan: $donSauNhan?->khachHang,
            tieuDe: 'Xác nhận nhận sân đơn '.$don->ma_don_code,
            noiDung: "Nhân viên đã xác nhận bạn nhận sân cho đơn {$don->ma_don_code}.",
            loai: 'DON_NHAN_SAN',
            lienKet: route('don-cua-toi.show', $don, false),
        );

        return $donSauNhan;
    }

    /** Kết thúc buổi đang chơi: quay về DA_XAC_NHAN nếu còn buổi sau, hoặc chốt HOAN_THANH và tích điểm. */
    public function hoanThanh(DonDatSan $don, NguoiDung $nguoi): DonDatSan
    {
        $this->kiemTraQuyen($don, $nguoi);

        $ketQua = DB::transaction(function () use ($don) {
            $don = $this->khoaDon($don);

            if ($don->trang_thai !== 'DA_NHAN_SAN') {
                throw new TrangThaiDonKhongHopLeException('Chỉ hoàn thành được đơn khách đã nhận sân.');
            }

            // Nếu còn buổi chơi kế tiếp thì chỉ hoàn thành buổi hiện tại và giữ trạng thái DA_XAC_NHAN
            $buoiConLai = ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)
                ->where('trang_thai', 'DA_DAT')
                ->get()
                ->filter(fn (ChiTietDatSan $ct) => $this->thoiDiem($ct, 'gio_ket_thuc')->gt(now()));

            if ($buoiConLai->isNotEmpty()) {
                ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->where('trang_thai', 'DA_NHAN_SAN')->update(['trang_thai' => 'HOAN_THANH']);
                $don->update(['trang_thai' => 'DA_XAC_NHAN']);

                return ['don' => $don->fresh(), 'hoanThanh' => false];
            }

            // Buổi cuối cùng: yêu cầu thanh toán đủ rồi chốt hoàn thành toàn bộ đơn
            $conLai = $don->soTienConLai();
            if ($conLai > 0) {
                throw new TrangThaiDonKhongHopLeException('Khách còn nợ '.number_format($conLai, 0, ',', '.').' đ, hãy thu đủ trước khi hoàn thành.');
            }

            ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->whereIn('trang_thai', ['DA_NHAN_SAN', 'DA_DAT'])->update(['trang_thai' => 'HOAN_THANH']);
            $don->update(['trang_thai' => 'HOAN_THANH']);

            return ['don' => $don->fresh(), 'hoanThanh' => true];
        });

        // Cộng điểm thưởng khi toàn bộ đơn đã hoàn thành
        if ($ketQua['hoanThanh']) {
            app(TichDiemService::class)->tichDiemTuDonSan($ketQua['don']);
        }

        return $ketQua['don'];
    }

    /** Thời điểm bắt đầu / kết thúc của một buổi (ngày chơi + giờ). */
    private function thoiDiem(ChiTietDatSan $ct, string $cot): Carbon
    {
        return Carbon::parse($ct->ngay_choi->toDateString().' '.$ct->{$cot});
    }

    private function khoaDon(DonDatSan $don): DonDatSan
    {
        return DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();
    }

    private function kiemTraQuyen(DonDatSan $don, NguoiDung $nguoi): void
    {
        $coSo = $don->coSo();
        if (! $coSo || ! $nguoi->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền thao tác đơn của cơ sở này.');
        }
    }
}
