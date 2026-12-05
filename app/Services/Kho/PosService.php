<?php

namespace App\Services\Kho;

use App\Exceptions\DatSan\ChuaMoCaException;
use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\BienDongKho;
use App\Models\ChiTietBanHang;
use App\Models\CoSoSan;
use App\Models\DonBanHang;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\SanPham;
use App\Models\ThanhToan;
use App\Services\ChamSoc\TichDiemService;
use App\Services\DatSan\XacNhanThanhToanService;
use App\Services\NhatKyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bán hàng POS (2 chế độ):
 *   1. Bán lẻ thanh toán ngay (TIEN_MAT / CHUYEN_KHOAN), trừ kho ngay.
 *   2. Gộp vào hóa đơn sân đang mở (GIU_CHO còn hạn / DA_XAC_NHAN / DA_NHAN_SAN) để chốt cuối buổi.
 * Hỗ trợ: gỡ hàng chưa thanh toán khỏi đơn sân (nhập lại kho) và đổi hàng ngang/cao giá cho đơn POS lẻ.
 */
class PosService
{
    public function __construct(private CaThuNganService $caThuNganService) {}

    /**
     * Bán lẻ thanh toán ngay, trừ kho tức thì.
     *
     * @param  array<int|string, int|string|null>  $soLuongTheoSanPham  [ma_san_pham => so_luong]
     */
    public function banLe(
        CoSoSan $coSo,
        array $soLuongTheoSanPham,
        string $phuongThuc,
        NguoiDung $nhanVien,
        ?NguoiDung $khachHang = null,
        ?string $maGiaoDich = null,
        ?string $ghiChu = null,
    ): DonBanHang {
        if (! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền bán hàng tại cơ sở này.');
        }

        if (! in_array($phuongThuc, [XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN], true)) {
            throw new DuLieuDatSanKhongHopLeException('Phương thức thanh toán không hợp lệ.');
        }

        $cacMuc = $this->chuanHoaGioHang($soLuongTheoSanPham);
        $ca = $phuongThuc === XacNhanThanhToanService::TIEN_MAT
            ? $this->caThuNganService->caChoGiaoDich($nhanVien, (int) $coSo->ma_co_so, $phuongThuc)
            : null;

        $donBan = DB::transaction(function () use ($coSo, $cacMuc, $phuongThuc, $nhanVien, $khachHang, $ca, $maGiaoDich, $ghiChu) {
            $donBan = DonBanHang::create([
                'ma_don_code' => 'POS'.now()->format('ymd').strtoupper(Str::random(5)),
                'ma_co_so' => $coSo->ma_co_so,
                'ma_khach_hang' => $khachHang?->ma_nguoi_dung,
                'ma_nhan_vien' => $nhanVien->ma_nguoi_dung,
                'ma_ca' => $ca?->ma_ca,
                'loai_ban' => DonBanHang::LOAI_BAN_LE,
                'tong_tien' => 0,
                'trang_thai' => 'DA_THANH_TOAN',
                'ghi_chu' => $ghiChu ? mb_substr(trim($ghiChu), 0, 500) : null,
            ]);

            $tongTien = $this->truKhoVaTaoChiTiet($donBan, $coSo, $cacMuc, $nhanVien);
            $donBan->update(['tong_tien' => $tongTien]);

            if ($tongTien > 0) {
                ThanhToan::create([
                    'ma_don_ban' => $donBan->ma_don_ban,
                    'phuong_thuc' => $phuongThuc,
                    'so_tien' => $tongTien,
                    'trang_thai' => 'DA_THANH_TOAN',
                    'ma_giao_dich' => $maGiaoDich,
                    'ma_nguoi_xac_nhan' => $nhanVien->ma_nguoi_dung,
                    'ma_ca' => $ca?->ma_ca,
                    'thoi_gian_thanh_toan' => now(),
                ]);
            }

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::POS_BAN_LE,
                doiTuongLoai: 'don_ban_hang',
                doiTuongId: (int) $donBan->ma_don_ban,
                moTa: sprintf('Bán lẻ POS %s tổng %s đ (%s).', $donBan->ma_don_code, number_format($tongTien, 0, ',', '.'), $phuongThuc === 'TIEN_MAT' ? 'tiền mặt' : 'chuyển khoản'),
                nguoiThucHien: $nhanVien,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuMoi: ['ma_don_code' => $donBan->ma_don_code, 'tong_tien' => $tongTien, 'phuong_thuc' => $phuongThuc],
            );

            return $donBan->load('chiTiets');
        });

