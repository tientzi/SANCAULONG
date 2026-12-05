<?php

namespace App\Services\Auth;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Models\HoSoKhachHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use App\Services\NhatKyService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Xác thực Firebase ID Token (Google Sign-In) bằng khóa công khai X.509 RS256 chính thức của Google
 * (bê nguyên cơ chế xác thực từ dự án Java DO_AN_CONGNGHEJAVA) và tự động liên kết hoặc tạo tài khoản khách.
 */
class GoogleAuthService
{
    public const GOOGLE_CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    public const CACHE_KEY_CERTS = 'firebase.google_x509_certs';

    private const CLOCK_SKEW_SECONDS = 60;

    private const DEFAULT_CACHE_SECONDS = 3600;

    /**
     * Cấu hình công khai cho Firebase Web SDK trên trình duyệt (null nếu thiếu cấu hình).
     *
     * @return array{apiKey: string, authDomain: string, projectId: string, appId: string}|null
     */
    public function cauHinhWeb(): ?array
    {
        $cfg = [
            'apiKey' => trim((string) config('services.firebase.api_key', '')),
            'authDomain' => trim((string) config('services.firebase.auth_domain', '')),
            'projectId' => trim((string) config('services.firebase.project_id', '')),
            'appId' => trim((string) config('services.firebase.app_id', '')),
        ];

        foreach ($cfg as $val) {
            if ($val === '') {
                return null;
            }
        }

        return $cfg;
    }

    /**
     * Xác thực Firebase ID Token và trả về NguoiDung đã liên kết / tạo mới.
     *
     * @throws DuLieuDatSanKhongHopLeException
     */
    public function xacThuc(string $idToken): NguoiDung
    {
        $idToken = trim($idToken);
        if ($idToken === '') {
            throw new DuLieuDatSanKhongHopLeException('Thiếu Firebase ID Token.');
        }

        $claims = $this->xacThucIdToken($idToken);

        $uid = (string) ($claims['sub'] ?? '');
        $rawEmail = (string) ($claims['email'] ?? '');
        $emailVerified = ($claims['email_verified'] ?? false) === true
            || strtolower((string) ($claims['email_verified'] ?? '')) === 'true';

        if ($rawEmail === '' || ! filter_var($rawEmail, FILTER_VALIDATE_EMAIL) || ! $emailVerified) {
            throw new DuLieuDatSanKhongHopLeException('Email Google chưa được xác minh.');
        }

        $email = mb_strtolower(trim($rawEmail));
        $hoTen = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';
        $anhDaiDien = is_string($claims['picture'] ?? null) ? trim($claims['picture']) : null;

        return $this->timHoacTaoNguoiDung($uid, $email, $hoTen, $anhDaiDien);
    }

