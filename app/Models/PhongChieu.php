<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhongChieu extends Model
{
    protected $table = 'phong_chieu';

    protected $fillable = [
        'chi_nhanh_id',
        'ten_phong',
        'suc_chua',
        'so_do_ghe',
        'trang_thai',
        'ghi_chu',
    ];

    protected $casts = [
        'so_do_ghe' => 'array',
    ];

    public function chiNhanh()
    {
        return $this->belongsTo(ChiNhanh::class, 'chi_nhanh_id');
    }
    public function ghes()
    {
        return $this->hasMany(Ghe::class, 'phong_chieu_id');
    }

    public function suatChieus()
    {
        return $this->hasMany(SuatChieu::class, 'phong_chieu_id');
    }

    public function datBaoPhongs()
    {
        return $this->hasMany(DatBaoPhong::class, 'phong_chieu_id');
    }

    public function baoTris()
    {
        return $this->hasMany(BaoTri::class, 'phong_chieu_id');
    }

    public function soDoGheChoTrinhSua(): array
    {
        if (is_array($this->so_do_ghe) && $this->so_do_ghe !== []) {
            return $this->so_do_ghe;
        }

        $maxHang = $maxCot = 0;
        $gheTheoToaDo = [];
        foreach ($this->ghes as $ghe) {
            preg_match('/^([A-Z])([0-9]+)/', $ghe->ky_hieu_ghe, $batDau);
            preg_match('/-([A-Z])([0-9]+)$/', $ghe->ky_hieu_ghe, $ketThuc);
            if (! $batDau) {
                continue;
            }
            $hangIndex = ord($batDau[1]) - 65;
            $cotBatDau = (int) $batDau[2];
            $cotKetThuc = $ketThuc ? (int) $ketThuc[2] : $cotBatDau;
            $maxHang = max($maxHang, $hangIndex + 1);
            $maxCot = max($maxCot, $cotKetThuc);
            $gheTheoToaDo[$hangIndex][$cotBatDau] = $ghe->loai_ghe === 'doi' ? 'doi' : 'thuong';
        }

        $layout = [];
        for ($hang = 0; $hang < $maxHang; $hang++) {
            $row = [];
            for ($cot = 1; $cot <= $maxCot; $cot++) {
                $type = $gheTheoToaDo[$hang][$cot] ?? 'trong';
                $row[] = ['loai_ghe' => $type];
                if ($type === 'doi') {
                    $row[] = ['loai_ghe' => 'bi_an'];
                    $cot++;
                }
            }
            $layout[] = $row;
        }
        return $layout;
    }
}
