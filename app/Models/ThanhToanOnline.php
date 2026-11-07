<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThanhToanOnline extends Model
{
    protected $table = 'thanh_toan_online';

    protected $fillable = [
        'user_id',
        'guest_session_id',
        'khach_ten',
        'khach_email',
        'khach_so_dien_thoai',
        'ma_don',
        'cong_thanh_toan',
        've_ids',
        'tong_tien',
        'ma_giam_gia',
        'tong_tien_goc',
        'tien_giam',
        'trang_thai',
        'du_lieu_gui',
        'du_lieu_nhan',
        'thanh_toan_luc',
    ];

    protected $casts = [
        've_ids' => 'array',
        'du_lieu_gui' => 'array',
        'du_lieu_nhan' => 'array',
        'thanh_toan_luc' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
