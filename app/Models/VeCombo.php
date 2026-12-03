<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VeCombo extends Model
{
    public const TRANG_THAI_CHUAN_BI = ['dang_chuan_bi' => 'Đang chuẩn bị', 'thieu_mon' => 'Thiếu món'];

    protected $table = 've_combo';

    protected $fillable = [
        've_id',
        'combo_dich_vu_id',
        'so_luong',
        'don_gia',
        'da_giao',
        'thoi_gian_giao',
        'giao_boi_id',
    ];

    public function ve()
    {
        return $this->belongsTo(Ve::class, 've_id');
    }

    public function comboDichVu()
    {
        return $this->belongsTo(ComboDichVu::class, 'combo_dich_vu_id');
    }

    public function nguoiGiao()
    {
        return $this->belongsTo(NhanVien::class, 'giao_boi_id');
    }
}
