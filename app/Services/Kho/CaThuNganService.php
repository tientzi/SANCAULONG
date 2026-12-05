<?php

namespace App\Services\Kho;

use App\Exceptions\DatSan\ChuaMoCaException;
use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\CaThuNgan;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Services\NhatKyService;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý Ca tiền mặt (cash_shifts).
 *
 * Công thức tiền mặt kỳ vọng cuối ca (theo nghiệp vụ.md, loại trừ chuyển khoản):
 *   Tiền đầu ca + Thu TM đặt sân + Thu TM POS & Gói TV - Hoàn TM - Nhập hàng TM
 */
class CaThuNganService
{
    /** Ca đang mở của nhân viên tại một cơ sở (null nếu chưa mở). */
    public function caDangMo(NguoiDung $nguoi, int $maCoSo): ?CaThuNgan
    {
        return CaThuNgan::query()
            ->where('ma_nhan_vien', $nguoi->ma_nguoi_dung)
            ->where('ma_co_so', $maCoSo)
            ->where('trang_thai', CaThuNgan::DANG_MO)
            ->latest('ma_ca')
            ->first();
    }

    /**
     * Ca dùng để gắn một khoản thu / chi:
     *   - TIỀN MẶT: bắt buộc nhân viên đang mở ca tại cơ sở, nếu không sẽ báo lỗi (tiền mặt phải thuộc một ca để chốt két).
     *   - Chuyển khoản: gắn ca đang mở nếu có (chỉ để tham khảo), không bắt buộc.
     *
     * @throws ChuaMoCaException
     */
    public function caChoGiaoDich(NguoiDung $nguoi, int $maCoSo, string $phuongThuc): ?CaThuNgan
    {
        $ca = $this->caDangMo($nguoi, $maCoSo);

        if ($ca === null && $phuongThuc === 'TIEN_MAT') {
            throw new ChuaMoCaException('Bạn chưa mở ca tiền mặt tại cơ sở này. Hãy mở ca (mục Ca tiền mặt) trước khi thu / chi tiền mặt, hoặc chọn chuyển khoản.');
        }

        return $ca;
    }

