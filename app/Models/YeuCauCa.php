<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YeuCauCa extends Model
{
    protected $table = 'yeu_cau_ca';

    protected $guarded = ['id'];

    protected $casts = ['ca_goc' => 'array', 'duyet_luc' => 'datetime'];

    public function nhanVien()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_id');
    }

    public function nhanVienThay()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_thay_id');
    }

    public function phanCa()
    {
        return $this->belongsTo(PhanCa::class, 'phan_ca_id');
    }

    public function nguoiDuyet()
    {
        return $this->belongsTo(NhanVien::class, 'nguoi_duyet_id');
    }
}
