<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ChiNhanhSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DaNangCinemaSeeder::class);
    }
}