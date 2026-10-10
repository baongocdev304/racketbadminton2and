<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 1. Scheduled Command hằng ngày: chuyển các khoản payout quá hạn đổi trả (RETURN_WINDOW_DAYS) sang payable
Schedule::command('payouts:promote-payable')->daily();

// 2. Scheduled Command mỗi giờ: tự động giải phóng vợt reserved quá 24h chưa xác nhận về available
Schedule::command('orders:release-reserved')->hourly();
