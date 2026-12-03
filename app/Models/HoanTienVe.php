<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HoanTienVe extends Model
{
    protected $table = 'hoan_tien_ve';
    protected $guarded = ['id'];
    public $timestamps = false;
    public function phieu() { return $this->belongsTo(HoanTienTaiQuay::class, 'hoan_tien_tai_quay_id'); }
}
