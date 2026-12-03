<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PhieuHoanTien extends Model
{
    public const TRANG_THAI = [
        'cho_xu_ly' => 'Chờ xử lý',
        'dang_xu_ly' => 'Đang xử lý',
        'da_hoan' => 'Đã hoàn',
        'tu_choi' => 'Bị từ chối',
    ];

    protected $table = 'phieu_hoan_tien';
    protected $guarded = ['id'];
    protected $hidden = ['anh_minh_chung'];
    protected $casts = ['nhan_xu_ly_luc' => 'datetime', 'hoan_tat_luc' => 'datetime'];

    public function ve()
    {
        return $this->belongsTo(Ve::class);
    }

    public function vesNhom()
    {
        return $this->hasMany(Ve::class, 'phieu_hoan_tien_nhom_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function nhanVienXuLy()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_xu_ly_id');
    }

    public function scopeCanXuLy(Builder $query): Builder
    {
        return $query->whereIn('trang_thai', ['cho_xu_ly', 'dang_xu_ly']);
    }

    public function tenTrangThai(): string
    {
        return self::TRANG_THAI[$this->trang_thai];
    }
}