        if ($donBan->ma_khach_hang) {
            app(TichDiemService::class)->tichDiemTuPos($donBan);
        }

        return $donBan;
    }

    /**
     * Gộp hàng bán vào hóa đơn sân đang mở để chốt thu phần còn thiếu cuối buổi.
     *
     * @param  array<int|string, int|string|null>  $soLuongTheoSanPham
     */
    public function gopVaoDonSan(DonDatSan $donSan, array $soLuongTheoSanPham, NguoiDung $nhanVien, ?string $ghiChu = null): DonBanHang
    {
        $coSo = $donSan->coSo();
        if (! $coSo || ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền gộp hàng vào đơn sân của cơ sở này.');
        }

        $cacMuc = $this->chuanHoaGioHang($soLuongTheoSanPham);

        return DB::transaction(function () use ($donSan, $coSo, $cacMuc, $nhanVien, $ghiChu) {
            /** @var DonDatSan $donKhoa */
            $donKhoa = DonDatSan::query()->whereKey($donSan->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($donKhoa->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'], true) || $donKhoa->daQuaHanGiuCho()) {
                throw new DuLieuDatSanKhongHopLeException('Chỉ gộp hàng POS được vào đơn sân đang mở / đang chơi.');
            }

            $donBan = DonBanHang::create([
                'ma_don_code' => 'GOP'.now()->format('ymd').strtoupper(Str::random(5)),
                'ma_co_so' => $coSo->ma_co_so,
                'ma_khach_hang' => $donKhoa->ma_khach_hang,
                'ma_don_dat' => $donKhoa->ma_don_dat,
                'ma_nhan_vien' => $nhanVien->ma_nguoi_dung,
                'loai_ban' => DonBanHang::LOAI_GOP_DON_SAN,
                'tong_tien' => 0,
                'trang_thai' => 'CHO_CHOT_SAN',
                'ghi_chu' => $ghiChu ? mb_substr(trim($ghiChu), 0, 500) : null,
            ]);

            $tongTien = $this->truKhoVaTaoChiTiet($donBan, $coSo, $cacMuc, $nhanVien);
            $donBan->update(['tong_tien' => $tongTien]);
            $this->dongBoTienHangDonSan($donKhoa);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::POS_GOP_SAN,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $donKhoa->ma_don_dat,
                moTa: sprintf('Gộp đơn POS %s (%s đ) vào đơn sân %s.', $donBan->ma_don_code, number_format($tongTien, 0, ',', '.'), $donKhoa->ma_don_code),
                nguoiThucHien: $nhanVien,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuMoi: ['ma_don_ban' => $donBan->ma_don_ban, 'tong_tien' => $tongTien],
            );

            return $donBan->load('chiTiets');
        });
    }

    /** Gỡ một dòng hàng chưa thanh toán khỏi đơn sân đang mở và nhập trả lại kho. */
    public function goHangKhoiDonSan(DonDatSan $donSan, ChiTietBanHang $chiTiet, NguoiDung $nhanVien): void
    {
        $coSo = $donSan->coSo();
        if (! $coSo || ! $nhanVien->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền gỡ hàng của cơ sở này.');
        }

        DB::transaction(function () use ($donSan, $chiTiet, $coSo, $nhanVien) {
            /** @var DonDatSan $donKhoa */
            $donKhoa = DonDatSan::query()->whereKey($donSan->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($donKhoa->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN'], true) || $donKhoa->daQuaHanGiuCho()) {
                throw new DuLieuDatSanKhongHopLeException('Chỉ gỡ hàng được khi đơn sân chưa hoàn thành / hủy.');
            }

            /** @var ChiTietBanHang $ct */
            $ct = ChiTietBanHang::with('donBanHang')->whereKey($chiTiet->getKey())->lockForUpdate()->firstOrFail();
            if (! $ct->donBanHang || (int) $ct->donBanHang->ma_don_dat !== (int) $donKhoa->ma_don_dat || $ct->da_go) {
                throw new DuLieuDatSanKhongHopLeException('Dòng hàng không hợp lệ hoặc đã được gỡ trước đó.');
            }

            /** @var SanPham $sp */
            $sp = SanPham::query()->whereKey($ct->ma_san_pham)->lockForUpdate()->firstOrFail();
            $tonTruoc = (int) $sp->ton_kho;
            $tonSau = $tonTruoc + (int) $ct->so_luong;
            $sp->update(['ton_kho' => $tonSau]);

            $ct->update(['da_go' => true]);

            $tongDonBan = round((float) ChiTietBanHang::where('ma_don_ban', $ct->ma_don_ban)->where('da_go', false)->sum('thanh_tien'), 2);
            $ct->donBanHang->update([
                'tong_tien' => $tongDonBan,
                'trang_thai' => $tongDonBan <= 0 ? 'DA_HUY' : 'CHO_CHOT_SAN',
            ]);

            BienDongKho::create([
                'ma_co_so' => $coSo->ma_co_so,
                'ma_san_pham' => $sp->ma_san_pham,
                'loai' => 'GO_HANG',
                'so_luong_thay_doi' => (int) $ct->so_luong,
                'ton_truoc' => $tonTruoc,
                'ton_sau' => $tonSau,
                'tham_chieu_loai' => 'don_dat_san',
                'tham_chieu_id' => $donKhoa->ma_don_dat,
                'ghi_chu' => 'Gỡ hàng khỏi đơn sân '.$donKhoa->ma_don_code,
                'ma_nguoi_thuc_hien' => $nhanVien->ma_nguoi_dung,
            ]);

            $this->dongBoTienHangDonSan($donKhoa);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::POS_GO_HANG,
                doiTuongLoai: 'don_dat_san',
                doiTuongId: (int) $donKhoa->ma_don_dat,
                moTa: sprintf('Gỡ %d %s "%s" (%s đ) khỏi đơn sân %s.', $ct->so_luong, $ct->don_vi, $ct->ten_san_pham, number_format((float) $ct->thanh_tien, 0, ',', '.'), $donKhoa->ma_don_code),
                nguoiThucHien: $nhanVien,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuCu: ['ma_ct_ban' => $ct->ma_ct_ban, 'thanh_tien' => (float) $ct->thanh_tien],
            );
        });
    }

    /**
     * Đơn sân đã HỦY / HẾT HẠN mà còn hàng POS gộp chưa chốt (CHO_CHOT_SAN): nhập trả kho các dòng
     * chưa gỡ và hủy đơn bán. Gọi sau khi hủy đơn / giải phóng giữ chỗ; tự tìm mọi đơn còn sót nên an toàn khi gọi lặp.
     *
     * @param  array<int, int>|null  $maDonDats  giới hạn trong các đơn này (null = quét tất cả)
     * @return int số đơn bán đã hủy
     */
    public function traKhoHangGopCuaDonDaKetThuc(?array $maDonDats = null, ?NguoiDung $nguoi = null): int
    {
        $query = DonBanHang::query()
            ->where('trang_thai', 'CHO_CHOT_SAN')
            ->whereHas('donDatSan', fn ($q) => $q->whereIn('trang_thai', ['DA_HUY', 'HET_HAN']));
        if ($maDonDats !== null) {
            $query->whereIn('ma_don_dat', $maDonDats);
        }

        $soDon = 0;
        foreach ($query->pluck('ma_don_ban') as $maDonBan) {
            DB::transaction(function () use ($maDonBan, $nguoi, &$soDon) {
                /** @var DonBanHang|null $donBan */
                $donBan = DonBanHang::query()->whereKey($maDonBan)->lockForUpdate()->first();
                if (! $donBan || $donBan->trang_thai !== 'CHO_CHOT_SAN') {
                    return;
                }

                foreach (ChiTietBanHang::where('ma_don_ban', $maDonBan)->where('da_go', false)->lockForUpdate()->get() as $ct) {
                    /** @var SanPham $sp */
                    $sp = SanPham::query()->whereKey($ct->ma_san_pham)->lockForUpdate()->firstOrFail();
                    $tonTruoc = (int) $sp->ton_kho;
                    $tonSau = $tonTruoc + (int) $ct->so_luong;
                    $sp->update(['ton_kho' => $tonSau]);
                    $ct->update(['da_go' => true]);

                    BienDongKho::create([
                        'ma_co_so' => $donBan->ma_co_so,
                        'ma_san_pham' => $sp->ma_san_pham,
                        'loai' => 'GO_HANG',
                        'so_luong_thay_doi' => (int) $ct->so_luong,
                        'ton_truoc' => $tonTruoc,
                        'ton_sau' => $tonSau,
                        'tham_chieu_loai' => 'don_dat_san',
                        'tham_chieu_id' => $donBan->ma_don_dat,
                        'ghi_chu' => 'Trả kho do đơn sân bị hủy / hết hạn ('.$donBan->ma_don_code.')',
                        'ma_nguoi_thuc_hien' => $nguoi?->ma_nguoi_dung,
                    ]);
                }

                $donBan->update(['trang_thai' => 'DA_HUY']);

                app(NhatKyService::class)->ghi(
                    hanhDong: NhatKyKiemToan::POS_GO_HANG,
                    doiTuongLoai: 'don_dat_san',
                    doiTuongId: (int) $donBan->ma_don_dat,
                    moTa: sprintf('Đơn sân đã hủy / hết hạn: trả kho toàn bộ hàng gộp của đơn %s.', $donBan->ma_don_code),
                    nguoiThucHien: $nguoi,
                    maCoSo: (int) $donBan->ma_co_so,
                    duLieuCu: ['ma_don_ban' => $donBan->ma_don_ban, 'tong_tien' => (float) $donBan->tong_tien],
                );
                $soDon++;
            });
        }

        return $soDon;
    }

    /**
     * Đổi hàng ngang hoặc cao giá cho đơn POS bán lẻ (chỉ thu phần chênh lệch, không hoàn tiền nếu rẻ hơn).
     *
     * @return array{donBan: DonBanHang, chenhLech: float}
     */
    public function doiHangBanLe(
        DonBanHang $donBan,
        ChiTietBanHang $chiTietCu,
        SanPham $sanPhamMoi,
        int $soLuongMoi,
        string $phuongThuc,
        NguoiDung $nhanVien,
        ?string $maGiaoDich = null,
    ): array {
        $donBan->loadMissing('coSo');
        if (! $donBan->coSo || ! $nhanVien->coQuyenTrenCoSo($donBan->coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền đổi hàng của cơ sở này.');
        }

        if ($donBan->loai_ban !== DonBanHang::LOAI_BAN_LE || $donBan->trang_thai !== 'DA_THANH_TOAN') {
            throw new DuLieuDatSanKhongHopLeException('Chỉ hỗ trợ đổi hàng cho đơn POS bán lẻ đã thanh toán.');
        }

        if ((int) $sanPhamMoi->ma_co_so !== (int) $donBan->ma_co_so || ! $sanPhamMoi->dang_hoat_dong) {
            throw new DuLieuDatSanKhongHopLeException('Sản phẩm đổi mới không thuộc cơ sở này hoặc đã ngừng bán.');
        }

        if ($soLuongMoi <= 0) {
            throw new DuLieuDatSanKhongHopLeException('Số lượng sản phẩm đổi phải lớn hơn 0.');
        }

        if (! in_array($phuongThuc, [XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN], true)) {
            throw new DuLieuDatSanKhongHopLeException('Phương thức thanh toán chênh lệch không hợp lệ.');
        }

        $ca = $phuongThuc === XacNhanThanhToanService::TIEN_MAT
            ? $this->caThuNganService->caDangMo($nhanVien, (int) $donBan->ma_co_so)
            : null;

        return DB::transaction(function () use ($donBan, $chiTietCu, $sanPhamMoi, $soLuongMoi, $phuongThuc, $nhanVien, $ca, $maGiaoDich) {
            /** @var ChiTietBanHang $ctCu */
            $ctCu = ChiTietBanHang::query()->whereKey($chiTietCu->getKey())->lockForUpdate()->firstOrFail();
            if ((int) $ctCu->ma_don_ban !== (int) $donBan->ma_don_ban || $ctCu->da_go) {
                throw new DuLieuDatSanKhongHopLeException('Dòng hàng không thuộc đơn này hoặc đã được đổi trước đó.');
            }

            // Khóa 2 sản phẩm theo thứ tự ID tăng dần để tránh deadlock
            $ids = collect([(int) $ctCu->ma_san_pham, (int) $sanPhamMoi->ma_san_pham])->unique()->sort()->values();
            $sps = SanPham::query()->whereIn('ma_san_pham', $ids)->orderBy('ma_san_pham')->lockForUpdate()->get()->keyBy('ma_san_pham');

            /** @var SanPham $spCu */
            $spCu = $sps->get((int) $ctCu->ma_san_pham);
            /** @var SanPham $spMoi */
            $spMoi = $sps->get((int) $sanPhamMoi->ma_san_pham);

            $tienCu = round((float) $ctCu->thanh_tien, 2);
            $tienMoi = round((float) $spMoi->gia_ban * $soLuongMoi, 2);
            if ($tienMoi < $tienCu) {
                throw new DuLieuDatSanKhongHopLeException(sprintf(
                    'Chỉ hỗ trợ đổi hàng ngang hoặc cao giá hơn (hàng cũ %s đ, hàng mới %s đ).',
                    number_format($tienCu, 0, ',', '.'),
                    number_format($tienMoi, 0, ',', '.'),
                ));
            }

            // Cộng trả kho hàng cũ trước (nếu đổi cùng sản phẩm thì tồn tăng trước khi trừ)
            $tonCuTruoc = (int) $spCu->ton_kho;
            $spCu->ton_kho = $tonCuTruoc + (int) $ctCu->so_luong;
            $spCu->save();

            BienDongKho::create([
                'ma_co_so' => $donBan->ma_co_so,
                'ma_san_pham' => $spCu->ma_san_pham,
                'loai' => 'DOI_TRA',
                'so_luong_thay_doi' => (int) $ctCu->so_luong,
                'ton_truoc' => $tonCuTruoc,
                'ton_sau' => (int) $spCu->ton_kho,
                'tham_chieu_loai' => 'don_ban_hang',
                'tham_chieu_id' => $donBan->ma_don_ban,
                'ghi_chu' => 'Đổi hàng trả lại đơn '.$donBan->ma_don_code,
                'ma_nguoi_thuc_hien' => $nhanVien->ma_nguoi_dung,
            ]);

            // Trừ kho hàng mới
            $spMoi->refresh();
            if ((int) $spMoi->ton_kho < $soLuongMoi) {
                throw new DuLieuDatSanKhongHopLeException("Sản phẩm \"{$spMoi->ten_san_pham}\" không đủ tồn kho (còn {$spMoi->ton_kho}).");
            }

            $tonMoiTruoc = (int) $spMoi->ton_kho;
            $spMoi->update(['ton_kho' => $tonMoiTruoc - $soLuongMoi]);

            BienDongKho::create([
                'ma_co_so' => $donBan->ma_co_so,
                'ma_san_pham' => $spMoi->ma_san_pham,
                'loai' => 'DOI_MOI',
                'so_luong_thay_doi' => -$soLuongMoi,
                'ton_truoc' => $tonMoiTruoc,
                'ton_sau' => $tonMoiTruoc - $soLuongMoi,
                'tham_chieu_loai' => 'don_ban_hang',
                'tham_chieu_id' => $donBan->ma_don_ban,
                'ghi_chu' => 'Xuất hàng đổi mới đơn '.$donBan->ma_don_code,
                'ma_nguoi_thuc_hien' => $nhanVien->ma_nguoi_dung,
            ]);

            $ctCu->update(['da_go' => true]);
            ChiTietBanHang::create([
                'ma_don_ban' => $donBan->ma_don_ban,
                'ma_san_pham' => $spMoi->ma_san_pham,
                'ten_san_pham' => $spMoi->ten_san_pham,
                'don_vi' => $spMoi->don_vi,
                'so_luong' => $soLuongMoi,
                'don_gia_ban' => $spMoi->gia_ban,
                'gia_von_luc_ban' => $spMoi->gia_von,
                'thanh_tien' => $tienMoi,
                'da_go' => false,
            ]);

            $chenhLech = round($tienMoi - $tienCu, 2);
            if ($chenhLech > 0 && $phuongThuc === XacNhanThanhToanService::TIEN_MAT && $ca === null) {
                throw new ChuaMoCaException('Bạn chưa mở ca tiền mặt tại cơ sở này. Hãy mở ca trước khi thu tiền chênh lệch bằng tiền mặt, hoặc chọn chuyển khoản.');
            }
            $tongMoi = round((float) ChiTietBanHang::where('ma_don_ban', $donBan->ma_don_ban)->where('da_go', false)->sum('thanh_tien'), 2);
            $donBan->update(['tong_tien' => $tongMoi]);

            if ($chenhLech > 0) {
                ThanhToan::create([
                    'ma_don_ban' => $donBan->ma_don_ban,
                    'phuong_thuc' => $phuongThuc,
                    'so_tien' => $chenhLech,
                    'trang_thai' => 'DA_THANH_TOAN',
                    'ma_giao_dich' => $maGiaoDich,
                    'ma_nguoi_xac_nhan' => $nhanVien->ma_nguoi_dung,
                    'ma_ca' => $ca?->ma_ca,
                    'thoi_gian_thanh_toan' => now(),
                ]);
            }

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::POS_DOI_HANG,
                doiTuongLoai: 'don_ban_hang',
                doiTuongId: (int) $donBan->ma_don_ban,
                moTa: sprintf('Đổi hàng đơn %s: "%s" → "%s" (x%d). Thu chênh lệch: %s đ.', $donBan->ma_don_code, $ctCu->ten_san_pham, $spMoi->ten_san_pham, $soLuongMoi, number_format($chenhLech, 0, ',', '.')),
                nguoiThucHien: $nhanVien,
                maCoSo: (int) $donBan->ma_co_so,
                duLieuCu: ['san_pham' => $ctCu->ten_san_pham, 'thanh_tien' => $tienCu],
                duLieuMoi: ['san_pham' => $spMoi->ten_san_pham, 'thanh_tien' => $tienMoi, 'chenh_lech' => $chenhLech],
            );

            return ['donBan' => $donBan->fresh('chiTiets'), 'chenhLech' => $chenhLech];
        });
    }

    /** @return array<int, int> */
    private function chuanHoaGioHang(array $soLuongTheoSanPham): array
    {
        $cacMuc = [];
        foreach ($soLuongTheoSanPham as $maSp => $sl) {
            $soLuong = (int) $sl;
            if ($soLuong > 0) {
                $cacMuc[(int) $maSp] = $soLuong;
            }
        }
        ksort($cacMuc);

        if ($cacMuc === []) {
            throw new DuLieuDatSanKhongHopLeException('Vui lòng chọn ít nhất một sản phẩm với số lượng > 0.');
        }

        return $cacMuc;
    }

    /** @param array<int, int> $cacMuc */
    private function truKhoVaTaoChiTiet(DonBanHang $donBan, CoSoSan $coSo, array $cacMuc, NguoiDung $nhanVien): float
    {
        $tongTien = 0.0;
        foreach ($cacMuc as $maSp => $soLuong) {
            /** @var SanPham|null $sp */
            $sp = SanPham::query()->whereKey($maSp)->lockForUpdate()->first();
            if (! $sp || (int) $sp->ma_co_so !== (int) $coSo->ma_co_so || ! $sp->dang_hoat_dong) {
                throw new DuLieuDatSanKhongHopLeException('Có sản phẩm không tồn tại, đã ngừng bán hoặc không thuộc cơ sở này.');
            }

            if ((int) $sp->ton_kho < $soLuong) {
                throw new DuLieuDatSanKhongHopLeException("Sản phẩm \"{$sp->ten_san_pham}\" không đủ tồn kho (còn {$sp->ton_kho} {$sp->don_vi}).");
            }

            $tonTruoc = (int) $sp->ton_kho;
            $tonSau = $tonTruoc - $soLuong;
            $sp->update(['ton_kho' => $tonSau]);

            $thanhTien = round((float) $sp->gia_ban * $soLuong, 2);
            ChiTietBanHang::create([
                'ma_don_ban' => $donBan->ma_don_ban,
                'ma_san_pham' => $sp->ma_san_pham,
                'ten_san_pham' => $sp->ten_san_pham,
                'don_vi' => $sp->don_vi,
                'so_luong' => $soLuong,
                'don_gia_ban' => $sp->gia_ban,
                'gia_von_luc_ban' => $sp->gia_von,
                'thanh_tien' => $thanhTien,
                'da_go' => false,
            ]);

            BienDongKho::create([
                'ma_co_so' => $coSo->ma_co_so,
                'ma_san_pham' => $sp->ma_san_pham,
                'loai' => 'BAN',
                'so_luong_thay_doi' => -$soLuong,
                'ton_truoc' => $tonTruoc,
                'ton_sau' => $tonSau,
                'tham_chieu_loai' => 'don_ban_hang',
                'tham_chieu_id' => $donBan->ma_don_ban,
                'ghi_chu' => 'Bán hàng '.$donBan->ma_don_code,
                'ma_nguoi_thuc_hien' => $nhanVien->ma_nguoi_dung,
            ]);

            $tongTien = round($tongTien + $thanhTien, 2);
        }

        return $tongTien;
    }

    private function dongBoTienHangDonSan(DonDatSan $donSan): void
    {
        $tienHang = round((float) ChiTietBanHang::query()
            ->join('don_ban_hang as dbh', 'dbh.ma_don_ban', '=', 'chi_tiet_ban_hang.ma_don_ban')
            ->where('dbh.ma_don_dat', $donSan->ma_don_dat)
            ->where('chi_tiet_ban_hang.da_go', false)
            ->sum('chi_tiet_ban_hang.thanh_tien'), 2);

        $donSan->update([
            'tien_hang' => $tienHang,
            'tong_thanh_toan' => round($donSan->tienSanSauGiam() + (float) $donSan->tien_dich_vu + $tienHang, 2),
        ]);
    }
}
