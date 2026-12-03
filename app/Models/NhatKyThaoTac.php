<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NhatKyThaoTac extends Model
{
    protected $table = 'nhat_ky_thao_tac';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['truoc' => 'array', 'sau' => 'array'];

    public const HANH_DONG = [
        'phan_ca.tao' => 'Tạo ca', 'phan_ca.sua' => 'Sửa ca', 'phan_ca.xoa' => 'Xóa ca',
        'yeu_cau_ca.duyet' => 'Duyệt yêu cầu ca', 'yeu_cau_ca.tu_choi' => 'Từ chối yêu cầu ca',
        'nhan_vien.tao' => 'Thêm nhân viên', 'nhan_vien.sua' => 'Sửa nhân viên',
        'nhan_vien.doi_trang_thai' => 'Đổi trạng thái nhân viên',
    ];

    public function nguoiThucHien()
    {
        return $this->belongsTo(NhanVien::class, 'nguoi_thuc_hien_id');
    }

    public function nhanVienLienQuan()
    {
        return $this->belongsTo(NhanVien::class, 'nhan_vien_lien_quan_id');
    }
}
