<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChotCaThuNgan extends Model
{
    protected $table = 'chot_ca_thu_ngan';

    protected $guarded = ['id'];

    protected $casts = ['so_he_thong' => 'array', 'so_thuc_te' => 'array', 'xac_nhan_luc' => 'datetime'];

    public function nguoiXacNhan()
    {
        return $this->belongsTo(NhanVien::class, 'xac_nhan_boi');
    }
}
