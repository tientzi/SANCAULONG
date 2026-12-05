<?php

namespace Tests\Feature;

use App\Models\HoSoKhachHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use App\Services\Auth\GoogleAuthService;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Kiểm thử Đăng nhập bằng Google (Firebase Google Auth - RS256 X.509).
 */
class GoogleAuthTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private static ?\OpenSSLAsymmetricKey $cachedPrivateKey = null;

    private static ?string $cachedCertPem = null;

    private \OpenSSLAsymmetricKey $privateKey;

    private string $certPem;

    private string $kid = 'test-kid-google-01';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(GoogleAuthService::CACHE_KEY_CERTS);
        config()->set('services.firebase.project_id', 'san-cau-long-uhuo');

        if (self::$cachedPrivateKey === null || self::$cachedCertPem === null) {
            $opensslConfig = $this->timFileOpensslCnf();
            $opts = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
            if ($opensslConfig !== null) {
                $opts['config'] = $opensslConfig;
            }

            $key = openssl_pkey_new($opts);
            $this->assertNotFalse($key, 'Không tạo được cặp khóa RSA cho test: '.openssl_error_string());

            $csr = openssl_csr_new(['commonName' => 'securetoken.google.com'], $key, $opts);
            $this->assertNotFalse($csr);
            $x509 = openssl_csr_sign($csr, null, $key, 1, $opts);
            $this->assertNotFalse($x509);
            openssl_x509_export($x509, $certOut);

            self::$cachedPrivateKey = $key;
            self::$cachedCertPem = $certOut;
        }

        $this->privateKey = self::$cachedPrivateKey;
        $this->certPem = self::$cachedCertPem;

        Http::fake([
            GoogleAuthService::GOOGLE_CERTS_URL => Http::response(
                [$this->kid => $this->certPem],
                200,
                ['Cache-Control' => 'public, max-age=3600']
            ),
        ]);
    }

    public function test_tao_tai_khoan_khach_moi_bang_google_va_dat_san_duoc_ngay(): void
    {
        // Trang đăng nhập & đăng ký đều hiển thị nút Google
        $this->get(route('dang-nhap'))->assertOk()->assertSee('Đăng nhập bằng Google');
        $this->get(route('dang-ky'))->assertOk()->assertSee('Đăng ký nhanh bằng Google');

        $email = 'google.user.'.$this->duyNhat().'@gmail.com';
        $uid = 'uid_google_'.$this->duyNhat();
        $token = $this->taoFirebaseToken([
            'sub' => $uid,
            'email' => $email,
            'email_verified' => true,
            'name' => 'Nguyễn Google Test',
            'picture' => 'https://lh3.googleusercontent.com/a/test-avatar',
        ]);

        $response = $this->postJson(route('dang-nhap.google'), ['id_token' => $token]);
        $response->assertOk()->assertJson(['ok' => true]);

        $nguoiDung = NguoiDung::where('google_uid', $uid)->firstOrFail();
        $this->assertSame($email, $nguoiDung->email);
        $this->assertNull($nguoiDung->so_dien_thoai);
        $this->assertSame('ACTIVE', $nguoiDung->trang_thai);
        $this->assertTrue($nguoiDung->isCustomer());
        $this->assertTrue(HoSoKhachHang::where('ma_nguoi_dung', $nguoiDung->ma_nguoi_dung)->exists());
        $this->assertAuthenticatedAs($nguoiDung);

        // Khách Google chưa có SĐT vẫn đặt sân bình thường & có thể bổ sung SĐT ở /tai-khoan
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $coSo = $this->taoCoSo($owner);
        $san = $this->taoSan($coSo);
        $this->taoBangGiaDayDu($san);
        $ngay = now()->addDays(3)->next(Carbon::WEDNESDAY)->toDateString();

        $don = app(DatSanService::class)->taoDonGiuCho($nguoiDung, [new KhungGioDat($san->ma_san, $ngay, '16:00', '17:00')]);
        $this->assertNotNull($don->ma_don_dat);

        $sdtMoi = '0977'.random_int(100000, 999999);
        $this->actingAs($nguoiDung)->put(route('tai-khoan.thong-tin'), [
            'ho_ten' => 'Nguyễn Google Updated',
            'email' => $email,
            'so_dien_thoai' => $sdtMoi,
        ])->assertRedirect(route('tai-khoan.show'));
        $this->assertSame($sdtMoi, $nguoiDung->fresh()->so_dien_thoai);
    }

    public function test_lien_ket_tai_khoan_co_san_theo_email_va_chan_tai_khoan_bi_khoa(): void
    {
        $owner = $this->taoNguoiDung(VaiTro::OWNER);
        $uid = 'uid_owner_'.$this->duyNhat();
        $token = $this->taoFirebaseToken([
            'sub' => $uid,
            'email' => $owner->email,
            'email_verified' => true,
            'name' => $owner->ho_ten,
        ]);

        $this->postJson(route('dang-nhap.google'), ['id_token' => $token])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'redirect' => route('quan-tri.dashboard'),
            ]);

        $this->assertSame($uid, $owner->fresh()->google_uid);

        // Đăng xuất rồi thử tài khoản bị khóa -> từ chối 422
        $this->post(route('dang-xuat'));
        $locked = $this->taoNguoiDung(VaiTro::CUSTOMER, ['trang_thai' => 'LOCKED']);
        $tokenLocked = $this->taoFirebaseToken([
            'sub' => 'uid_locked_'.$this->duyNhat(),
            'email' => $locked->email,
            'email_verified' => true,
        ]);

        $this->postJson(route('dang-nhap.google'), ['id_token' => $tokenLocked])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
        $this->assertGuest();
    }

    public function test_tu_choi_token_sai_chu_ky_het_han_sai_aud_hoac_chua_xac_minh_email(): void
    {
        // 1. Sai chữ ký (sửa payload sau khi ký)
        $valid = $this->taoFirebaseToken(['sub' => 'u1', 'email' => 'a@gmail.com', 'email_verified' => true]);
        [$h, $p, $s] = explode('.', $valid);
        $tamperedPayload = $this->b64Url(json_encode([
            'aud' => 'san-cau-long-uhuo',
            'iss' => 'https://securetoken.google.com/san-cau-long-uhuo',
            'sub' => 'u1',
            'email' => 'hacker@gmail.com',
            'email_verified' => true,
            'iat' => time() - 10,
            'exp' => time() + 3600,
        ]));
        $this->postJson(route('dang-nhap.google'), ['id_token' => "{$h}.{$tamperedPayload}.{$s}"])->assertStatus(422);

        // 2. Hết hạn
        $expired = $this->taoFirebaseToken(['sub' => 'u2', 'email' => 'b@gmail.com', 'email_verified' => true, 'exp' => time() - 300]);
        $this->postJson(route('dang-nhap.google'), ['id_token' => $expired])->assertStatus(422);

        // 3. Sai aud (project Firebase khác)
        $wrongAud = $this->taoFirebaseToken(['sub' => 'u3', 'email' => 'c@gmail.com', 'email_verified' => true, 'aud' => 'other-project']);
        $this->postJson(route('dang-nhap.google'), ['id_token' => $wrongAud])->assertStatus(422);

        // 4. Email chưa xác minh
        $unverified = $this->taoFirebaseToken(['sub' => 'u4', 'email' => 'd@gmail.com', 'email_verified' => false]);
        $this->postJson(route('dang-nhap.google'), ['id_token' => $unverified])->assertStatus(422);
    }

    /** @param array<string, mixed> $overrides */
    private function taoFirebaseToken(array $overrides = []): string
    {
        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $this->kid];
        $payload = array_merge([
            'aud' => 'san-cau-long-uhuo',
            'iss' => 'https://securetoken.google.com/san-cau-long-uhuo',
            'sub' => 'uid_default',
            'email' => 'default@gmail.com',
            'email_verified' => true,
            'name' => 'Default Google',
            'iat' => $now - 10,
            'auth_time' => $now - 10,
            'exp' => $now + 3600,
        ], $overrides);

        $h = $this->b64Url(json_encode($header, JSON_THROW_ON_ERROR));
        $p = $this->b64Url(json_encode($payload, JSON_THROW_ON_ERROR));
        openssl_sign("{$h}.{$p}", $sig, $this->privateKey, OPENSSL_ALGO_SHA256);

        return "{$h}.{$p}.".$this->b64Url($sig);
    }

    private function b64Url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function timFileOpensslCnf(): ?string
    {
        $ungVien = [
            'C:\\laragon\\bin\\php\\php-8.3.33-Win32-vs16-x64\\extras\\ssl\\openssl.cnf',
            'C:\\laragon\\bin\\apache\\httpd-2.4.62-240904-win64-VS17\\conf\\openssl.cnf',
            '/etc/ssl/openssl.cnf',
        ];
        foreach ($ungVien as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
