<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ve:huy-qua-han', function () {
    $soVe = app(\App\Services\GiuGheService::class)->huyVeQuaHan();

    $this->info("Da huy {$soVe} ve giu cho qua han.");
})->purpose('Huy cac ve online cho thanh toan da qua han giu ghe');

Schedule::command('ve:huy-qua-han')->everyMinute();

Artisan::command('ve:chot-huy', function () {
    $soVe = app(\App\Services\HuyVeService::class)->chotHuyHetHan();
    $this->info("Đã chốt hủy {$soVe} vé.");
})->purpose('Chốt các yêu cầu trả vé đã hết 60 giây chờ xác nhận');

Schedule::command('ve:chot-huy')->everyMinute();
