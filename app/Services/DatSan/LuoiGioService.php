<?php

namespace App\Services\DatSan;

use App\Models\CoSoSan;
use App\Models\San;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dựng lưới giờ của một cơ sở trong một ngày: mỗi sân đang HOAT_DONG x mỗi ô 30 phút
 * từ giờ mở cửa đến giờ đóng cửa. CHỈ ĐỌC, không khóa gì.
 *
 * Tính luôn bảng giá niêm yết cụ thể cho từng ô 30 phút theo ngày thường / cuối tuần / ngày lễ (+20%)
 * và đánh dấu rõ các khung giờ thuộc lịch cố định để không cho chọn đè.
 */
class LuoiGioService
{
    public const TRONG = 'TRONG';

    public const DA_DAT = 'DA_DAT';

    public const CO_DINH = 'CO_DINH';

    public const DANG_GIU = 'DANG_GIU';

    public const KHOA = 'KHOA';

    public const DA_QUA = 'DA_QUA';

    public const BUOC_PHUT = 30;

    public const HE_SO_NGAY_LE = 1.20;

    /**
     * @return array{
     *     cacO: array<int, array{phut: int, nhan: string, nhanKetThuc: string, khoang: string}>,
     *     sans: array<int, array{san: San, trangThai: array<int, string>, giaO: array<int, float>, giaGio: array<int, float>}>,
     *     thongTinNgay: array{loai_ngay: string, nhan: string, ten_ngay_le: ?string, he_so: float},
     *     bangGiaHienThi: array<int, array{tu: string, den: string, gia_gio: float, la_cao_diem: bool}>
     * }
     */
    public function dungLuoi(CoSoSan $coSo, string $ngay): array
    {
        $moCua = $this->gioSangPhut($coSo->gio_mo_cua);
        $dongCua = $this->gioSangPhut($coSo->gio_dong_cua);

        $cacO = [];
        for ($p = $moCua; $p + self::BUOC_PHUT <= $dongCua; $p += self::BUOC_PHUT) {
            $nhanBd = sprintf('%02d:%02d', intdiv($p, 60), $p % 60);
            $pKt = $p + self::BUOC_PHUT;
            $nhanKt = sprintf('%02d:%02d', intdiv($pKt, 60), $pKt % 60);
            $cacO[] = [
                'phut' => $p,
                'nhan' => $nhanBd,
                'nhanKetThuc' => $nhanKt,
                'khoang' => "{$nhanBd} - {$nhanKt}",
            ];
        }

        $sans = $coSo->sans()->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->orderBy('so_san')->get();
        $maSans = $sans->pluck('ma_san');

        $chiTiets = DB::table('chi_tiet_dat_san as ct')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'ct.ma_don_dat')
            ->whereIn('ct.ma_san', $maSans)
            ->whereDate('ct.ngay_choi', $ngay)
            ->whereIn('ct.trang_thai', DatSanService::TRANG_THAI_CHIEM_SAN)
            ->where(function ($q) {
                $q->where('ct.trang_thai', '<>', 'GIU_CHO')
                    ->orWhere('d.thoi_gian_het_han_giu_cho', '>', now());
            })
            ->get(['ct.ma_san', 'ct.gio_bat_dau', 'ct.gio_ket_thuc', 'ct.trang_thai', 'd.ma_lich_co_dinh']);

        $lichKhoas = DB::table('lich_khoa_san')
            ->whereIn('ma_san', $maSans)
            ->whereDate('ngay', $ngay)
            ->get(['ma_san', 'gio_bat_dau', 'gio_ket_thuc']);

        // Khung giờ lịch cố định đang hiệu lực trên ngày đang xem (bảo vệ chắc chắn không cho chọn đè)
        $thuIso = Carbon::parse($ngay)->dayOfWeekIso; // 1 = T2 ... 7 = CN
        $lichCoDinhs = DB::table('lich_dat_co_dinh')
            ->whereIn('ma_san', $maSans)
            ->whereIn('trang_thai', ['HOAT_DONG'])
            ->whereDate('tu_ngay', '<=', $ngay)
            ->whereDate('den_ngay', '>=', $ngay)
            ->get(['ma_san', 'cac_thu', 'gio_bat_dau', 'gio_ket_thuc'])
            ->filter(function ($l) use ($thuIso) {
                $thus = array_map('intval', array_filter(explode(',', (string) $l->cac_thu)));

                return in_array($thuIso, $thus, true);
            });

