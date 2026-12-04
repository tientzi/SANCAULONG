<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mỗi phút: trả sân cho các đơn giữ chỗ quá hạn chưa thanh toán.
// Chạy bằng `php artisan schedule:work` (máy dev) hoặc cron `* * * * * php artisan schedule:run` (server).
Schedule::command('dat-san:giai-phong-giu-cho')->everyMinute()->withoutOverlapping();

// Tự động sao lưu CSDL mã hóa AES-256 mỗi đêm lúc 02:00.
Schedule::command('he-thong:sao-luu-csdl')->dailyAt('02:00')->withoutOverlapping();
