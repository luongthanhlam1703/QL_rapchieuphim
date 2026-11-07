<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SuatChieu;

class SuatChieuSeeder extends Seeder
{
    public function run(): void
    {
        SuatChieu::create([
            'phim_id' => 1,
            'phong_chieu_id' => 1,
            'ngay_chieu' => now()->addDay(),
            'gio_bat_dau' => '19:00:00',
            'gio_ket_thuc' => '21:10:00',
            'gia_ve_goc' => 80000,
        ]);

        SuatChieu::create([
            'phim_id' => 1,
            'phong_chieu_id' => 2,
            'ngay_chieu' => now()->addDay(),
            'gio_bat_dau' => '20:00:00',
            'gio_ket_thuc' => '22:10:00',
            'gia_ve_goc' => 90000,
        ]);
    }
}