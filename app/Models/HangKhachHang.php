<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HangKhachHang extends Model
{
    protected $table = 'hang_khach_hang';

    protected $fillable = [
        'ma_hang',
        'ten_hang',
        'muc_chi_tieu_tu',
        'muc_chi_tieu_den',
        'mo_ta',
        'thu_tu',
        'dang_hoat_dong',
        'giam_gia_dau_thang_phan_tram',
        'giam_gia_dau_thang_toi_da',
    ];

    protected $casts = [
        'dang_hoat_dong' => 'boolean',
        'muc_chi_tieu_tu' => 'integer',
        'muc_chi_tieu_den' => 'integer',
        'giam_gia_dau_thang_phan_tram' => 'integer',
        'giam_gia_dau_thang_toi_da' => 'integer',
    ];

    public static function timTheoChiTieu(int $tongTien): ?self
    {
        return self::where('dang_hoat_dong', true)
            ->where('muc_chi_tieu_tu', '<=', $tongTien)
            ->where(function ($query) use ($tongTien): void {
                $query->whereNull('muc_chi_tieu_den')
                    ->orWhere('muc_chi_tieu_den', '>=', $tongTien);
            })
            ->orderByDesc('muc_chi_tieu_tu')
            ->first();
    }

    public static function hangTiepTheo(int $tongTien): ?self
    {
        return self::where('dang_hoat_dong', true)
            ->where('muc_chi_tieu_tu', '>', $tongTien)
            ->orderBy('muc_chi_tieu_tu')
            ->first();
    }
}
