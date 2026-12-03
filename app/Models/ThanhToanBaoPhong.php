<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class ThanhToanBaoPhong extends Model
{
    protected $table = 'thanh_toan_bao_phong';

    protected $guarded = ['id'];

    protected $casts = [
        'da_thu_luc' => 'datetime', 'online_het_han' => 'datetime',
        'can_doi_soat_luc' => 'datetime', 'so_tien' => 'integer',
    ];

    public function datBaoPhong()
    {
        return $this->belongsTo(DatBaoPhong::class);
    }

    public function doiSoats()
    {
        return $this->hasMany(DoiSoatBaoPhong::class, 'thanh_toan_bao_phong_id');
    }

    public function scopeCanDoiSoat(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->whereNull('da_thu_luc')->whereNotNull('ma_online')
                ->where(fn (Builder $q) => $q->whereNotNull('can_doi_soat_luc')->orWhere('online_het_han', '<=', now()))
                ->whereDoesntHave('doiSoats', fn (Builder $q) => $q->whereColumn('doi_soat_bao_phong.ma_online', 'thanh_toan_bao_phong.ma_online')))
            ->orWhereHas('doiSoats', fn (Builder $q) => $q->whereNotNull('phat_sinh_luc')->whereNull('da_hoan_phat_sinh_luc')));
    }

    public function canDoiSoatGiaoDichHienTai(): bool
    {
        return ! $this->da_thu_luc && $this->ma_online && ($this->can_doi_soat_luc || $this->online_het_han?->lte(now()))
            && ! $this->doiSoats->contains('ma_online', $this->ma_online);
    }

    public function tenKhoanThu(): string
    {
        return match ($this->loai) {
            'coc' => 'Tiền cọc',
            'con_lai' => 'Phần còn lại',
            'toan_bo' => 'Toàn bộ',
        };
    }
}
