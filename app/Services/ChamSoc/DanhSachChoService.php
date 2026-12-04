<?php

namespace App\Services\ChamSoc;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Models\CoSoSan;
use App\Models\DanhSachCho;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSan\DatSanService;
use App\Services\ThongBaoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Danh sách chờ sân (Waitlist): khách đăng ký khung giờ mong muốn khi sân bận;
 * Scheduler kiểm tra định kỳ mỗi phút và GỬI THÔNG BÁO (không tự đặt) cho tất cả người chờ khi có chỗ trống.
 */
class DanhSachChoService
{
    public function dangKy(
        NguoiDung $khach,
        CoSoSan $coSo,
        ?San $san,
        string $ngay,
        string $gioBatDau,
        string $gioKetThuc,
        ?string $ghiChu = null,
    ): DanhSachCho {
        if (! $khach->isCustomer()) {
            throw new DuLieuDatSanKhongHopLeException('Chỉ tài khoản khách hàng mới đăng ký danh sách chờ.');
        }

        if (! $coSo->dang_hoat_dong) {
            throw new DuLieuDatSanKhongHopLeException('Cơ sở hiện không hoạt động.');
        }

        if ($san && (int) $san->ma_co_so !== (int) $coSo->ma_co_so) {
            throw new DuLieuDatSanKhongHopLeException('Sân đã chọn không thuộc cơ sở này.');
        }

        $gioBd = substr(trim($gioBatDau), 0, 5).':00';
        $gioKt = substr(trim($gioKetThuc), 0, 5).':00';
        if ($gioKt <= $gioBd) {
            throw new DuLieuDatSanKhongHopLeException('Giờ kết thúc phải sau giờ bắt đầu.');
        }

        if (Carbon::parse($ngay.' '.$gioBd)->lte(now())) {
            throw new DuLieuDatSanKhongHopLeException('Khung giờ chờ phải ở trong tương lai.');
        }

        $daCo = DanhSachCho::query()
            ->where('ma_khach_hang', $khach->ma_nguoi_dung)
            ->where('ma_co_so', $coSo->ma_co_so)
            ->where('ma_san', $san?->ma_san)
            ->whereDate('ngay_choi', $ngay)
            ->where('gio_bat_dau', $gioBd)
            ->where('gio_ket_thuc', $gioKt)
            ->where('trang_thai', 'DANG_CHO')
            ->exists();

        if ($daCo) {
            throw new DuLieuDatSanKhongHopLeException('Bạn đã đăng ký chờ đúng khung giờ này rồi.');
        }

        return DanhSachCho::create([
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'ma_co_so' => $coSo->ma_co_so,
            'ma_san' => $san?->ma_san,
            'ngay_choi' => $ngay,
            'gio_bat_dau' => $gioBd,
            'gio_ket_thuc' => $gioKt,
            'trang_thai' => 'DANG_CHO',
            'ghi_chu' => $ghiChu ? mb_substr(trim($ghiChu), 0, 500) : null,
        ]);
    }

    public function huy(DanhSachCho $cho, NguoiDung $khach): void
    {
        if ((int) $cho->ma_khach_hang !== (int) $khach->ma_nguoi_dung) {
            throw new DuLieuDatSanKhongHopLeException('Bạn không có quyền hủy yêu cầu chờ này.');
        }

        if ($cho->trang_thai === 'DANG_CHO') {
            $cho->update(['trang_thai' => 'DA_HUY']);
        }
    }

    /**
     * Quét danh sách chờ: hết hạn các yêu cầu đã qua giờ, báo ngay cho TẤT CẢ người chờ khi có sân trống.
     *
     * @return array{daBao: int, hetHan: int}
     */
    public function kiemTraVaThongBao(): array
    {
        $daBao = 0;
        $hetHan = 0;

        $danhSach = DanhSachCho::with(['khachHang', 'coSo', 'san'])
            ->where('trang_thai', 'DANG_CHO')
            ->get();

        foreach ($danhSach as $cho) {
            $ngay = $cho->ngay_choi->toDateString();
            if (Carbon::parse($ngay.' '.$cho->gio_bat_dau)->lte(now())) {
                $cho->update(['trang_thai' => 'HET_HAN']);
                $hetHan++;

                continue;
            }

            $sanTrong = $this->timSanTrong($cho);
            if ($sanTrong) {
                $cho->update([
                    'trang_thai' => 'DA_BAO',
                    'da_bao_luc' => now(),
                ]);

                app(ThongBaoService::class)->gui(
                    nguoiNhan: $cho->khachHang,
                    tieuDe: 'Sân chờ đã có chỗ trống!',
                    noiDung: sprintf(
                        '%s (%s) vừa trống khung %s–%s ngày %s. Hãy vào đặt ngay trước khi người khác giữ chỗ!',
                        $sanTrong->ten_san,
                        $cho->coSo?->ten_co_so ?? '',
                        substr($cho->gio_bat_dau, 0, 5),
                        substr($cho->gio_ket_thuc, 0, 5),
                        $cho->ngay_choi->format('d/m/Y'),
                    ),
                    loai: 'SAN_CHO_TRONG',
                    lienKet: route('dat-san.index', ['ma_co_so' => $cho->ma_co_so, 'ngay' => $ngay], false),
                );
                $daBao++;
            }
        }

        return ['daBao' => $daBao, 'hetHan' => $hetHan];
    }

    private function timSanTrong(DanhSachCho $cho): ?San
    {
        $ngay = $cho->ngay_choi->toDateString();
        $sans = $cho->ma_san
            ? San::where('ma_san', $cho->ma_san)->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->get()
            : San::where('ma_co_so', $cho->ma_co_so)->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->orderBy('so_san')->get();

        foreach ($sans as $san) {
            $biKhoa = DB::table('lich_khoa_san')
                ->where('ma_san', $san->ma_san)
                ->whereDate('ngay', $ngay)
                ->where(function ($q) use ($cho) {
                    $q->whereNull('gio_bat_dau')
                        ->orWhere(fn ($q2) => $q2->where('gio_bat_dau', '<', $cho->gio_ket_thuc)->where('gio_ket_thuc', '>', $cho->gio_bat_dau));
                })
                ->exists();

            if ($biKhoa) {
                continue;
            }

            $biDat = DB::table('chi_tiet_dat_san as ct')
                ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'ct.ma_don_dat')
                ->where('ct.ma_san', $san->ma_san)
                ->whereDate('ct.ngay_choi', $ngay)
                ->whereIn('ct.trang_thai', DatSanService::TRANG_THAI_CHIEM_SAN)
                ->where('ct.gio_bat_dau', '<', $cho->gio_ket_thuc)
                ->where('ct.gio_ket_thuc', '>', $cho->gio_bat_dau)
                ->where(fn ($q) => $q->where('ct.trang_thai', '<>', 'GIU_CHO')->orWhere('d.thoi_gian_het_han_giu_cho', '>', now()))
                ->exists();

            if (! $biDat) {
                return $san;
            }
        }

        return null;
    }
}
