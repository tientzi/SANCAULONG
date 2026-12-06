<?php

namespace App\Services;

use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý bảng giá đồng nhất gồm 2 khung giờ (giờ thường và giờ cao điểm)
 * áp dụng chung cho toàn bộ sân của một cơ sở.
 */
class DongGiaCoSoService
{
    public const GIA_THUONG_MAC_DINH = 60000;

    public const GIA_CAO_DIEM_MAC_DINH = 80000;

    public const GIO_CAO_DIEM_MAC_DINH = '16:00';

    /**
     * Lấy cấu hình 2 mức giá hiện tại của cơ sở (hoặc trả giá mặc định nếu chưa thiết lập).
     *
     * @return array{
     *     gio_mo_cua: string,
     *     gio_dong_cua: string,
     *     gio_bat_dau_cao_diem: string,
     *     gia_gio_thuong: int,
     *     gia_gio_cao_diem: int,
     *     da_cau_hinh: bool
     * }
     */
    public function layDongGiaHienTai(CoSoSan $coSo): array
    {
        $gioMoCua = substr((string) $coSo->gio_mo_cua, 0, 5) ?: '05:00';
        $gioDongCua = substr((string) $coSo->gio_dong_cua, 0, 5) ?: '22:00';

        // Chọn một sân đại diện của cơ sở để đọc cấu hình giá đang hoạt động
        $sanDau = $coSo->sans()
            ->orderByRaw("CASE WHEN trang_thai = 'HOAT_DONG' THEN 0 ELSE 1 END")
            ->orderBy('so_san')
            ->first();

        if (! $sanDau) {
            return [
                'gio_mo_cua' => $gioMoCua,
                'gio_dong_cua' => $gioDongCua,
                'gio_bat_dau_cao_diem' => $this->mocCaoDiemHopLe($gioMoCua, $gioDongCua, self::GIO_CAO_DIEM_MAC_DINH),
                'gia_gio_thuong' => self::GIA_THUONG_MAC_DINH,
                'gia_gio_cao_diem' => self::GIA_CAO_DIEM_MAC_DINH,
                'da_cau_hinh' => false,
            ];
        }

        // Lấy các khung giá hiện hành của sân đại diện
        $cacMuc = BangGiaSan::query()
            ->where('ma_san', $sanDau->ma_san)
            ->where('loai_ngay', 'NGAY_THUONG')
            ->where('loai_khach', 'VANG_LAI')
            ->where('dang_hoat_dong', true)
            ->orderBy('gio_bat_dau')
            ->get(['gio_bat_dau', 'gio_ket_thuc', 'gia_moi_gio']);

        if ($cacMuc->isEmpty()) {
            return [
                'gio_mo_cua' => $gioMoCua,
                'gio_dong_cua' => $gioDongCua,
                'gio_bat_dau_cao_diem' => $this->mocCaoDiemHopLe($gioMoCua, $gioDongCua, self::GIO_CAO_DIEM_MAC_DINH),
                'gia_gio_thuong' => self::GIA_THUONG_MAC_DINH,
                'gia_gio_cao_diem' => self::GIA_CAO_DIEM_MAC_DINH,
                'da_cau_hinh' => false,
            ];
        }

        if ($cacMuc->count() === 1) {
            $gia = (int) round((float) $cacMuc->first()->gia_moi_gio);

            return [
                'gio_mo_cua' => $gioMoCua,
                'gio_dong_cua' => $gioDongCua,
                'gio_bat_dau_cao_diem' => $this->mocCaoDiemHopLe($gioMoCua, $gioDongCua, self::GIO_CAO_DIEM_MAC_DINH),
                'gia_gio_thuong' => $gia,
                'gia_gio_cao_diem' => $gia,
                'da_cau_hinh' => true,
            ];
        }

        $mucThuong = $cacMuc->first();
        $mucCaoDiem = $cacMuc->last();

        return [
            'gio_mo_cua' => $gioMoCua,
            'gio_dong_cua' => $gioDongCua,
            'gio_bat_dau_cao_diem' => substr((string) $mucCaoDiem->gio_bat_dau, 0, 5),
            'gia_gio_thuong' => (int) round((float) $mucThuong->gia_moi_gio),
            'gia_gio_cao_diem' => (int) round((float) $mucCaoDiem->gia_moi_gio),
            'da_cau_hinh' => true,
        ];
    }

    /**
     * Sinh danh sách các mốc giờ bước 30 phút nằm trong khung giờ hoạt động của cơ sở.
     *
     * @return array<int, string>
     */
    public function danhSachMocCaoDiem(CoSoSan $coSo): array
    {
        $mo = $this->gioSangPhut((string) $coSo->gio_mo_cua);
        $dong = $this->gioSangPhut((string) $coSo->gio_dong_cua);

        $ketQua = [];
        for ($p = $mo + 30; $p <= $dong - 30; $p += 30) {
            $ketQua[] = sprintf('%02d:%02d', intdiv($p, 60), $p % 60);
        }

        return $ketQua;
    }