    /**
     * Xác thực chữ ký RS256 + toàn bộ claims bắt buộc của Firebase ID Token.
     *
     * @return array<string, mixed>
     */
    public function xacThucIdToken(string $idToken): array
    {
        $projectId = trim((string) config('services.firebase.project_id', ''));
        if ($projectId === '') {
            throw new DuLieuDatSanKhongHopLeException('Đăng nhập Google chưa được cấu hình Firebase Project ID.');
        }

        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new DuLieuDatSanKhongHopLeException('Firebase ID Token không đúng định dạng.');
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $header = $this->giaiMaJsonBase64Url($headerB64, 'Không thể đọc phần đầu của Firebase ID Token.');
        $claims = $this->giaiMaJsonBase64Url($payloadB64, 'Không thể đọc nội dung của Firebase ID Token.');
        $signature = $this->base64UrlDecode($sigB64);

        $alg = (string) ($header['alg'] ?? '');
        $kid = (string) ($header['kid'] ?? '');
        if ($alg !== 'RS256' || $kid === '' || $signature === false) {
            throw new DuLieuDatSanKhongHopLeException('Thuật toán hoặc khóa chữ ký Firebase ID Token không hợp lệ.');
        }

        $certPem = $this->timChungThu($kid);
        if ($certPem === null) {
            throw new DuLieuDatSanKhongHopLeException('Không tìm thấy chứng thư xác thực Google phù hợp.');
        }

        $publicKey = openssl_pkey_get_public($certPem);
        if ($publicKey === false) {
            throw new DuLieuDatSanKhongHopLeException('Chứng thư xác thực Google không hợp lệ.');
        }

        $signedData = $headerB64.'.'.$payloadB64;
        $verified = openssl_verify($signedData, $signature, $publicKey, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new DuLieuDatSanKhongHopLeException('Token đăng nhập Google không hợp lệ hoặc đã bị thay đổi.');
        }

        $now = time();
        $expectedIssuer = 'https://securetoken.google.com/'.$projectId;

        if (($claims['aud'] ?? null) !== $projectId) {
            throw new DuLieuDatSanKhongHopLeException('Token Google không khớp dự án Firebase cấu hình.');
        }

        if (($claims['iss'] ?? null) !== $expectedIssuer) {
            throw new DuLieuDatSanKhongHopLeException('Nguồn cấp Token Google không hợp lệ.');
        }

        $sub = $claims['sub'] ?? null;
        if (! is_string($sub) || trim($sub) === '' || strlen($sub) > 128) {
            throw new DuLieuDatSanKhongHopLeException('Token Google thiếu định danh người dùng.');
        }

        $exp = $claims['exp'] ?? null;
        if (! is_numeric($exp) || (int) $exp <= $now - self::CLOCK_SKEW_SECONDS) {
            throw new DuLieuDatSanKhongHopLeException('Phiên đăng nhập Google đã hết hạn. Vui lòng thử lại.');
        }

        $iat = $claims['iat'] ?? null;
        if (! is_numeric($iat) || (int) $iat > $now + self::CLOCK_SKEW_SECONDS) {
            throw new DuLieuDatSanKhongHopLeException('Thời điểm cấp Token Google không hợp lệ.');
        }

        if (isset($claims['auth_time']) && (! is_numeric($claims['auth_time']) || (int) $claims['auth_time'] > $now + self::CLOCK_SKEW_SECONDS)) {
            throw new DuLieuDatSanKhongHopLeException('Thời điểm xác thực Google không hợp lệ.');
        }

        return $claims;
    }

    private function timHoacTaoNguoiDung(string $uid, string $email, string $hoTen, ?string $anhDaiDien): NguoiDung
    {
        $safeAvatar = ($anhDaiDien !== null && $anhDaiDien !== '') ? mb_substr($anhDaiDien, 0, 1000) : null;

        return DB::transaction(function () use ($uid, $email, $hoTen, $safeAvatar): NguoiDung {
            $nguoiDung = NguoiDung::query()
                ->where('google_uid', $uid)
                ->lockForUpdate()
                ->first();

            if (! $nguoiDung) {
                $nguoiDung = NguoiDung::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();
            }

            if ($nguoiDung) {
                if (in_array($nguoiDung->trang_thai, ['LOCKED', 'DELETED'], true)) {
                    throw new DuLieuDatSanKhongHopLeException('Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ quản trị viên.');
                }

                $capNhat = [
                    'google_uid' => $uid,
                    'lan_dang_nhap_cuoi' => now(),
                ];
                if ($nguoiDung->trang_thai === 'CHUA_KICH_HOAT') {
                    $capNhat['trang_thai'] = 'ACTIVE';
                }
                if ($safeAvatar !== null && empty($nguoiDung->anh_dai_dien)) {
                    $capNhat['anh_dai_dien'] = $safeAvatar;
                }
                if (trim((string) $nguoiDung->ho_ten) === '' && $hoTen !== '') {
                    $capNhat['ho_ten'] = mb_substr($hoTen, 0, 150);
                }

                $nguoiDung->forceFill($capNhat)->save();

                app(NhatKyService::class)->ghi(
                    hanhDong: 'DANG_NHAP_GOOGLE',
                    doiTuongLoai: 'nguoi_dung',
                    doiTuongId: (int) $nguoiDung->ma_nguoi_dung,
                    moTa: sprintf('Tài khoản %s (%s) đăng nhập qua Google.', $nguoiDung->ho_ten, $email),
                    nguoiThucHien: $nguoiDung,
                );

                return $nguoiDung->fresh('vaiTro');
            }

            $vaiTroKhach = VaiTro::where('ma_code', VaiTro::CUSTOMER)->firstOrFail();
            $tenHienThi = $hoTen !== '' ? mb_substr($hoTen, 0, 150) : mb_substr(strstr($email, '@', true) ?: 'Khách Google', 0, 150);

            $nguoiMoi = NguoiDung::create([
                'ma_vai_tro' => $vaiTroKhach->ma_vai_tro,
                'ho_ten' => $tenHienThi,
                'so_dien_thoai' => null,
                'email' => $email,
                'google_uid' => $uid,
                'mat_khau_hash' => Str::password(24),
                'anh_dai_dien' => $safeAvatar,
                'trang_thai' => 'ACTIVE',
                'da_xac_thuc_dien_thoai' => false,
                'lan_dang_nhap_cuoi' => now(),
            ]);

            HoSoKhachHang::firstOrCreate(
                ['ma_nguoi_dung' => $nguoiMoi->ma_nguoi_dung],
                ['ghi_chu' => 'Đăng ký tự động qua Google Sign-In']
            );

            app(NhatKyService::class)->ghi(
                hanhDong: 'DANG_NHAP_GOOGLE',
                doiTuongLoai: 'nguoi_dung',
                doiTuongId: (int) $nguoiMoi->ma_nguoi_dung,
                moTa: sprintf('Tạo tài khoản khách hàng mới %s (%s) qua Google Sign-In.', $nguoiMoi->ho_ten, $email),
                nguoiThucHien: $nguoiMoi,
            );

            return $nguoiMoi->fresh('vaiTro');
        });
    }

