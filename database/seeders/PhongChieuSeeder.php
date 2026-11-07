<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PhongChieu;
use App\Models\ChiNhanh;

class PhongChieuSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ChiNhanh::orderBy('id')->take(2)->get() as $index => $branch) {
            foreach (range(1, $index === 0 ? 2 : 1) as $number) {
                PhongChieu::firstOrCreate(
                    ['chi_nhanh_id' => $branch->id, 'ten_phong' => 'Phòng ' . $number],
                    ['suc_chua' => 20, 'trang_thai' => 'hoat_dong']
                );
            }
        }
    }
}
