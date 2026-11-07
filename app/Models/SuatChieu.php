<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuatChieu extends Model
{
    protected $table = 'suat_chieu';

    protected $fillable = [
        'phim_id',
        'phong_chieu_id',
        'ngay_chieu',
        'gio_bat_dau',
        'gio_ket_thuc',
        'gia_ve_goc',
        'gia_ve_doi',
        'dinh_dang',
        'ngon_ngu_hien_thi',
        'ghi_chu',
    ];

    public function phim()
    {
        return $this->belongsTo(Phim::class, 'phim_id');
    }

    public function phongChieu()
    {
        return $this->belongsTo(PhongChieu::class, 'phong_chieu_id');
    }
        public function ves()
    {
        return $this->hasMany(Ve::class, 'suat_chieu_id');
    }
    
}
