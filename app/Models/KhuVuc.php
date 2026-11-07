<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class KhuVuc extends Model
{
    protected $table = 'khu_vuc';

    protected $fillable = [
        'ten_khu_vuc',
        'slug',
        'mo_ta',
        'trang_thai',
    ];

    protected $casts = [
        'trang_thai' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (KhuVuc $khuVuc) {
            if (! $khuVuc->slug) {
                $khuVuc->slug = Str::slug($khuVuc->ten_khu_vuc);
            }
        });
    }

    public function chiNhanhs()
    {
        return $this->hasMany(ChiNhanh::class, 'khu_vuc_id');
    }
}
