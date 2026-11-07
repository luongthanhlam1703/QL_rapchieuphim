<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ChiNhanhKhuVucSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DaNangCinemaSeeder::class);
    }
}