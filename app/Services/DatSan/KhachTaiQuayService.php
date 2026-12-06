<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Models\HoSoKhachHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Tìm hoặc tạo nhanh tài khoản khách hàng theo số điện thoại khi đặt sân tại quầy.
 * Tài khoản mới được tạo ở trạng thái chưa kích hoạt để khách tự kích hoạt khi đăng ký sau.
 */
class KhachTaiQuayService
{
    /** Tra cứu khách theo số điện thoại, nếu chưa tồn tại thì tạo mới tài khoản khách tại quầy. */
    public function timHoacTao(string $soDienThoai, string $hoTen, NguoiDung $nhanVien): NguoiDung
    {
        // Chuẩn hóa và kiểm tra định dạng số điện thoại
        $soDienThoai = preg_replace('/\D/', '', $soDienThoai);
        $hoTen = trim($hoTen);

        if (! preg_match('/^0\d{9}$/', $soDienThoai)) {
            throw new DuLieuDatSanKhongHopLeException('Số điện thoại khách phải gồm 10 chữ số và bắt đầu bằng 0.');
        }

        // Trả về tài khoản khách hàng nếu số điện thoại đã tồn tại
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

        // Tạo mới tài khoản khách chưa kích hoạt và hồ sơ khách hàng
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
            // Xử lý trùng khóa duy nhất khi hai nhân viên tạo cùng số điện thoại đồng thời
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return NguoiDung::where('so_dien_thoai', $soDienThoai)->firstOrFail();
            }

            throw $e;
        }
    }
}
