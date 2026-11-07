<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PhongChieu;
use App\Models\Ghe;

class GheSeeder extends Seeder
{
    public function run(): void
    {
        $hangGhe = ['A', 'B', 'C', 'D'];

        foreach (PhongChieu::all() as $phong) {
            foreach ($hangGhe as $hang) {
                for ($so = 1; $so <= 5; $so++) {
                    $loai = $hang === 'D' ? 'vip' : 'thuong';
                    $phuThu = $loai === 'vip' ? 20000 : 0;

                    Ghe::create([
                        'phong_chieu_id' => $phong->id,
                        'ky_hieu_ghe' => $hang . $so,
                        'loai_ghe' => $loai,
                        'gia_them' => $phuThu,
                    ]);
                }
            }
        }
    }
}