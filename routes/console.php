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
