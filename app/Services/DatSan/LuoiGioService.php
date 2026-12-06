<?php

namespace App\Services\DatSan;

use App\Models\CoSoSan;
use App\Models\San;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dựng lưới khung giờ 30 phút cho toàn bộ sân đang hoạt động của một cơ sở theo ngày.
 * Tổng hợp trạng thái từng ô (trống, đã đặt, đang giữ, cố định, khóa, đã qua) cùng đơn giá niêm yết.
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
     * Dựng dữ liệu lưới giờ, trạng thái và bảng giá hiển thị cho một cơ sở trong một ngày.
     *
     * @return array{
     *     cacO: array<int, array{phut: int, nhan: string, nhanKetThuc: string, khoang: string}>,
     *     sans: array<int, array{san: San, trangThai: array<int, string>, giaO: array<int, float>, giaGio: array<int, float>}>,
     *     thongTinNgay: array{loai_ngay: string, nhan: string, ten_ngay_le: ?string, he_so: float},
     *     bangGiaHienThi: array<int, array{tu: string, den: string, gia_gio: float, la_cao_diem: bool}>
     * }
     */
    public function dungLuoi(CoSoSan $coSo, string $ngay): array
    {
        // Sinh danh sách các ô khung giờ 30 phút từ giờ mở cửa đến giờ đóng cửa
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

        // Tải danh sách sân hoạt động, các lượt đặt chiếm sân, lịch khóa và lịch cố định trong ngày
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

        // Lấy các lịch cố định đang hoạt động rơi đúng thứ của ngày đang xem
        $thuIso = Carbon::parse($ngay)->dayOfWeekIso;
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

        // Xác định loại ngày và tải bảng giá hiện hành cho các sân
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

        // Xác định trạng thái và đơn giá cho từng ô 30 phút của từng sân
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

                // Tính đơn giá cho ô 30 phút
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

        // Gộp các khung giờ liền kề cùng đơn giá để hiển thị bảng giá tóm tắt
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
     * Xác định loại ngày (ngày thường hoặc cuối tuần) và hệ số giá áp dụng.
     *
     * @return array{loai_ngay: string, loai_ngay_tra: string, nhan: string, ten_ngay_le: ?string, he_so: float}
     */
    public function xacDinhLoaiNgay(CoSoSan $coSo, string $ngay): array
    {
        $laCuoiTuan = Carbon::parse($ngay)->isWeekend();
        $loaiNgayTra = $laCuoiTuan ? 'CUOI_TUAN' : 'NGAY_THUONG';

        return [
            'loai_ngay' => $loaiNgayTra,
            'loai_ngay_tra' => $loaiNgayTra,
            'nhan' => 'Giá niêm yết',
            'ten_ngay_le' => null,
            'he_so' => 1.00,
        ];
    }

    /** Tạo danh sách các ngày cho phép đặt trước (từ hôm nay đến 30 ngày tới). */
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

    /** Chuẩn hóa tham số ngày xem lưới (mặc định trả về hôm nay nếu ngoài phạm vi). */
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