    public function moCa(CoSoSan $coSo, NguoiDung $nguoi, float $tienDauCa, ?string $ghiChu = null): CaThuNgan
    {
        if (! $nguoi->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền mở ca tại cơ sở này.');
        }

        $tienDauCa = round($tienDauCa, 2);
        if ($tienDauCa < 0) {
            throw new DuLieuDatSanKhongHopLeException('Tiền đầu ca không được âm.');
        }

        return DB::transaction(function () use ($coSo, $nguoi, $tienDauCa, $ghiChu) {
            $daMo = CaThuNgan::query()
                ->where('ma_nhan_vien', $nguoi->ma_nguoi_dung)
                ->where('ma_co_so', $coSo->ma_co_so)
                ->where('trang_thai', CaThuNgan::DANG_MO)
                ->lockForUpdate()
                ->exists();

            if ($daMo) {
                throw new DuLieuDatSanKhongHopLeException('Bạn đang có một ca tiền mặt chưa đóng tại cơ sở này.');
            }

            $ca = CaThuNgan::create([
                'ma_co_so' => $coSo->ma_co_so,
                'ma_nhan_vien' => $nguoi->ma_nguoi_dung,
                'mo_luc' => now(),
                'tien_dau_ca' => $tienDauCa,
                'ghi_chu' => $ghiChu ? mb_substr(trim($ghiChu), 0, 500) : null,
                'trang_thai' => CaThuNgan::DANG_MO,
            ]);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::CA_MO,
                doiTuongLoai: 'ca_thu_ngan',
                doiTuongId: (int) $ca->ma_ca,
                moTa: sprintf('Mở ca tiền mặt #%d tại %s với tiền đầu ca %s đ.', $ca->ma_ca, $coSo->ten_co_so, number_format($tienDauCa, 0, ',', '.')),
                nguoiThucHien: $nguoi,
                maCoSo: (int) $coSo->ma_co_so,
                duLieuMoi: ['tien_dau_ca' => $tienDauCa],
            );

            return $ca;
        });
    }

    /**
     * Tính chi tiết dòng tiền mặt của một ca (chỉ tính TIEN_MAT; báo riêng chuyển khoản để tham khảo).
     *
     * @return array<string, float>
     */
    public function tinhChiTietCa(CaThuNgan $ca): array
    {
        $thuTmDatSan = round((float) DB::table('thanh_toan')
            ->where('ma_ca', $ca->ma_ca)
            ->where('phuong_thuc', 'TIEN_MAT')
            ->where('trang_thai', 'DA_THANH_TOAN')
            ->whereNotNull('ma_don_dat')
            ->sum('so_tien'), 2);

        $thuTmPosVaTv = round((float) DB::table('thanh_toan')
            ->where('ma_ca', $ca->ma_ca)
            ->where('phuong_thuc', 'TIEN_MAT')
            ->where('trang_thai', 'DA_THANH_TOAN')
            ->where(fn ($q) => $q->whereNotNull('ma_don_ban')->orWhereNotNull('ma_dang_ky_thanh_vien'))
            ->sum('so_tien'), 2);

        $hoanTm = round((float) DB::table('hoan_tien')
            ->where('ma_ca', $ca->ma_ca)
            ->where('phuong_thuc', 'TIEN_MAT')
            ->sum('so_tien'), 2);

        $nhapHangTm = round((float) DB::table('phieu_nhap')
            ->where('ma_ca', $ca->ma_ca)
            ->where('phuong_thuc_thanh_toan', 'TIEN_MAT')
            ->sum('tong_tien'), 2);

        $thuCkThamKhao = round((float) DB::table('thanh_toan')
            ->where('ma_ca', $ca->ma_ca)
            ->where('phuong_thuc', 'CHUYEN_KHOAN')
            ->where('trang_thai', 'DA_THANH_TOAN')
            ->sum('so_tien'), 2);

        $tienDauCa = round((float) $ca->tien_dau_ca, 2);
        $tienKyVong = round($tienDauCa + $thuTmDatSan + $thuTmPosVaTv - $hoanTm - $nhapHangTm, 2);

        return [
            'tien_dau_ca' => $tienDauCa,
            'thu_tm_dat_san' => $thuTmDatSan,
            'thu_tm_pos_va_tv' => $thuTmPosVaTv,
            'hoan_tm' => $hoanTm,
            'nhap_hang_tm' => $nhapHangTm,
            'tien_ky_vong' => $tienKyVong,
            'thu_ck_tham_khao' => $thuCkThamKhao,
        ];
    }

    public function chotCa(CaThuNgan $ca, NguoiDung $nguoi, float $tienThucTe, ?string $lyDoChenhLech = null, ?string $ghiChu = null): CaThuNgan
    {
        $ca->loadMissing('coSo');
        $laChuCa = (int) $ca->ma_nhan_vien === (int) $nguoi->ma_nguoi_dung;
        $laQuanLy = $ca->coSo && ($nguoi->isAdmin() || ($nguoi->isOwner() && $nguoi->coQuyenTrenCoSo($ca->coSo)));

        if (! $laChuCa && ! $laQuanLy) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền chốt ca này.');
        }

        $tienThucTe = round($tienThucTe, 2);
        if ($tienThucTe < 0) {
            throw new DuLieuDatSanKhongHopLeException('Tiền mặt thực tế không được âm.');
        }

        return DB::transaction(function () use ($ca, $nguoi, $tienThucTe, $lyDoChenhLech, $ghiChu) {
            /** @var CaThuNgan $caKhoa */
            $caKhoa = CaThuNgan::query()->whereKey($ca->getKey())->lockForUpdate()->firstOrFail();

            if ($caKhoa->trang_thai !== CaThuNgan::DANG_MO) {
                throw new DuLieuDatSanKhongHopLeException('Ca này đã được chốt trước đó.');
            }

            $chiTiet = $this->tinhChiTietCa($caKhoa);
            $tienKyVong = $chiTiet['tien_ky_vong'];
            $chenhLech = round($tienThucTe - $tienKyVong, 2);
            $lyDo = $lyDoChenhLech !== null ? trim($lyDoChenhLech) : '';

            if (abs($chenhLech) > 0.001 && $lyDo === '') {
                throw new DuLieuDatSanKhongHopLeException(sprintf(
                    'Có chênh lệch %s đ so với tiền mặt kỳ vọng (%s đ), bắt buộc nhập lý do.',
                    number_format($chenhLech, 0, ',', '.'),
                    number_format($tienKyVong, 0, ',', '.'),
                ));
            }

            $caKhoa->update([
                'dong_luc' => now(),
                'tien_ky_vong' => $tienKyVong,
                'tien_thuc_te' => $tienThucTe,
                'chenh_lech' => $chenhLech,
                'ly_do_chenh_lech' => $lyDo !== '' ? mb_substr($lyDo, 0, 500) : null,
                'ghi_chu' => $ghiChu ? mb_substr(trim($ghiChu), 0, 500) : $caKhoa->ghi_chu,
                'trang_thai' => CaThuNgan::DA_DONG,
            ]);

            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::CA_CHOT,
                doiTuongLoai: 'ca_thu_ngan',
                doiTuongId: (int) $caKhoa->ma_ca,
                moTa: sprintf(
                    'Chốt ca #%d: kỳ vọng %s đ, thực tế %s đ, chênh lệch %s đ.',
                    $caKhoa->ma_ca,
                    number_format($tienKyVong, 0, ',', '.'),
                    number_format($tienThucTe, 0, ',', '.'),
                    number_format($chenhLech, 0, ',', '.'),
                ),
                nguoiThucHien: $nguoi,
                maCoSo: (int) $caKhoa->ma_co_so,
                duLieuMoi: ['tien_ky_vong' => $tienKyVong, 'tien_thuc_te' => $tienThucTe, 'chenh_lech' => $chenhLech, 'ly_do' => $lyDo ?: null],
            );

            return $caKhoa->fresh();
        });
    }
}
