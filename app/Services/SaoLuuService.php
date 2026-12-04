<?php

namespace App\Services;

use App\Exceptions\DatSan\DuLieuDatSanKhongHopLeException;
use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Sao lưu & Khôi phục CSDL mã hóa AES-256 (dành riêng cho ADMIN).
 * Quy trình sao lưu: mysqldump -> nén gzip -> mã hóa AES-256-CBC + HMAC (Laravel Crypt) -> lưu storage/app/backups/.
 */
class SaoLuuService
{
    public const CHUOI_XAC_NHAN_KHOI_PHUC = 'KHOI PHUC';

    public function thuMucSaoLuu(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * @return array{ten_file: string, kich_thuoc: int, duong_dan: string}
     */
    public function taoBanSaoLuu(?NguoiDung $nguoi = null, ?string $tienTo = 'backup'): array
    {
        if ($nguoi && ! $nguoi->isAdmin()) {
            throw new KhongCoQuyenDatSanException('Chỉ quản trị viên (ADMIN) mới được sao lưu CSDL.');
        }

        $sql = $this->xuatSql();
        $nen = gzencode($sql, 9);
        if ($nen === false) {
            throw new DuLieuDatSanKhongHopLeException('Không nén được dữ liệu sao lưu.');
        }

        $maHoa = Crypt::encryptString(base64_encode($nen));
        $tenFile = sprintf('%s_%s_%s.sql.gz.enc', preg_replace('/[^a-zA-Z0-9_-]/', '', $tienTo ?: 'backup'), now()->format('Ymd_His'), strtolower(Str::random(4)));
        $duongDan = $this->thuMucSaoLuu().DIRECTORY_SEPARATOR.$tenFile;

        file_put_contents($duongDan, $maHoa);

        if ($nguoi) {
            app(NhatKyService::class)->ghi(
                hanhDong: NhatKyKiemToan::SAO_LUU_TAO,
                doiTuongLoai: 'sao_luu',
                doiTuongId: null,
                moTa: sprintf('Tạo bản sao lưu mã hóa %s (%s KB).', $tenFile, number_format(strlen($maHoa) / 1024, 1)),
                nguoiThucHien: $nguoi,
                duLieuMoi: ['ten_file' => $tenFile, 'kich_thuoc' => strlen($maHoa)],
            );
        }

        return [
            'ten_file' => $tenFile,
            'kich_thuoc' => strlen($maHoa),
            'duong_dan' => $duongDan,
        ];
    }

    /** @return array<int, array{ten_file: string, kich_thuoc: int, ngay_tao: int}> */
    public function danhSachSaoLuu(): array
    {
        $dir = $this->thuMucSaoLuu();
        $files = glob($dir.DIRECTORY_SEPARATOR.'*.sql.gz.enc') ?: [];

        $ketQua = array_map(fn (string $path) => [
            'ten_file' => basename($path),
            'kich_thuoc' => (int) filesize($path),
            'ngay_tao' => (int) filemtime($path),
        ], $files);

        usort($ketQua, fn (array $a, array $b) => $b['ngay_tao'] <=> $a['ngay_tao']);

        return $ketQua;
    }

    /** Giải mã và giải nén nội dung SQL từ file sao lưu mã hóa. */
    public function giaiMaSql(string $tenFile): string
    {
        $duongDan = $this->duongDanAnToan($tenFile);
        $raw = file_get_contents($duongDan);
        if ($raw === false) {
            throw new DuLieuDatSanKhongHopLeException('Không đọc được tệp sao lưu.');
        }

        try {
            $b64 = Crypt::decryptString($raw);
            $nen = base64_decode($b64, true);
            $sql = $nen !== false ? gzdecode($nen) : false;
        } catch (\Throwable $e) {
            throw new DuLieuDatSanKhongHopLeException('Không giải mã được tệp sao lưu (sai khóa hoặc tệp bị hỏng).', 0, $e);
        }

        if ($sql === false || trim($sql) === '') {
            throw new DuLieuDatSanKhongHopLeException('Nội dung tệp sao lưu rỗng hoặc không hợp lệ.');
        }

        return $sql;
    }

    /**
     * Khôi phục CSDL từ bản sao lưu mã hóa (bắt buộc mật khẩu Admin + gõ "KHOI PHUC" + tự tạo bản sao lưu an toàn trước).
     */
    public function khoiPhuc(string $tenFile, NguoiDung $admin, string $matKhau, string $chuoiXacNhan): array
    {
        if (! $admin->isAdmin()) {
            throw new KhongCoQuyenDatSanException('Chỉ quản trị viên (ADMIN) mới được khôi phục CSDL.');
        }

        if (! Hash::check($matKhau, (string) $admin->mat_khau_hash)) {
            throw new DuLieuDatSanKhongHopLeException('Mật khẩu quản trị viên không chính xác.');
        }

        if (strtoupper(trim($chuoiXacNhan)) !== self::CHUOI_XAC_NHAN_KHOI_PHUC) {
            throw new DuLieuDatSanKhongHopLeException('Vui lòng gõ chính xác "'.self::CHUOI_XAC_NHAN_KHOI_PHUC.'" để xác nhận khôi phục.');
        }

        $sql = $this->giaiMaSql($tenFile);

        // Tự động sao lưu trạng thái hiện tại trước khi ghi đè
        $banAnToan = $this->taoBanSaoLuu($admin, 'pre_restore');

        $mysqlBin = $this->timLenhMysql('mysql');
        $cfg = config('database.connections.mysql');
        $args = [
            $mysqlBin,
            '--host='.($cfg['host'] ?? '127.0.0.1'),
            '--port='.(string) ($cfg['port'] ?? 3306),
            '--user='.($cfg['username'] ?? 'root'),
            '--default-character-set=utf8mb4',
            $cfg['database'],
        ];
        if (! empty($cfg['password'])) {
            $args[] = '--password='.$cfg['password'];
        }

        $process = new Process($args);
        $process->setInput($sql);
        $process->setTimeout(180);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new DuLieuDatSanKhongHopLeException('Khôi phục CSDL thất bại: '.trim($process->getErrorOutput()));
        }

        app(NhatKyService::class)->ghi(
            hanhDong: NhatKyKiemToan::SAO_LUU_KHOI_PHUC,
            doiTuongLoai: 'sao_luu',
            doiTuongId: null,
            moTa: sprintf('Khôi phục CSDL từ bản sao lưu %s (đã sao lưu an toàn trước đó: %s).', $tenFile, $banAnToan['ten_file']),
            nguoiThucHien: $admin,
            duLieuMoi: ['file_khoi_phuc' => $tenFile, 'file_an_toan' => $banAnToan['ten_file']],
        );

        return ['banAnToan' => $banAnToan['ten_file']];
    }