    /**
     * Áp dụng đồng bộ 2 mức giá (giờ thường và giờ cao điểm) cho toàn bộ sân thuộc cơ sở.
     *
     * @return int Số sân đã được cập nhật bảng giá
     */
    public function apDungDongGia(CoSoSan $coSo, string $gioBatDauCaoDiem, int $giaGioThuong, int $giaGioCaoDiem): int
    {
        $maSans = $coSo->sans()->pluck('ma_san');
        if ($maSans->isEmpty()) {
            return 0;
        }

        $gioMo = substr((string) $coSo->gio_mo_cua, 0, 5).':00';
        $gioDong = substr((string) $coSo->gio_dong_cua, 0, 5).':00';
        $mocCaoDiem = substr($gioBatDauCaoDiem, 0, 5).':00';
        $now = now();

        DB::transaction(function () use ($maSans, $gioMo, $gioDong, $mocCaoDiem, $giaGioThuong, $giaGioCaoDiem, $now) {
            // Tắt toàn bộ dòng giá cũ để tránh chồng lấn và giữ nguyên tham chiếu của các đơn lịch sử
            DB::table('bang_gia_san')
                ->whereIn('ma_san', $maSans)
                ->update(['dang_hoat_dong' => false, 'ngay_cap_nhat' => $now]);

            // Xóa các dòng giá cũ chưa từng được dùng để giữ bảng dữ liệu gọn gàng
            DB::table('bang_gia_san')
                ->whereIn('ma_san', $maSans)
                ->where('dang_hoat_dong', false)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('chi_tiet_gia_dat_san')
                        ->whereColumn('chi_tiet_gia_dat_san.ma_gia', 'bang_gia_san.ma_gia');
                })
                ->delete();

            // Khởi tạo bảng giá 2 khung giờ cho từng sân theo đủ loại ngày và loại khách
            $rows = [];
            $loaiNgays = ['NGAY_THUONG', 'CUOI_TUAN'];
            $loaiKhachs = ['VANG_LAI', 'CO_DINH'];

            foreach ($maSans as $maSan) {
                foreach ($loaiNgays as $loaiNgay) {
                    foreach ($loaiKhachs as $loaiKhach) {
                        $rows[] = [
                            'ma_san' => $maSan,
                            'loai_ngay' => $loaiNgay,
                            'loai_khach' => $loaiKhach,
                            'gio_bat_dau' => $gioMo,
                            'gio_ket_thuc' => $mocCaoDiem,
                            'gia_moi_gio' => $giaGioThuong,
                            'tu_ngay' => null,
                            'den_ngay' => null,
                            'dang_hoat_dong' => true,
                            'ngay_tao' => $now,
                            'ngay_cap_nhat' => $now,
                        ];

                        $rows[] = [
                            'ma_san' => $maSan,
                            'loai_ngay' => $loaiNgay,
                            'loai_khach' => $loaiKhach,
                            'gio_bat_dau' => $mocCaoDiem,
                            'gio_ket_thuc' => $gioDong,
                            'gia_moi_gio' => $giaGioCaoDiem,
                            'tu_ngay' => null,
                            'den_ngay' => null,
                            'dang_hoat_dong' => true,
                            'ngay_tao' => $now,
                            'ngay_cap_nhat' => $now,
                        ];
                    }
                }
            }

            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('bang_gia_san')->insert($chunk);
            }
        });

        return $maSans->count();
    }

    /** Áp dụng cấu hình 2 mức giá hiện tại của cơ sở cho một sân mới tạo. */
    public function apDungChoMotSan(CoSoSan $coSo, int $maSan): void
    {
        $hienTai = $this->layDongGiaHienTai($coSo);
        $gioMo = $hienTai['gio_mo_cua'].':00';
        $gioDong = $hienTai['gio_dong_cua'].':00';
        $mocCaoDiem = $hienTai['gio_bat_dau_cao_diem'].':00';
        $giaThuong = $hienTai['gia_gio_thuong'];
        $giaCaoDiem = $hienTai['gia_gio_cao_diem'];
        $now = now();

        if ($mocCaoDiem <= $gioMo || $mocCaoDiem >= $gioDong) {
            return;
        }

        $rows = [];
        foreach (['NGAY_THUONG', 'CUOI_TUAN'] as $loaiNgay) {
            foreach (['VANG_LAI', 'CO_DINH'] as $loaiKhach) {
                $rows[] = [
                    'ma_san' => $maSan,
                    'loai_ngay' => $loaiNgay,
                    'loai_khach' => $loaiKhach,
                    'gio_bat_dau' => $gioMo,
                    'gio_ket_thuc' => $mocCaoDiem,
                    'gia_moi_gio' => $giaThuong,
                    'tu_ngay' => null,
                    'den_ngay' => null,
                    'dang_hoat_dong' => true,
                    'ngay_tao' => $now,
                    'ngay_cap_nhat' => $now,
                ];

                $rows[] = [
                    'ma_san' => $maSan,
                    'loai_ngay' => $loaiNgay,
                    'loai_khach' => $loaiKhach,
                    'gio_bat_dau' => $mocCaoDiem,
                    'gio_ket_thuc' => $gioDong,
                    'gia_moi_gio' => $giaCaoDiem,
                    'tu_ngay' => null,
                    'den_ngay' => null,
                    'dang_hoat_dong' => true,
                    'ngay_tao' => $now,
                    'ngay_cap_nhat' => $now,
                ];
            }
        }

        DB::table('bang_gia_san')->insert($rows);
    }

    /** Tìm mốc bắt đầu giờ cao điểm hợp lệ nằm trong giờ mở cửa và đóng cửa. */
    private function mocCaoDiemHopLe(string $gioMo, string $gioDong, string $macDinh): string
    {
        $mo = $this->gioSangPhut($gioMo);
        $dong = $this->gioSangPhut($gioDong);
        $md = $this->gioSangPhut($macDinh);

        if ($md > $mo && $md < $dong) {
            return $macDinh;
        }

        $giua = (int) (floor((($mo + $dong) / 2) / 30) * 30);
        if ($giua <= $mo) {
            $giua = $mo + 30;
        }
        if ($giua >= $dong) {
            $giua = max($mo + 30, $dong - 30);
        }

        return sprintf('%02d:%02d', intdiv($giua, 60), $giua % 60);
    }

    private function gioSangPhut(string $gio): int
    {
        $phan = explode(':', $gio);

        return (int) ($phan[0] ?? 0) * 60 + (int) ($phan[1] ?? 0);
    }
}
