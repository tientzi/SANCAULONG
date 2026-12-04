<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use Illuminate\Support\Facades\Auth;

/**
 * Ghi nhật ký kiểm toán tiếng Việt dễ đọc cho các thao tác nghiệp vụ quan trọng.
 * Gọi trực tiếp tại các service/controller nghiệp vụ để đảm bảo ngữ cảnh rõ ràng.
 */
class NhatKyService
{
    public function ghi(
        string $hanhDong,
        string $doiTuongLoai,
        ?int $doiTuongId,
        string $moTa,
        ?NguoiDung $nguoiThucHien = null,
        ?int $maCoSo = null,
        ?array $duLieuCu = null,
        ?array $duLieuMoi = null,
    ): NhatKyKiemToan {
        if ($nguoiThucHien === null) {
            $user = Auth::user();
            if ($user instanceof NguoiDung) {
                $nguoiThucHien = $user;
            }
        }

        $ip = null;
        if (! app()->runningInConsole() && request()) {
            $ip = request()->ip();
        }

        return NhatKyKiemToan::create([
            'ma_nguoi_thuc_hien' => $nguoiThucHien?->ma_nguoi_dung,
            'ma_co_so' => $maCoSo,
            'hanh_dong' => mb_substr($hanhDong, 0, 60),
            'doi_tuong_loai' => mb_substr($doiTuongLoai, 0, 60),
            'doi_tuong_id' => $doiTuongId,
            'mo_ta' => mb_substr(trim($moTa), 0, 500),
            'du_lieu_cu' => $duLieuCu,
            'du_lieu_moi' => $duLieuMoi,
            'dia_chi_ip' => $ip ? mb_substr($ip, 0, 45) : null,
        ]);
    }
}
