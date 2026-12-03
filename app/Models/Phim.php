<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Phim extends Model
{
    protected $table = 'phim';

    protected $fillable = [
        'ten_phim',
        'mo_ta',
        'the_loai',
        'quoc_gia',
        'thoi_luong',
        'dao_dien',
        'dien_vien',
        'poster',
        'trailer_url',
        'ngay_khoi_chieu',
        'trang_thai',
        'an_khoi_danh_muc',
    ];

    protected $casts = ['an_khoi_danh_muc' => 'boolean'];

    public function scopeTrongDanhMuc(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('an_khoi_danh_muc'), false);
    }

    public function suatChieus()
    {
        return $this->hasMany(SuatChieu::class, 'phim_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'phim_tag')->withTimestamps();
    }

    public function usersXemSau()
    {
        return $this->belongsToMany(User::class, 'phim_xem_sau')->withTimestamps();
    }

    public function danhGias()
    {
        return $this->hasMany(DanhGia::class, 'phim_id');
    }
}
