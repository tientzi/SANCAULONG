<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Models\HoSoKhachHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Đặt sân tại quầy: tìm khách theo số điện thoại, chưa có thì tạo tài khoản khách
 * ở trạng thái CHUA_KICH_HOAT (không mật khẩu). Sau này khách đăng ký bằng đúng số này thì
 * tài khoản sẽ được kích hoạt ngay và giữ nguyên lịch sử đơn.
 */
class KhachTaiQuayService
{
    public function timHoacTao(string $soDienThoai, string $hoTen, NguoiDung $nhanVien): NguoiDung
    {
        $soDienThoai = preg_replace('/\D/', '', $soDienThoai);
        $hoTen = trim($hoTen);

        if (! preg_match('/^0\d{9}$/', $soDienThoai)) {
            throw new DuLieuDatSanKhongHopLeException('Số điện thoại khách phải gồm 10 chữ số và bắt đầu bằng 0.');
        }

        $khach = NguoiDung::where('so_dien_thoai', $soDienThoai)->first();

        if ($khach) {
            if (! $khach->isCustomer()) {
                throw new DuLieuDatSanKhongHopLeException('Số điện thoại này thuộc tài khoản nhân viên / quản trị, không dùng để đặt sân.');
            }

            return $khach;
        }

        if ($hoTen === '') {
            throw new DuLieuDatSanKhongHopLeException('Khách mới: vui lòng nhập họ tên.');
        }

        try {
            return DB::transaction(function () use ($soDienThoai, $hoTen, $nhanVien) {
                $khach = new NguoiDung;
                $khach->forceFill([
                    'ma_vai_tro' => VaiTro::where('ma_code', VaiTro::CUSTOMER)->value('ma_vai_tro'),
                    'ho_ten' => mb_substr($hoTen, 0, 150),
                    'so_dien_thoai' => $soDienThoai,
                    'trang_thai' => 'CHUA_KICH_HOAT',
                    'ma_nguoi_tao' => $nhanVien->ma_nguoi_dung,
                ])->save();

                HoSoKhachHang::firstOrCreate(['ma_nguoi_dung' => $khach->ma_nguoi_dung]);

                return $khach;
            });
        } catch (QueryException $e) {
            // Hai nhân viên cùng tạo một số điện thoại cùng lúc: lấy lại tài khoản vừa được tạo.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return NguoiDung::where('so_dien_thoai', $soDienThoai)->firstOrFail();
            }

            throw $e;
        }
    }
}
