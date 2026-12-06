<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tác vụ chạy mỗi phút: giải phóng đơn giữ chỗ quá hạn, gia hạn lịch cố định và gửi nhắc lịch
Schedule::command('dat-san:giai-phong-giu-cho')->everyMinute()->withoutOverlapping();
