<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ChiNhanhSeeder::class,
            PhimSeeder::class,
            PhongChieuSeeder::class,
            GheSeeder::class,
            SuatChieuSeeder::class,
            NhanVienSeeder::class,
            ComboDichVuSeeder::class,
        ]);
    }
}