    private function timChungThu(string $kid): ?string
    {
        $certs = $this->layDanhSachChungThu(false);
        if (isset($certs[$kid]) && is_string($certs[$kid])) {
            return $certs[$kid];
        }

        // Google có thể vừa xoay vòng khóa công khai → làm mới cache 1 lần
        $certs = $this->layDanhSachChungThu(true);

        return isset($certs[$kid]) && is_string($certs[$kid]) ? $certs[$kid] : null;
    }

    /** @return array<string, string> */
    private function layDanhSachChungThu(bool $forceRefresh): array
    {
        if (! $forceRefresh) {
            $cached = Cache::get(self::CACHE_KEY_CERTS);
            if (is_array($cached) && $cached !== []) {
                return $cached;
            }
        }

        try {
            $response = Http::connectTimeout(5)->timeout(10)->get(self::GOOGLE_CERTS_URL);
        } catch (\Throwable) {
            throw new DuLieuDatSanKhongHopLeException('Không thể kết nối máy chủ xác thực Google. Vui lòng thử lại sau.');
        }

        if (! $response->successful()) {
            throw new DuLieuDatSanKhongHopLeException('Không thể tải chứng thư xác thực từ Google (HTTP '.$response->status().').');
        }

        $certs = $response->json();
        if (! is_array($certs) || $certs === []) {
            throw new DuLieuDatSanKhongHopLeException('Dữ liệu chứng thư Google không hợp lệ.');
        }

        $ttl = self::DEFAULT_CACHE_SECONDS;
        $cacheControl = (string) $response->header('Cache-Control', '');
        if (preg_match('/max-age=(\d+)/i', $cacheControl, $matches)) {
            $seconds = (int) $matches[1];
            if ($seconds > 0) {
                $ttl = min(86400, $seconds);
            }
        }

        Cache::put(self::CACHE_KEY_CERTS, $certs, $ttl);

        return $certs;
    }

    /** @return array<string, mixed> */
    private function giaiMaJsonBase64Url(string $segment, string $loi): array
    {
        $raw = $this->base64UrlDecode($segment);
        if ($raw === false) {
            throw new DuLieuDatSanKhongHopLeException($loi);
        }

        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new DuLieuDatSanKhongHopLeException($loi);
        }

        if (! is_array($decoded)) {
            throw new DuLieuDatSanKhongHopLeException($loi);
        }

        return $decoded;
    }

    private function base64UrlDecode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}
