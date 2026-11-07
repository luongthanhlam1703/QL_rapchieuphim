<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = [
        'ten_tag',
        'slug',
        'loai',
    ];

    protected static function booted(): void
    {
        static::saving(function (Tag $tag) {
            if (! $tag->slug) {
                $tag->slug = Str::slug($tag->ten_tag);
            }
        });
    }

    public function phims()
    {
        return $this->belongsToMany(Phim::class, 'phim_tag')->withTimestamps();
    }
}
