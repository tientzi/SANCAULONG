<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\BangGiaKhongPhuException;
use App\Exceptions\DatSan\DatSanException;
use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\SanBiKhoaException;
use App\Exceptions\DatSan\SanDaBiDatException;
use App\Exceptions\DatSan\SanKhongSanSangException;
use App\Models\ChiTietDatSan;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tạo đơn đặt sân ở trạng thái GIU_CHO (dùng chung cho khách online và đặt tại quầy).
 *
 * Chống double-booking (theo AGENTS.md):
 *   - Mỗi cặp (ma_san, ngay) có 1 dòng "ổ khóa" trong lich_san_ngay.
 *   - Trong DB::transaction, khóa các dòng đó bằng SELECT ... FOR UPDATE theo thứ tự
 *     (ma_san, ngay) tăng dần => 2 đơn chéo sân không deadlock nhau.
 *   - Sau khi khóa mới kiểm tra trùng giờ và tạo chi tiết => người đến sau phải đợi
 *     người trước commit rồi mới kiểm tra, nên thấy được chỗ đã bị lấy.
 *   - Giá do stored procedure sp_tinh_gia_chi_tiet_dat_san tính (không tính lại bằng PHP).
 */
class DatSanService
{
    /** Giữ chỗ 15 phút (khách online, hoặc khách đang đứng ở quầy). */
    public const GIU_CHO_15_PHUT = 'GIU_CHO_15_PHUT';

    /** Giữ chỗ đến giờ bắt đầu chơi sớm nhất (chỉ nhân viên chọn: khách đặt trước, trả sau). */
    public const GIU_CHO_DEN_GIO_CHOI = 'GIU_CHO_DEN_GIO_CHOI';

    public const SO_PHUT_GIU_CHO = 15;

    /** Đơn "giữ đến giờ chơi": còn hạn thêm bao nhiêu phút sau giờ bắt đầu để khách đến trễ vẫn thu tiền được (đã chốt). */
    public const SO_PHUT_AN_HAN_SAU_GIO_CHOI = 15;

    public const SO_NGAY_DAT_TRUOC_TOI_DA = 30;

    /** Trạng thái chi tiết đang chiếm sân. */
    public const TRANG_THAI_CHIEM_SAN = ['GIU_CHO', 'DA_DAT', 'DA_NHAN_SAN'];

    public function __construct(private KhuyenMaiService $khuyenMaiService) {}