        // Xác định loại ngày & hệ số ngày lễ (+20%) khớp 100% với sp_tinh_gia_chi_tiet_dat_san
        $thongTinNgay = $this->xacDinhLoaiNgay($coSo, $ngay);
        $loaiNgayTra = $thongTinNgay['loai_ngay_tra'];
        $heSo = $thongTinNgay['he_so'];

        $bangGias = $maSans->isEmpty()
            ? collect()
            : DB::table('bang_gia_san')
                ->whereIn('ma_san', $maSans)
                ->where('loai_ngay', $loaiNgayTra)
                ->where('loai_khach', 'VANG_LAI')
                ->where('dang_hoat_dong', true)
                ->where(fn ($q) => $q->whereNull('tu_ngay')->orWhereDate('tu_ngay', '<=', $ngay))
                ->where(fn ($q) => $q->whereNull('den_ngay')->orWhereDate('den_ngay', '>=', $ngay))
                ->orderBy('gio_bat_dau')
                ->get(['ma_san', 'gio_bat_dau', 'gio_ket_thuc', 'gia_moi_gio']);

        $laHomNay = $ngay === now()->toDateString();
        $phutHienTai = now()->hour * 60 + now()->minute;

        $ketQua = [];
        foreach ($sans as $san) {
            $trangThai = [];
            $giaO = [];
            $giaGio = [];
            $giaSanNay = $bangGias->where('ma_san', $san->ma_san);

            foreach ($cacO as $o) {
                $tu = $o['phut'];
                $den = $tu + self::BUOC_PHUT;

                // Tính đơn giá chính xác cho ô 30 phút này
                $mucGia = $giaSanNay->first(function ($g) use ($tu, $den) {
                    return $this->gioSangPhut($g->gio_bat_dau) <= $tu && $this->gioSangPhut($g->gio_ket_thuc) >= $den;
                });
                $donGiaGio = $mucGia ? round((float) $mucGia->gia_moi_gio * $heSo, 2) : 0.0;
                $giaGio[$tu] = $donGiaGio;
                $giaO[$tu] = round($donGiaGio * (self::BUOC_PHUT / 60), 2);

                $trangThai[$tu] = self::TRONG;

                if ($laHomNay && $tu <= $phutHienTai) {
                    $trangThai[$tu] = self::DA_QUA;

                    continue;
                }

                foreach ($lichKhoas->where('ma_san', $san->ma_san) as $k) {
                    if ($k->gio_bat_dau === null || ($this->gioSangPhut($k->gio_bat_dau) < $den && $this->gioSangPhut($k->gio_ket_thuc) > $tu)) {
                        $trangThai[$tu] = self::KHOA;
                    }
                }

                if ($trangThai[$tu] !== self::TRONG) {
                    continue;
                }

                foreach ($lichCoDinhs->where('ma_san', $san->ma_san) as $lcd) {
                    if ($this->gioSangPhut($lcd->gio_bat_dau) < $den && $this->gioSangPhut($lcd->gio_ket_thuc) > $tu) {
                        $trangThai[$tu] = self::CO_DINH;
                    }
                }

                if ($trangThai[$tu] !== self::TRONG) {
                    continue;
                }

                foreach ($chiTiets->where('ma_san', $san->ma_san) as $ct) {
                    if ($this->gioSangPhut($ct->gio_bat_dau) < $den && $this->gioSangPhut($ct->gio_ket_thuc) > $tu) {
                        if ($ct->ma_lich_co_dinh !== null) {
                            $trangThai[$tu] = self::CO_DINH;
                        } else {
                            $trangThai[$tu] = $ct->trang_thai === 'GIU_CHO' ? self::DANG_GIU : self::DA_DAT;
                        }
                    }
                }
            }

            $ketQua[] = [
                'san' => $san,
                'trangThai' => $trangThai,
                'giaO' => $giaO,
                'giaGio' => $giaGio,
            ];
        }

