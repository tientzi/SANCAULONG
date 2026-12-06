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
 * Vận hành tại sân: khách đến nhận sân (check-in) và kết thúc buổi chơi (check-out).
 *
 *   DA_XAC_NHAN --nhận sân--> DA_NHAN_SAN --kết thúc buổi--> DA_XAC_NHAN (còn buổi sau) | HOAN_THANH (buổi cuối)
 *   (chi tiết:   DA_DAT    -->  DA_NHAN_SAN  -->  HOAN_THANH)
 *
 * - Trạng thái được chuyển THEO TỪNG BUỔI: nhận sân chỉ đổi các buổi của hôm nay; các buổi ngày khác
 *   (đơn nhiều ngày, đơn tháng lịch cố định) vẫn DA_DAT và tiếp tục chiếm sân.
 * - Nhận sân: đơn đã xác nhận (đã cọc ≥ 50%), hôm nay có buổi chưa kết thúc và
 *   không sớm hơn SO_PHUT_NHAN_SAN_SOM phút trước giờ bắt đầu.
 * - Hoàn thành đơn (buổi cuối): phải thu đủ tiền trước, để không có đơn "xong" mà còn nợ.
 */
class TrangThaiDonService
{
    /** Được nhận sân sớm tối đa bao nhiêu phút trước giờ bắt đầu buổi chơi (đã chốt). */
    public const SO_PHUT_NHAN_SAN_SOM = 60;

    public function nhanSan(DonDatSan $don, NguoiDung $nguoi): DonDatSan
    {
        $this->kiemTraQuyen($don, $nguoi);

        $donSauNhan = DB::transaction(function () use ($don) {
            $don = $this->khoaDon($don);

            if ($don->trang_thai !== 'DA_XAC_NHAN') {
                throw new TrangThaiDonKhongHopLeException(
                    $don->trang_thai === 'GIU_CHO'
                        ? 'Đơn chưa đặt cọc (tối thiểu 50%), hãy thu tiền trước khi cho nhận sân.'
                        : 'Đơn đã được nhận sân hoặc không ở trạng thái chờ nhận sân.'
                );
            }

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

            $don->update(['trang_thai' => 'DA_NHAN_SAN']);
            ChiTietDatSan::whereIn('ma_chi_tiet', $buoiChoNhan->pluck('ma_chi_tiet'))->update(['trang_thai' => 'DA_NHAN_SAN']);

            return $don->fresh('khachHang');
        });

        app(ThongBaoService::class)->gui(
            nguoiNhan: $donSauNhan?->khachHang,
            tieuDe: 'Xác nhận nhận sân đơn '.$don->ma_don_code,
            noiDung: "Nhân viên đã xác nhận bạn nhận sân cho đơn {$don->ma_don_code}.",
            loai: 'DON_NHAN_SAN',
            lienKet: route('don-cua-toi.show', $don, false),
        );

        return $donSauNhan;
    }

    /**
     * Kết thúc buổi chơi đang nhận sân.
     *   - Đơn còn buổi chưa chơi (ngày khác / giờ sau): các buổi đang chơi -> HOAN_THANH, đơn quay về
     *     DA_XAC_NHAN để buổi sau check-in tiếp; các buổi còn lại vẫn giữ sân. Chưa bắt buộc thu đủ.
     *   - Buổi cuối cùng: bắt buộc thu đủ tiền, đơn -> HOAN_THANH, tích điểm.
     */
    public function hoanThanh(DonDatSan $don, NguoiDung $nguoi): DonDatSan
    {
        $this->kiemTraQuyen($don, $nguoi);

        $ketQua = DB::transaction(function () use ($don) {
            $don = $this->khoaDon($don);

            if ($don->trang_thai !== 'DA_NHAN_SAN') {
                throw new TrangThaiDonKhongHopLeException('Chỉ hoàn thành được đơn khách đã nhận sân.');
            }

            $buoiConLai = ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)
                ->where('trang_thai', 'DA_DAT')
                ->get()
                ->filter(fn (ChiTietDatSan $ct) => $this->thoiDiem($ct, 'gio_ket_thuc')->gt(now()));

            if ($buoiConLai->isNotEmpty()) {
                ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->where('trang_thai', 'DA_NHAN_SAN')->update(['trang_thai' => 'HOAN_THANH']);
                $don->update(['trang_thai' => 'DA_XAC_NHAN']);

                return ['don' => $don->fresh(), 'hoanThanh' => false];
            }

            $conLai = $don->soTienConLai();
            if ($conLai > 0) {
                throw new TrangThaiDonKhongHopLeException('Khách còn nợ '.number_format($conLai, 0, ',', '.').' đ, hãy thu đủ trước khi hoàn thành.');
            }

            // Buổi đang chơi và các buổi đã qua mà khách bỏ không đến (vẫn DA_DAT) đều được chốt.
            ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->whereIn('trang_thai', ['DA_NHAN_SAN', 'DA_DAT'])->update(['trang_thai' => 'HOAN_THANH']);
            $don->update(['trang_thai' => 'HOAN_THANH']);

            return ['don' => $don->fresh(), 'hoanThanh' => true];
        });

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
