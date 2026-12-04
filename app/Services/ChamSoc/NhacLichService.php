<?php

namespace App\Services\ChamSoc;

use App\Models\ChiTietDatSan;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use App\Services\ThongBaoService;
use Carbon\Carbon;

/**
 * Gửi thông báo định kỳ qua Scheduler:
 *   1. Nhắc khách trước giờ chơi 30 phút.
 *   2. Nhắc nhân viên / chủ sân chốt hóa đơn khi hết giờ chơi (đơn đang DA_NHAN_SAN).
 */
class NhacLichService
{
    /** @return array{nhacTruocGio: int, nhacChot: int} */
    public function chayDinhKy(): array
    {
        $now = now();
        $homNay = $now->toDateString();
        $thongBao = app(ThongBaoService::class);
        $nhacTruocGio = 0;
        $nhacChot = 0;

        // 1. Nhắc khách trước giờ chơi <= 30 phút (chưa qua giờ bắt đầu)
        $sapChoi = ChiTietDatSan::with(['donDatSan.khachHang', 'san.coSo'])
            ->whereDate('ngay_choi', $homNay)
            ->where('trang_thai', 'DA_DAT')
            ->where('da_nhac_truoc_gio', false)
            ->get();

        foreach ($sapChoi as $ct) {
            $batDau = Carbon::parse($homNay.' '.$ct->gio_bat_dau);
            if ($batDau->gt($now) && $batDau->lte($now->copy()->addMinutes(30))) {
                $don = $ct->donDatSan;
                $thongBao->gui(
                    nguoiNhan: $don?->khachHang,
                    tieuDe: 'Sắp tới giờ chơi sân!',
                    noiDung: sprintf(
                        'Đơn %s tại %s (%s) sẽ bắt đầu lúc %s hôm nay. Vui lòng tới sớm để check-in.',
                        $don->ma_don_code,
                        $ct->san->ten_san,
                        $ct->san->coSo?->ten_co_so ?? '',
                        substr($ct->gio_bat_dau, 0, 5),
                    ),
                    loai: 'NHAC_GIO_CHOI',
                    lienKet: route('don-cua-toi.show', $don, false),
                );
                $ct->update(['da_nhac_truoc_gio' => true]);
                $nhacTruocGio++;
            }
        }

        // 2. Nhắc nhân viên chốt hóa đơn khi hết giờ chơi
        $hetGio = ChiTietDatSan::with(['donDatSan.khachHang', 'san.coSo'])
            ->whereDate('ngay_choi', $homNay)
            ->where('trang_thai', 'DA_NHAN_SAN')
            ->where('da_nhac_chot', false)
            ->get();

        foreach ($hetGio as $ct) {
            $ketThuc = Carbon::parse($homNay.' '.$ct->gio_ket_thuc);
            if ($ketThuc->lte($now)) {
                $don = $ct->donDatSan;
                $coSo = $ct->san?->coSo;
                if ($coSo) {
                    $nhanSu = NguoiDung::query()
                        ->where('trang_thai', 'ACTIVE')
                        ->where(function ($q) use ($coSo) {
                            $q->where('ma_nguoi_dung', $coSo->ma_chu_san)
                                ->orWhere(fn ($q2) => $q2->where('ma_co_so', $coSo->ma_co_so)->whereHas('vaiTro', fn ($v) => $v->where('ma_code', VaiTro::STAFF)));
                        })
                        ->get();

                    $thongBao->guiChoNhieu(
                        nguoiNhans: $nhanSu,
                        tieuDe: 'Nhắc chốt hóa đơn '.$don->ma_don_code,
                        noiDung: sprintf(
                            '%s (đơn %s — khách %s) đã hết giờ lúc %s. Vui lòng kiểm tra dịch vụ/POS và chốt hoàn thành đơn.',
                            $ct->san->ten_san,
                            $don->ma_don_code,
                            $don->khachHang?->ho_ten ?? '',
                            substr($ct->gio_ket_thuc, 0, 5),
                        ),
                        loai: 'NHAC_CHOT_HOA_DON',
                        lienKet: route('quan-tri.don-dat-san.show', $don, false),
                    );
                }
                $ct->update(['da_nhac_chot' => true]);
                $nhacChot++;
            }
        }

        return ['nhacTruocGio' => $nhacTruocGio, 'nhacChot' => $nhacChot];
    }
}