    /**
     * @param  array<int, KhungGioDat>  $khungGios
     * @param  array<int|string, int|float|string|null>  $dichVus  [ma_dich_vu => so_luong]
     *
     * @throws DatSanException
     */
    public function taoDonGiuCho(
        NguoiDung $khachHang,
        array $khungGios,
        ?string $maCodeKhuyenMai = null,
        ?NguoiDung $nhanVien = null,
        string $kieuGiuCho = self::GIU_CHO_15_PHUT,
        ?string $ghiChu = null,
        array $dichVus = [],
        string $kieuThanhToanDichVu = DonDatSan::KIEU_TT_DICH_VU_TINH_SAU,
    ): DonDatSan {
        // ---------- 1. Kiểm tra sơ bộ (chưa khóa gì) ----------
        $this->kiemTraKhachHang($khachHang);
        $this->kiemTraKieuGiuCho($kieuGiuCho, $nhanVien);
        if (! in_array($kieuThanhToanDichVu, [DonDatSan::KIEU_TT_DICH_VU_TINH_SAU, DonDatSan::KIEU_TT_DICH_VU_GOM_VOI_COC], true)) {
            throw new DuLieuDatSanKhongHopLeException('Kiểu thanh toán dịch vụ không hợp lệ.');
        }

        $doanDat = $this->chuanHoaKhungGio($khungGios);
        $sans = San::with('coSo')->whereIn('ma_san', $doanDat->pluck('ma_san')->unique())->get()->keyBy('ma_san');
        $coSo = $this->kiemTraSanVaCoSo($doanDat, $sans);
        $this->kiemTraNgayGio($doanDat, $coSo);

        if ($nhanVien && ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền đặt sân cho cơ sở này.');
        }

        $loaiKhach = $this->xacDinhLoaiKhach($khachHang, $doanDat, $coSo);
        $hanGiuCho = $kieuGiuCho === self::GIU_CHO_DEN_GIO_CHOI
            ? $this->gioBatDauSomNhat($doanDat)->addMinutes(self::SO_PHUT_AN_HAN_SAU_GIO_CHOI)
            : now()->addMinutes(self::SO_PHUT_GIU_CHO);

        // ---------- 2. Tạo sẵn các dòng ổ khóa (tự commit ngay, ngoài transaction) ----------
        // Làm ngoài transaction vì INSERT IGNORE trên dòng đã có giữ khóa đọc (S lock):
        // nếu làm trong transaction rồi mới FOR UPDATE, 2 người đặt cùng lúc sẽ deadlock.
        $oKhoa = $doanDat->map(fn (array $d) => ['ma_san' => $d['ma_san'], 'ngay' => $d['ngay']])
            ->unique(fn (array $k) => $k['ma_san'].'|'.$k['ngay'])
            ->sortBy([['ma_san', 'asc'], ['ngay', 'asc']])
            ->values();
        DB::table('lich_san_ngay')->insertOrIgnore($oKhoa->all());

        // ---------- 3. Transaction: khóa -> kiểm tra -> tạo đơn -> tính giá ----------
        return DB::transaction(function () use ($khachHang, $nhanVien, $doanDat, $oKhoa, $coSo, $loaiKhach, $hanGiuCho, $maCodeKhuyenMai, $ghiChu, $dichVus, $kieuThanhToanDichVu) {
            foreach ($oKhoa as $k) {
                DB::table('lich_san_ngay')
                    ->where('ma_san', $k['ma_san'])
                    ->where('ngay', $k['ngay'])
                    ->lockForUpdate()
                    ->first();
            }

            foreach ($doanDat as $d) {
                $this->kiemTraLichKhoa($d);
                $this->kiemTraTrungGio($d);
            }

            $don = DonDatSan::create([
                'ma_don_code' => $this->taoMaDon(),
                'ma_khach_hang' => $khachHang->ma_nguoi_dung,
                'ma_nhan_vien_tao' => $nhanVien?->ma_nguoi_dung,
                'loai_khach_ap_dung' => $loaiKhach,
                'trang_thai' => 'GIU_CHO',
                'thoi_gian_het_han_giu_cho' => $hanGiuCho,
                'ghi_chu' => $ghiChu,
            ]);

            foreach ($doanDat as $d) {
                $chiTiet = ChiTietDatSan::create([
                    'ma_don_dat' => $don->ma_don_dat,
                    'ma_san' => $d['ma_san'],
                    'ngay_choi' => $d['ngay'],
                    'gio_bat_dau' => $d['gio_bat_dau'],
                    'gio_ket_thuc' => $d['gio_ket_thuc'],
                    'trang_thai' => 'GIU_CHO',
                ]);

                $this->tinhGia($chiTiet, $d);
            }

            $tienSan = round((float) ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->sum('tien_san'), 2);
            $tienDichVu = app(DichVuDonService::class)->themLucDat($don, $coSo, $dichVus, $nhanVien ?? $khachHang);
            $tienGiam = 0.0;
            $maKhuyenMai = null;

            if ($maCodeKhuyenMai !== null && trim($maCodeKhuyenMai) !== '') {
                $ketQua = $this->khuyenMaiService->apDung($maCodeKhuyenMai, $coSo->ma_co_so, $loaiKhach, $tienSan, (int) $khachHang->ma_nguoi_dung, $tienDichVu);
                $tienGiam = round($ketQua['tienGiam'], 2);
                $maKhuyenMai = $ketQua['khuyenMai']->ma_khuyen_mai;
            }

            $kieuDichVu = $tienDichVu > 0 ? $kieuThanhToanDichVu : DonDatSan::KIEU_TT_DICH_VU_TINH_SAU;

            $don->update([
                'tien_san' => $tienSan,
                'tien_giam' => $tienGiam,
                'tien_dich_vu' => $tienDichVu,
                'kieu_thanh_toan_dich_vu' => $kieuDichVu,
                'tong_thanh_toan' => round(max($tienSan - $tienGiam, 0) + $tienDichVu, 2),
                'ma_khuyen_mai' => $maKhuyenMai,
            ]);

            return $don->load(['chiTietDatSans', 'donDichVus']);
        }, 3); // thử lại tối đa 3 lần nếu MySQL báo deadlock
    }

