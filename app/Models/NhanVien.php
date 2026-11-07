<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class NhanVien extends Authenticatable
{
    use Notifiable;

    public function canPhanCa(): bool
    {
        return in_array($this->vai_tro, ['thu_ngan', 'nhan_vien_ban_ve', 'nhan_vien_dich_vu', 'nhan_vien_soat_ve', 'ky_thuat_vien'], true);
    }

    public function dangTrongCa(): bool
    {
        $hienTai = now();

        return $this->phanCas()
            ->where('chi_nhanh_id', $this->chi_nhanh_id)
            ->whereDate('ngay_lam', $hienTai->toDateString())
            ->where('trang_thai', 'di_lam')
            ->whereNotNull('bat_dau_thuc_te')
            ->whereNull('ket_thuc_thuc_te')
            ->where('gio_bat_dau', '<=', $hienTai->format('H:i:s'))
            ->where('gio_ket_thuc', '>', $hienTai->format('H:i:s'))
            ->exists();
    }

    protected $table = 'nhan_vien';

    protected $fillable = [
        'chi_nhanh_id',
        'ho_ten',
        'email',
        'password',
        'so_dien_thoai',
        'vai_tro',
        'trang_thai',
        'dang_nhap_cuoi_luc',
        'hoat_dong_cuoi_luc',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'dang_nhap_cuoi_luc' => 'datetime',
        'hoat_dong_cuoi_luc' => 'datetime',
    ];

    public function chiNhanh()
    {
        return $this->belongsTo(ChiNhanh::class, 'chi_nhanh_id');
    }

    public function baoTrisDaBao()
    {
        return $this->hasMany(BaoTri::class, 'nhan_vien_bao_id');
    }

    public function phanCas()
    {
        return $this->hasMany(PhanCa::class, 'nhan_vien_id');
    }

    public function nhatKyDangNhap()
    {
        return $this->hasMany(NhatKyDangNhap::class, 'nhan_vien_id');
    }

    public function nhatKyDangXuatGanNhat()
    {
        return $this->hasOne(NhatKyDangNhap::class, 'nhan_vien_id')
            ->where('ket_qua', 'dang_xuat')
            ->latestOfMany('created_at');
    }

    public function dangOnline(): bool
    {
        return $this->hoat_dong_cuoi_luc
            && $this->hoat_dong_cuoi_luc->greaterThanOrEqualTo(now()->subMinutes(5));
    }

    public function mocRoiGanNhat()
    {
        return $this->nhatKyDangXuatGanNhat?->created_at ?: $this->hoat_dong_cuoi_luc;
    }
}
