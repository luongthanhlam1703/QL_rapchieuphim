<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HoanTienTaiQuay extends Model
{
    protected $table = 'hoan_tien_tai_quay';
    protected $guarded = ['id'];
    public function chiTiets() { return $this->hasMany(HoanTienVe::class); }
}
