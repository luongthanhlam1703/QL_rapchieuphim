<?php

namespace Database\Seeders;

use App\Models\Phim;
use Illuminate\Database\Seeder;

class MovieFilterDataSeeder extends Seeder
{
    public function run(): void
    {
        $phims = [
            [
                'ten_phim' => 'Mua Do Ruc Ro',
                'mo_ta' => 'Cau chuyen thanh xuan Viet Nam voi nhung ngay mua ruc ro tai Da Nang.',
                'the_loai' => 'Tinh cam, Gia dinh',
                'quoc_gia' => 'Việt Nam',
                'thoi_luong' => 112,
                'dao_dien' => 'Nguyen Minh',
                'dien_vien' => 'Lan Anh, Minh Khang',
                'poster' => 'https://images.unsplash.com/photo-1517604931442-7e0c8ed2963c?auto=format&fit=crop&w=360&q=80',
                'trailer_url' => 'https://www.youtube.com',
                'ngay_khoi_chieu' => '2026-09-19',
                'trang_thai' => 'dang_chieu',
            ],
            [
                'ten_phim' => 'Canh Dong Gio',
                'mo_ta' => 'Mot bo phim Viet Nam ve gia dinh, lua chon va hanh trinh tro ve.',
                'the_loai' => 'Drama',
                'quoc_gia' => 'Việt Nam',
                'thoi_luong' => 105,
                'dao_dien' => 'Tran Hoang',
                'dien_vien' => 'Quoc Huy, Mai Phuong',
                'poster' => 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=360&q=80',
                'trailer_url' => 'https://www.youtube.com',
                'ngay_khoi_chieu' => '2026-09-25',
                'trang_thai' => 'sap_chieu',
            ],
            [
                'ten_phim' => 'Thanh Pho Mat Trang',
                'mo_ta' => 'Phim hanh dong vien tuong voi cac man ruot duoi tren thanh pho ve dem.',
                'the_loai' => 'Hanh dong, Vien tuong',
                'quoc_gia' => 'Mỹ',
                'thoi_luong' => 128,
                'dao_dien' => 'Alex Turner',
                'dien_vien' => 'Evan Cole, Mia Stone',
                'poster' => 'https://images.unsplash.com/photo-1505686994434-e3cc5abf1330?auto=format&fit=crop&w=360&q=80',
                'trailer_url' => 'https://www.youtube.com',
                'ngay_khoi_chieu' => '2026-09-28',
                'trang_thai' => 'sap_chieu',
            ],
            [
                'ten_phim' => 'Ngay Xua Co Mot Rap Chieu',
                'mo_ta' => 'Bo phim hai am ap ve mot rap chieu cu o trung tam thanh pho.',
                'the_loai' => 'Hai, Gia dinh',
                'quoc_gia' => 'Việt Nam',
                'thoi_luong' => 98,
                'dao_dien' => 'Le Bao',
                'dien_vien' => 'Hoang Nam, Thu Ha',
                'poster' => 'https://images.unsplash.com/photo-1478720568477-152d9b164e26?auto=format&fit=crop&w=360&q=80',
                'trailer_url' => 'https://www.youtube.com',
                'ngay_khoi_chieu' => '2026-10-03',
                'trang_thai' => 'sap_chieu',
            ],
        ];

        foreach ($phims as $data) {
            Phim::updateOrCreate(
                ['ten_phim' => $data['ten_phim']],
                $data
            );
        }

        Phim::whereNull('quoc_gia')->update(['quoc_gia' => 'Việt Nam']);
    }
}
