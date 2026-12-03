<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaoTri extends Model
{
    protected $table = 'bao_tri';

    protected $fillable = [
        'phong_chieu_id',
        'ghe_id',
        'nhan_vien_bao_id',
        'nhan_vien_xu_ly_id',
        'quan_ly_xac_nhan_id',
        'quan_ly_mo_lai_id',
        'tieu_de',
        'mo_ta',
        'muc_do',
        'trang_thai',
        'thoi_gian_bao',
        'thoi_gian_hoan_tat',
        'xac_nhan_tam_dung_luc',
        'mo_lai_luc',
        'ly_do_tu_choi',
        'nhan_sua_luc',
        'ghi_chu_sua',
    ];

    protected $casts = [
        'thoi_gian_bao' => 'datetime',
        'thoi_gian_hoan_tat' => 'datetime',
        'xac_nhan_tam_dung_luc' => 'datetime',
        'mo_lai_luc' => 'datetime',
        'nhan_sua_luc' => 'datetime',
    ];

    public function phongChieu()
    {
        return $this->belongsTo(PhongChieu::class, 'phong_chieu_id');
    }

    public function ghe()
    {
        return $this->belongsTo(Ghe::class, 'ghe_id');
    }

    public function nhanVienBao()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_bao_id');
    }

    public function nhanVienXuLy()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_xu_ly_id');
    }

    public function quanLyXacNhan()
    {
        return $this->belongsTo(NhanVien::class, 'quan_ly_xac_nhan_id');
    }

    public function quanLyMoLai()
    {
        return $this->belongsTo(NhanVien::class, 'quan_ly_mo_lai_id');
    }
}
