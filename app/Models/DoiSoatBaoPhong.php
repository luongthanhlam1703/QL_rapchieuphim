<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoiSoatBaoPhong extends Model
{
    protected $table = 'doi_soat_bao_phong';

    protected $guarded = ['id'];

    protected $casts = ['phat_sinh_luc' => 'datetime', 'da_hoan_phat_sinh_luc' => 'datetime'];

    public const KET_QUA = [
        'khong_thu' => 'Đã xác minh không thu tiền',
        'da_hoan' => 'Đã hoàn giao dịch ngoài hệ thống',
        'da_thu' => 'Đã xác minh thu tiền',
    ];
}
