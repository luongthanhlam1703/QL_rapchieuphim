<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ve extends Model
{
    protected $table = 've';

    protected $fillable = [
        'user_id',
        'guest_session_id',
        'khach_ten',
        'khach_email',
        'khach_so_dien_thoai',
        'so_dien_thoai_khach',
        'suat_chieu_id',
        'ghe_id',
        'ma_ve',
        'ma_dat_ve',
        'tong_tien',
        'trang_thai',
        'nguon_dat',
        'loai_khach',
        'bill_ten_rap',
        'bill_dia_chi_rap',
        'bill_hotline_rap',
        'bill_ten_khach',
        'bill_email',
        'bill_sdt',
        'bill_ten_phim',
        'bill_ngay_chieu',
        'bill_gio_chieu',
        'bill_phong_chieu',
        'bill_ghe_ngoi',
        'bill_loai_ve',
        'bill_tien_ve',
        'bill_tien_combo',
        'bill_tien_giam',
        'bill_tong_tien',
        'bill_phuong_thuc',
        'bill_trang_thai_thanh_toan',
        'bill_ngay_giao_dich',
        'giu_den',
        'da_soat_ve',
        'soat_luc',
        'soat_boi',
        'ly_do_huy',
        'huy_boi',
        'huy_luc',
        'ban_boi_id',
        'thu_boi_id',
        'thu_luc',
        'soat_boi_id',
    ];

    protected $casts = [
        'giu_den' => 'datetime',
        'bill_ngay_chieu' => 'date',
        'bill_ngay_giao_dich' => 'datetime',
        'huy_luc' => 'datetime',
        'thu_luc' => 'datetime',
        'da_soat_ve' => 'boolean',
        'soat_luc' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function suatChieu()
    {
        return $this->belongsTo(SuatChieu::class, 'suat_chieu_id');
    }

    public function ghe()
    {
        return $this->belongsTo(Ghe::class, 'ghe_id');
    }
    public function veCombos()
    {
        return $this->hasMany(VeCombo::class, 've_id');
    }

    public function nguoiBan()
    {
        return $this->belongsTo(NhanVien::class, 'ban_boi_id');
    }

    public function nguoiThu()
    {
        return $this->belongsTo(NhanVien::class, 'thu_boi_id');
    }

    public function nguoiSoat()
    {
        return $this->belongsTo(NhanVien::class, 'soat_boi_id');
    }
}
