<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComboDichVu extends Model
{
    protected $table = 'combo_dich_vu';

    protected $fillable = [
        'ten_combo',
        'mo_ta',
        'gia',
        'hinh_anh',
        'con_ban',
    ];
    public function veCombos()
    {
        return $this->hasMany(VeCombo::class, 'combo_dich_vu_id');
    }
}