    public function xoaBanSaoLuu(string $tenFile, NguoiDung $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new KhongCoQuyenDatSanException('Chỉ quản trị viên mới được xóa tệp sao lưu.');
        }

        $duongDan = $this->duongDanAnToan($tenFile);
        unlink($duongDan);

        app(NhatKyService::class)->ghi(
            hanhDong: NhatKyKiemToan::SAO_LUU_XOA,
            doiTuongLoai: 'sao_luu',
            doiTuongId: null,
            moTa: sprintf('Xóa tệp sao lưu %s.', $tenFile),
            nguoiThucHien: $admin,
        );
    }

    public function duongDanAnToan(string $tenFile): string
    {
        if (! preg_match('/^[A-Za-z0-9._-]+\.sql\.gz\.enc$/', $tenFile)) {
            throw new DuLieuDatSanKhongHopLeException('Tên tệp sao lưu không hợp lệ.');
        }

        $duongDan = $this->thuMucSaoLuu().DIRECTORY_SEPARATOR.$tenFile;
        if (! is_file($duongDan)) {
            throw new DuLieuDatSanKhongHopLeException('Không tìm thấy tệp sao lưu.');
        }

        return $duongDan;
    }

    private function xuatSql(): string
    {
        $mysqldump = $this->timLenhMysql('mysqldump');
        $cfg = config('database.connections.mysql');

        if ($mysqldump !== null) {
            $args = [
                $mysqldump,
                '--host='.($cfg['host'] ?? '127.0.0.1'),
                '--port='.(string) ($cfg['port'] ?? 3306),
                '--user='.($cfg['username'] ?? 'root'),
                '--routines',
                '--triggers',
                '--single-transaction',
                '--default-character-set=utf8mb4',
                $cfg['database'],
            ];
            if (! empty($cfg['password'])) {
                $args[] = '--password='.$cfg['password'];
            }

            $process = new Process($args);
            $process->setTimeout(120);
            $process->run();

            if ($process->isSuccessful() && trim($process->getOutput()) !== '') {
                return $process->getOutput();
            }
        }

        // Dự phòng bằng PHP nếu máy chủ chưa có mysqldump trên PATH
        $tables = DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
        $sql = "-- Backup generated by PHP at ".now()->toDateTimeString()."\nSET FOREIGN_KEY_CHECKS=0;\n\n";
        foreach ($tables as $t) {
            $name = array_values((array) $t)[0];
            $create = DB::selectOne("SHOW CREATE TABLE `{$name}`");
            $createSql = array_values((array) $create)[1];
            $sql .= "DROP TABLE IF EXISTS `{$name}`;\n{$createSql};\n\n";
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $sql;
    }

    private function timLenhMysql(string $ten): ?string
    {
        $ungVien = [
            "C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\{$ten}.exe",
            "C:\\xampp\\mysql\\bin\\{$ten}.exe",
            "/usr/bin/{$ten}",
            "/usr/local/bin/{$ten}",
        ];

        foreach ($ungVien as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return $ten;
    }
}
