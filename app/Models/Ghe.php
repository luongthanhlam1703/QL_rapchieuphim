<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ghe extends Model
{
    protected $table = 'ghe';

    protected $fillable = [
        'phong_chieu_id',
        'ky_hieu_ghe',
        'loai_ghe',
        'gia_them',
    ];

    public function phongChieu()
    {
        return $this->belongsTo(PhongChieu::class, 'phong_chieu_id');
    }

    public function ves()
    {
        return $this->hasMany(Ve::class, 'ghe_id');
    }

    public function baoTris()
    {
        return $this->hasMany(BaoTri::class, 'ghe_id');
    }
}