        // Dựng bảng giá niêm yết tóm tắt (gộp các khung liền kề cùng đơn giá để chỉ hiển thị đúng 2 mức: Giờ thường & Cao điểm)
        $bangGiaHienThi = [];
        $sanChuan = $sans->first();
        if ($sanChuan) {
            $cacMucChuan = $bangGias->where('ma_san', $sanChuan->ma_san)->values();
            $giaMinChuan = $cacMucChuan->min('gia_moi_gio');
            foreach ($cacMucChuan as $g) {
                $giaApDung = round((float) $g->gia_moi_gio * $heSo, 2);
                $tu = substr($g->gio_bat_dau, 0, 5);
                $den = substr($g->gio_ket_thuc, 0, 5);
                $laCaoDiem = $giaMinChuan !== null && (float) $g->gia_moi_gio > (float) $giaMinChuan;

                $cuoiIdx = count($bangGiaHienThi) - 1;
                if ($cuoiIdx >= 0 && $bangGiaHienThi[$cuoiIdx]['gia_gio'] === $giaApDung && $bangGiaHienThi[$cuoiIdx]['den'] === $tu) {
                    $bangGiaHienThi[$cuoiIdx]['den'] = $den;
                } else {
                    $bangGiaHienThi[] = [
                        'tu' => $tu,
                        'den' => $den,
                        'gia_gio' => $giaApDung,
                        'la_cao_diem' => $laCaoDiem,
                    ];
                }
            }
        }

        return [
            'cacO' => $cacO,
            'sans' => $ketQua,
            'thongTinNgay' => $thongTinNgay,
            'bangGiaHienThi' => $bangGiaHienThi,
        ];
    }

    /**
     * Xác định loại ngày & hệ số giá ngày lễ (+20%) khớp với sp_tinh_gia_chi_tiet_dat_san.
     *
     * @return array{loai_ngay: string, loai_ngay_tra: string, nhan: string, ten_ngay_le: ?string, he_so: float}
     */
    public function xacDinhLoaiNgay(CoSoSan $coSo, string $ngay): array
    {
        $ngayDacBiet = DB::table('ngay_dac_biet')
            ->whereDate('ngay', $ngay)
            ->where('dang_hoat_dong', true)
            ->where(fn ($q) => $q->whereNull('ma_co_so')->orWhere('ma_co_so', $coSo->ma_co_so))
            ->orderByRaw('(ma_co_so IS NULL) ASC')
            ->first(['ten_ngay', 'ap_dung_gia_ngay_le']);

        $laCuoiTuan = Carbon::parse($ngay)->isWeekend();
        $loaiNgayTra = $laCuoiTuan ? 'CUOI_TUAN' : 'NGAY_THUONG';

        if ($ngayDacBiet && (bool) $ngayDacBiet->ap_dung_gia_ngay_le) {
            return [
                'loai_ngay' => 'NGAY_LE',
                'loai_ngay_tra' => $loaiNgayTra,
                'nhan' => 'Ngày lễ (+20%)',
                'ten_ngay_le' => $ngayDacBiet->ten_ngay,
                'he_so' => self::HE_SO_NGAY_LE,
            ];
        }

        return [
            'loai_ngay' => $loaiNgayTra,
            'loai_ngay_tra' => $loaiNgayTra,
            'nhan' => 'Giá niêm yết',
            'ten_ngay_le' => null,
            'he_so' => 1.00,
        ];
    }

    /** Các ngày khách được chọn: hôm nay -> hôm nay + 30. */
    public function cacNgayDatDuoc(): array
    {
        $ngays = [];
        for ($i = 0; $i <= DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA; $i++) {
            $ngays[] = now()->startOfDay()->addDays($i);
        }

        return $ngays;
    }

    private function gioSangPhut(string $gio): int
    {
        $phan = explode(':', $gio);

        return (int) $phan[0] * 60 + (int) ($phan[1] ?? 0);
    }

    /** Ngày hợp lệ để hiển thị lưới (Y-m-d, trong khoảng được đặt), ngược lại trả hôm nay. */
    public function chuanHoaNgay(?string $ngay): string
    {
        $homNay = now()->toDateString();

        if (! $ngay || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
            return $homNay;
        }

        try {
            $d = Carbon::createFromFormat('!Y-m-d', $ngay);
        } catch (\Throwable) {
            return $homNay;
        }

        $toiDa = now()->addDays(DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();

        return ($d->toDateString() < $homNay || $d->toDateString() > $toiDa) ? $homNay : $d->toDateString();
    }
}
