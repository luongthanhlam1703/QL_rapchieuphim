<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NhatKyQuanTri extends Model
{
    protected $table = 'nhat_ky_quan_tri';

    protected $guarded = ['id'];

    protected $casts = ['truoc' => 'array', 'sau' => 'array'];

    public const DOI_TUONG = [
        'nhan_vien' => 'Quyền và tài khoản nội bộ',
        'chi_nhanh' => 'Chi nhánh',
        'phong_chieu' => 'Phòng chiếu',
        'suat_chieu' => 'Lịch chiếu',
        've' => 'Hủy vé đặc cách',
    ];
}
