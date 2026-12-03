<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class DatBaoPhong extends Model
{
    protected $table = 'dat_bao_phong';

    protected $guarded = ['id'];

    protected $casts = [
        'mong_muon_bat_dau' => 'datetime', 'mong_muon_ket_thuc' => 'datetime',
        'bat_dau' => 'datetime', 'ket_thuc' => 'datetime', 'han_thanh_toan' => 'datetime',
        'chap_nhan_luc' => 'datetime', 'don_doan_luc' => 'datetime',
        'tong_tien' => 'integer', 'da_thu' => 'integer', 'da_hoan' => 'integer', 'huy_luc' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'ma_don';
    }

    public function chiNhanh()
    {
        return $this->belongsTo(ChiNhanh::class);
    }

    public function phongChieu()
    {
        return $this->belongsTo(PhongChieu::class);
    }

    public function thanhToans()
    {
        return $this->hasMany(ThanhToanBaoPhong::class);
    }

    public function scopeGiuPhong(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->whereIn('trang_thai', ['da_xac_nhan', 'hoan_thanh'])
            ->orWhere(fn (Builder $query) => $query->where('trang_thai', 'cho_thanh_toan')
                ->where('han_thanh_toan', '>', now())));
    }

    public function trangThaiHienThi(): string
    {
        return match ($this->trang_thai) {
            'cho_duyet' => 'Chờ duyệt',
            'cho_thanh_toan' => $this->han_thanh_toan->isPast() ? 'Hết hạn giữ phòng' : 'Chờ thanh toán',
            'da_xac_nhan' => 'Đã xác nhận đặt phòng',
            'hoan_thanh' => 'Hoàn thành',
            'tu_choi' => 'Đã từ chối',
            'da_huy' => 'Đã hủy',
        };
    }

    public function urlKhach(string $route = 'baophong.show'): string
    {
        return $this->user_id
            ? route($route, $this)
            : URL::signedRoute($route, ['datBaoPhong' => $this]);
    }
}
