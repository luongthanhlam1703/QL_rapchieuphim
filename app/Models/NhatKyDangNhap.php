<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NhatKyDangNhap extends Model
{
    protected $table = 'nhat_ky_dang_nhap';

    public $timestamps = false;

    protected $fillable = [
        'nhan_vien_id',
        'email',
        'ket_qua',
        'ly_do',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function nhanVien()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_id');
    }
}
