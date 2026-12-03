<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([\App\Models\NhanVien::class, \App\Models\ChiNhanh::class, \App\Models\PhongChieu::class, \App\Models\SuatChieu::class] as $model) {
            $model::created(fn ($muc) => app(\App\Services\NhatKyQuanTriService::class)->ghi($muc, 'tao', null, $muc->getAttributes()));
            $model::updated(fn ($muc) => app(\App\Services\NhatKyQuanTriService::class)->ghi($muc, 'sua', $muc->getRawOriginal(), $muc->getAttributes()));
            $model::deleted(fn ($muc) => app(\App\Services\NhatKyQuanTriService::class)->ghi($muc, 'xoa', $muc->getAttributes(), null));
        }
    }
}
