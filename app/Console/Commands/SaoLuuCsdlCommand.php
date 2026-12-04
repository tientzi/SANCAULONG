<?php

namespace App\Console\Commands;

use App\Services\SaoLuuService;
use Illuminate\Console\Command;

class SaoLuuCsdlCommand extends Command
{
    protected $signature = 'he-thong:sao-luu-csdl';

    protected $description = 'Tự động sao lưu CSDL có mã hóa AES-256';

    public function handle(SaoLuuService $saoLuu): int
    {
        $ketQua = $saoLuu->taoBanSaoLuu(null, 'auto');
        $this->info("Đã sao lưu CSDL: {$ketQua['ten_file']} ({$ketQua['kich_thuoc']} bytes).");

        return self::SUCCESS;
    }
}
