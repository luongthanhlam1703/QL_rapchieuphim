<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiNhanh extends Model
{
    protected $table = 'chi_nhanh';

    protected $fillable = [
        'khu_vuc_id',
        'ten_chi_nhanh',
        'dia_chi',
        'so_dien_thoai',
        'trang_thai',
    ];

    public function khuVuc()
    {
        return $this->belongsTo(KhuVuc::class, 'khu_vuc_id');
    }

    public function phongChieus()
    {
        return $this->hasMany(PhongChieu::class, 'chi_nhanh_id');
    }

    public function phanCas()
    {
        return $this->hasMany(PhanCa::class, 'chi_nhanh_id');
    }

    public function datBaoPhongs()
    {
        return $this->hasMany(DatBaoPhong::class, 'chi_nhanh_id');
    }
}