    /**
     * Tạo đơn GIU_CHO cho MỘT THÁNG của lịch cố định (loại khách CO_DINH).
     *
     * Khác taoDonGiuCho():
     *   - Buổi nào đã có người đặt hoặc sân bị khóa thì BỎ QUA buổi đó (không tính tiền),
     *     không hủy cả đơn. Trả về danh sách buổi bị bỏ qua để báo nhân viên / khách.
     *   - Không áp giới hạn đặt trước 30 ngày (đơn tháng sau được tạo trước ~7 ngày).
     *   - Giảm giá: thành viên của đúng cơ sở giảm $tyLeGiamThanhVien tiền sân; mã khuyến mãi
     *     (nếu có) tính như đơn thường; KHÔNG cộng dồn, lấy mức giảm lớn hơn.
     *
     * @param  array<int, string>  $ngays  các ngày 'Y-m-d' của tháng có buổi chơi
     * @return array{don: DonDatSan, boQua: array<int, string>}
     *
     * @throws DatSanException
     */
    public function taoDonThangLichCoDinh(
        NguoiDung $khachHang,
        San $san,
        array $ngays,
        string $gioBatDau,
        string $gioKetThuc,
        int $maLichCoDinh,
        Carbon $ky,
        Carbon $hanGiuCho,
        ?NguoiDung $nhanVien,
        float $tyLeGiamThanhVien,
        ?string $maCodeKhuyenMai = null,
    ): array {
        $this->kiemTraKhachHang($khachHang);

        $batDau = $this->gioSangPhut($gioBatDau);
        $ketThuc = $this->gioSangPhut($gioKetThuc);
        if ($ketThuc <= $batDau) {
            throw new DuLieuDatSanKhongHopLeException('Giờ kết thúc phải sau giờ bắt đầu.');
        }

        $doanDat = collect($ngays)->sort()->values()->map(fn (string $ngay) => [
            'ma_san' => (int) $san->ma_san,
            'ngay' => $ngay,
            'bat_dau' => $batDau,
            'ket_thuc' => $ketThuc,
            'gio_bat_dau' => $this->phutSangGio($batDau),
            'gio_ket_thuc' => $this->phutSangGio($ketThuc),
        ]);

        if ($doanDat->isEmpty()) {
            throw new DuLieuDatSanKhongHopLeException('Tháng này không có buổi nào để đặt.');
        }

        $san->loadMissing('coSo');
        $coSo = $this->kiemTraSanVaCoSo($doanDat, collect([$san->ma_san => $san]));
        $moCua = $this->gioSangPhut($coSo->gio_mo_cua);
        $dongCua = $this->gioSangPhut($coSo->gio_dong_cua);
        if ($batDau < $moCua || $ketThuc > $dongCua) {
            throw new SanKhongSanSangException(sprintf('Cơ sở chỉ mở cửa từ %s đến %s.', $this->phutSangGio($moCua, false), $this->phutSangGio($dongCua, false)));
        }

        if ($nhanVien && ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền đặt sân cho cơ sở này.');
        }

        DB::table('lich_san_ngay')->insertOrIgnore($doanDat->map(fn (array $d) => ['ma_san' => $d['ma_san'], 'ngay' => $d['ngay']])->all());

        return DB::transaction(function () use ($khachHang, $nhanVien, $doanDat, $coSo, $maLichCoDinh, $ky, $hanGiuCho, $tyLeGiamThanhVien, $maCodeKhuyenMai) {
            foreach ($doanDat as $d) { // đã sắp theo ngày tăng dần, cùng một sân
                DB::table('lich_san_ngay')->where('ma_san', $d['ma_san'])->where('ngay', $d['ngay'])->lockForUpdate()->first();
            }

            $boQua = [];
            $conLai = $doanDat->filter(function (array $d) use (&$boQua) {
                $lyDo = $this->coLichKhoa($d) ? 'sân bảo trì' : ($this->biTrungGio($d) ? 'đã có người đặt' : null);
                if ($lyDo) {
                    $boQua[] = Carbon::parse($d['ngay'])->format('d/m/Y').' ('.$lyDo.')';
                }

                return $lyDo === null;
            });

            if ($conLai->isEmpty()) {
                throw new SanDaBiDatException('Tất cả các buổi của tháng '.$ky->format('m/Y').' đều đã có người đặt hoặc sân bảo trì.');
            }

            $don = DonDatSan::create([
                'ma_don_code' => $this->taoMaDon(),
                'ma_khach_hang' => $khachHang->ma_nguoi_dung,
                'ma_nhan_vien_tao' => $nhanVien?->ma_nguoi_dung,
                'ma_lich_co_dinh' => $maLichCoDinh,
                'ky_lich_co_dinh' => $ky->toDateString(),
                'loai_khach_ap_dung' => 'CO_DINH',
                'trang_thai' => 'GIU_CHO',
                'thoi_gian_het_han_giu_cho' => $hanGiuCho,
                'ghi_chu' => 'Lịch cố định tháng '.$ky->format('m/Y'),
            ]);

            foreach ($conLai as $d) {
                $chiTiet = ChiTietDatSan::create([
                    'ma_don_dat' => $don->ma_don_dat,
                    'ma_san' => $d['ma_san'],
                    'ngay_choi' => $d['ngay'],
                    'gio_bat_dau' => $d['gio_bat_dau'],
                    'gio_ket_thuc' => $d['gio_ket_thuc'],
                    'trang_thai' => 'GIU_CHO',
                ]);
                $this->tinhGia($chiTiet, $d);
            }

            $tienSan = round((float) ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)->sum('tien_san'), 2);
            $tienGiam = round($tienSan * $tyLeGiamThanhVien);
            $maKhuyenMai = null;

            if ($maCodeKhuyenMai !== null && trim($maCodeKhuyenMai) !== '') {
                $km = $this->khuyenMaiService->xemTruoc($maCodeKhuyenMai, $coSo->ma_co_so, 'CO_DINH', $tienSan);
                if ($km['tienGiam'] > $tienGiam) {
                    $this->khuyenMaiService->giuLuot($km['khuyenMai']);
                    $tienGiam = round($km['tienGiam'], 2);
                    $maKhuyenMai = $km['khuyenMai']->ma_khuyen_mai;
                }
            }

            $tienGiam = min($tienGiam, $tienSan);
            $don->update([
                'tien_san' => $tienSan,
                'tien_giam' => $tienGiam,
                'tong_thanh_toan' => round(max($tienSan - $tienGiam, 0), 2),
                'ma_khuyen_mai' => $maKhuyenMai,
            ]);

            return ['don' => $don->load('chiTietDatSans'), 'boQua' => $boQua];
        }, 3);
    }

    // =====================================================================
    // Kiểm tra sơ bộ
    // =====================================================================

    private function kiemTraKhachHang(NguoiDung $khachHang): void
    {
        if (! $khachHang->isCustomer()) {
            throw new DuLieuDatSanKhongHopLeException('Người đặt phải là tài khoản khách hàng.');
        }

        if (in_array($khachHang->trang_thai, ['LOCKED', 'DELETED'], true)) {
            throw new DuLieuDatSanKhongHopLeException('Tài khoản khách hàng đã bị khóa hoặc không còn tồn tại.');
        }
    }

    private function kiemTraKieuGiuCho(string $kieuGiuCho, ?NguoiDung $nhanVien): void
    {
        if (! in_array($kieuGiuCho, [self::GIU_CHO_15_PHUT, self::GIU_CHO_DEN_GIO_CHOI], true)) {
            throw new DuLieuDatSanKhongHopLeException('Kiểu giữ chỗ không hợp lệ.');
        }

        if ($kieuGiuCho === self::GIU_CHO_DEN_GIO_CHOI && $nhanVien === null) {
            throw new DuLieuDatSanKhongHopLeException('Chỉ nhân viên tại quầy mới được giữ chỗ đến giờ chơi.');
        }
    }

    /**
     * Kiểm tra định dạng, rồi gộp các khoảng chồng/liền kề trên cùng sân + ngày.
     *
     * @param  array<int, KhungGioDat>  $khungGios
     * @return Collection<int, array{ma_san: int, ngay: string, bat_dau: int, ket_thuc: int, gio_bat_dau: string, gio_ket_thuc: string}>
     */
    private function chuanHoaKhungGio(array $khungGios): Collection
    {
        if ($khungGios === []) {
            throw new DuLieuDatSanKhongHopLeException('Bạn chưa chọn khung giờ nào.');
        }

        $doan = collect($khungGios)->map(function ($k) {
            if (! $k instanceof KhungGioDat) {
                throw new DuLieuDatSanKhongHopLeException('Khung giờ đặt không hợp lệ.');
            }

            $ngay = Carbon::createFromFormat('!Y-m-d', $k->ngay);
            if ($ngay === false || $ngay->toDateString() !== $k->ngay) {
                throw new DuLieuDatSanKhongHopLeException("Ngày '{$k->ngay}' không hợp lệ.");
            }

            $batDau = $this->gioSangPhut($k->gioBatDau);
            $ketThuc = $this->gioSangPhut($k->gioKetThuc);

            if ($ketThuc <= $batDau) {
                throw new DuLieuDatSanKhongHopLeException('Giờ kết thúc phải sau giờ bắt đầu.');
            }

            return ['ma_san' => $k->maSan, 'ngay' => $k->ngay, 'bat_dau' => $batDau, 'ket_thuc' => $ketThuc];
        });

        return $doan->groupBy(fn (array $d) => $d['ma_san'].'|'.$d['ngay'])
            ->flatMap(function (Collection $nhom) {
                $gop = [];
                foreach ($nhom->sortBy('bat_dau')->values() as $d) {
                    $cuoi = count($gop) - 1;
                    if ($cuoi >= 0 && $d['bat_dau'] <= $gop[$cuoi]['ket_thuc']) {
                        $gop[$cuoi]['ket_thuc'] = max($gop[$cuoi]['ket_thuc'], $d['ket_thuc']);
                    } else {
                        $gop[] = $d;
                    }
                }

                return $gop;
            })
            ->map(fn (array $d) => $d + [
                'gio_bat_dau' => $this->phutSangGio($d['bat_dau']),
                'gio_ket_thuc' => $this->phutSangGio($d['ket_thuc']),
            ])
            ->sortBy([['ma_san', 'asc'], ['ngay', 'asc'], ['bat_dau', 'asc']])
            ->values();
    }

    /**
     * Mọi sân phải tồn tại, HOAT_DONG, cùng một cơ sở và cơ sở đang hoạt động.
     */
    private function kiemTraSanVaCoSo(Collection $doanDat, Collection $sans): CoSoSan
    {
        $maCoSo = null;

        foreach ($doanDat as $d) {
            $san = $sans->get($d['ma_san']);

            if (! $san) {
                throw new DuLieuDatSanKhongHopLeException('Sân được chọn không tồn tại.');
            }

            if ($san->trang_thai !== San::TRANG_THAI_HOAT_DONG) {
                throw new SanKhongSanSangException("{$san->ten_san} hiện không nhận đặt (đang tạm khóa hoặc ngừng hoạt động).");
            }

            if ($maCoSo !== null && (int) $san->ma_co_so !== $maCoSo) {
                throw new DuLieuDatSanKhongHopLeException('Một đơn chỉ được đặt các sân trong cùng một cơ sở.');
            }

            $maCoSo = (int) $san->ma_co_so;
        }

        $coSo = $sans->get($doanDat->first()['ma_san'])->coSo;

        if (! $coSo || ! $coSo->dang_hoat_dong) {
            throw new SanKhongSanSangException('Cơ sở này hiện đang tạm ngừng nhận đặt sân.');
        }

        return $coSo;
    }

    /**
     * Ngày trong [hôm nay, hôm nay + 30]; giờ nằm trong giờ mở cửa; không đặt giờ đã qua.
     */
    private function kiemTraNgayGio(Collection $doanDat, CoSoSan $coSo): void
    {
        $homNay = now()->toDateString();
        $ngayToiDa = now()->addDays(self::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();
        $moCua = $this->gioSangPhut($coSo->gio_mo_cua);
        $dongCua = $this->gioSangPhut($coSo->gio_dong_cua);

        foreach ($doanDat as $d) {
            if ($d['ngay'] < $homNay) {
                throw new DuLieuDatSanKhongHopLeException('Không thể đặt sân cho ngày đã qua.');
            }

            if ($d['ngay'] > $ngayToiDa) {
                throw new DuLieuDatSanKhongHopLeException('Chỉ được đặt trước tối đa '.self::SO_NGAY_DAT_TRUOC_TOI_DA.' ngày.');
            }

            if ($d['bat_dau'] < $moCua || $d['ket_thuc'] > $dongCua) {
                throw new SanKhongSanSangException(sprintf(
                    'Cơ sở chỉ mở cửa từ %s đến %s.',
                    $this->phutSangGio($moCua, false),
                    $this->phutSangGio($dongCua, false),
                ));
            }

            if (Carbon::parse($d['ngay'].' '.$d['gio_bat_dau'])->lte(now())) {
                throw new DuLieuDatSanKhongHopLeException("Giờ bắt đầu {$this->phutSangGio($d['bat_dau'], false)} hôm nay đã qua.");
            }
        }
    }

    /**
     * THANH_VIEN khi (đã chốt 2026-12-02):
     *   - khách có gói thành viên HOAT_DONG của ĐÚNG cơ sở này, phủ mọi ngày chơi của đơn, và
     *   - giờ chơi sớm nhất cách hiện tại ít nhất so_gio_dat_truoc_toi_thieu giờ (mặc định 8).
     * Không thỏa thì tính giá VANG_LAI (không báo lỗi). CO_DINH dành cho lịch cố định.
     */
    private function xacDinhLoaiKhach(NguoiDung $khachHang, Collection $doanDat, CoSoSan $coSo): string
    {
        $dangKy = app(ThanhVienService::class)->goiHieuLuc($khachHang, $coSo->ma_co_so, $doanDat->min('ngay'), $doanDat->max('ngay'));

        if (! $dangKy) {
            return 'VANG_LAI';
        }

        $soGio = (int) $dangKy->goiThanhVien->so_gio_dat_truoc_toi_thieu;
        $duSom = $this->gioBatDauSomNhat($doanDat)->gte(now()->addHours($soGio));

        return $duSom ? 'THANH_VIEN' : 'VANG_LAI';
    }

    private function gioBatDauSomNhat(Collection $doanDat): Carbon
    {
        $som = $doanDat->sortBy([['ngay', 'asc'], ['bat_dau', 'asc']])->first();

        return Carbon::parse($som['ngay'].' '.$som['gio_bat_dau']);
    }

    // =====================================================================
    // Kiểm tra trong transaction (đã khóa)
    // =====================================================================

    private function kiemTraLichKhoa(array $d): void
    {
        if ($this->coLichKhoa($d)) {
            throw new SanBiKhoaException(sprintf(
                'Sân đang bị khóa (bảo trì/sự kiện) trong khoảng %s–%s ngày %s.',
                $this->phutSangGio($d['bat_dau'], false),
                $this->phutSangGio($d['ket_thuc'], false),
                Carbon::parse($d['ngay'])->format('d/m/Y'),
            ));
        }
    }

    private function coLichKhoa(array $d): bool
    {
        return DB::table('lich_khoa_san')
            ->where('ma_san', $d['ma_san'])
            ->whereDate('ngay', $d['ngay'])
            ->where(function ($q) use ($d) {
                $q->whereNull('gio_bat_dau')
                    ->orWhere(function ($q2) use ($d) {
                        $q2->where('gio_bat_dau', '<', $d['gio_ket_thuc'])
                            ->where('gio_ket_thuc', '>', $d['gio_bat_dau']);
                    });
            })
            ->exists();
    }

    /**
     * Trùng giờ: new_start < old_end AND new_end > old_start (liền kề thì không trùng).
     * Giữ chỗ GIU_CHO đã quá hạn (cron chưa kịp dọn) được coi là đã trả sân.
     */
    private function kiemTraTrungGio(array $d): void
    {
        if ($this->biTrungGio($d)) {
            throw new SanDaBiDatException(sprintf(
                'Khung giờ %s–%s ngày %s đã có người đặt. Vui lòng chọn giờ khác.',
                $this->phutSangGio($d['bat_dau'], false),
                $this->phutSangGio($d['ket_thuc'], false),
                Carbon::parse($d['ngay'])->format('d/m/Y'),
            ));
        }
    }

    private function biTrungGio(array $d): bool
    {
        return DB::table('chi_tiet_dat_san as ct')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'ct.ma_don_dat')
            ->where('ct.ma_san', $d['ma_san'])
            ->whereDate('ct.ngay_choi', $d['ngay'])
            ->whereIn('ct.trang_thai', self::TRANG_THAI_CHIEM_SAN)
            ->where('ct.gio_bat_dau', '<', $d['gio_ket_thuc'])
            ->where('ct.gio_ket_thuc', '>', $d['gio_bat_dau'])
            ->where(function ($q) {
                $q->where('ct.trang_thai', '<>', 'GIU_CHO')
                    ->orWhere('d.thoi_gian_het_han_giu_cho', '>', now());
            })
            ->lockForUpdate() // đọc bản mới nhất đã commit, không dùng snapshot cũ
            ->exists();
    }

    /**
     * Gọi stored procedure tính giá. Lỗi 1644 (SIGNAL 45000) = bảng giá không phủ đủ giờ.
     */
    private function tinhGia(ChiTietDatSan $chiTiet, array $d): void
    {
        try {
            DB::statement('CALL sp_tinh_gia_chi_tiet_dat_san(?)', [$chiTiet->ma_chi_tiet]);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1644) {
                throw new BangGiaKhongPhuException(sprintf(
                    'Chưa có bảng giá cho khoảng %s–%s ngày %s, vui lòng liên hệ sân.',
                    $this->phutSangGio($d['bat_dau'], false),
                    $this->phutSangGio($d['ket_thuc'], false),
                    Carbon::parse($d['ngay'])->format('d/m/Y'),
                ), 0, $e);
            }

            throw $e;
        }
    }

    // =====================================================================
    // Tiện ích
    // =====================================================================

    private function taoMaDon(): string
    {
        return 'DS'.now()->format('ymd').strtoupper(Str::random(6));
    }

    /**
     * "HH:MM" hoặc "HH:MM:SS" -> số phút trong ngày; bắt buộc tròn 00/30 phút, giây = 0.
     */
    private function gioSangPhut(string $gio): int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($gio), $m)) {
            throw new DuLieuDatSanKhongHopLeException("Giờ '{$gio}' không đúng định dạng HH:MM.");
        }

        [$h, $p, $g] = [(int) $m[1], (int) $m[2], (int) ($m[3] ?? 0)];

        if ($h > 24 || $p > 59 || $g !== 0 || $p % 30 !== 0 || ($h === 24 && $p !== 0)) {
            throw new DuLieuDatSanKhongHopLeException("Giờ '{$gio}' phải tròn 00 hoặc 30 phút.");
        }

        return $h * 60 + $p;
    }

    private function phutSangGio(int $phut, bool $coGiay = true): string
    {
        $chuoi = sprintf('%02d:%02d', intdiv($phut, 60), $phut % 60);

        return $coGiay ? $chuoi.':00' : $chuoi;
    }
}
