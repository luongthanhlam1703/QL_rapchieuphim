<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ComboDichVu;

class ComboDichVuSeeder extends Seeder
{
    public function run(): void
    {
        ComboDichVu::create(['ten_combo' => 'Bắp rang bơ (lớn)', 'gia' => 45000, 'con_ban' => true]);
        ComboDichVu::create(['ten_combo' => 'Nước ngọt (lớn)', 'gia' => 25000, 'con_ban' => true]);
        ComboDichVu::create(['ten_combo' => 'Combo Bắp + Nước', 'gia' => 65000, 'con_ban' => true]);
    }
}