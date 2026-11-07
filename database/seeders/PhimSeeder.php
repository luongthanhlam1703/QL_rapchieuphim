<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Phim;

class PhimSeeder extends Seeder
{
    public function run(): void
    {
        Phim::create([
            'ten_phim' => 'Avengers: Kỷ Nguyên Mới',
            'mo_ta' => 'Phim hành động siêu anh hùng.',
            'the_loai' => 'Hành động',
            'thoi_luong' => 130,
            'dao_dien' => 'Russo Brothers',
            'dien_vien' => 'Robert Downey Jr, Chris Evans',
            'ngay_khoi_chieu' => now(),
            'trang_thai' => 'dang_chieu',
        ]);

        Phim::create([
            'ten_phim' => 'Doraemon: Nobita và Vùng Đất Lý Tưởng',
            'mo_ta' => 'Phim hoạt hình thiếu nhi.',
            'the_loai' => 'Hoạt hình',
            'thoi_luong' => 110,
            'dao_dien' => 'Fujiko F. Fujio',
            'dien_vien' => 'Lồng tiếng Việt',
            'ngay_khoi_chieu' => now(),
            'trang_thai' => 'sap_chieu',
        ]);
    }
}