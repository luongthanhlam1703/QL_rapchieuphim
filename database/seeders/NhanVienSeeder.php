<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NhanVien;
use App\Models\ChiNhanh;
use Illuminate\Support\Facades\Hash;

class NhanVienSeeder extends Seeder
{
    public function run(): void
    {
        $matKhau = Hash::make('123456');
        $chiNhanhMacDinh = ChiNhanh::orderBy('id')->value('id');

        $nhanViens = [
            [
                'chi_nhanh_id' => null,
                'ho_ten' => 'Admin He Thong',
                'email' => 'admin@rap.com',
                'vai_tro' => 'admin',
            ],
            [
                'chi_nhanh_id' => null,
                'ho_ten' => 'Chu Rap',
                'email' => 'chu@rap.com',
                'vai_tro' => 'chu',
            ],
            [
                'chi_nhanh_id' => $chiNhanhMacDinh,
                'ho_ten' => 'Nguyen Van Quan Ly',
                'email' => 'quanly@rap.com',
                'vai_tro' => 'quan_ly',
            ],
            [
                'chi_nhanh_id' => $chiNhanhMacDinh,
                'ho_ten' => 'Le Thi Thu Ngan',
                'email' => 'thungan@rap.com',
                'vai_tro' => 'thu_ngan',
            ],
            [
                'chi_nhanh_id' => $chiNhanhMacDinh,
                'ho_ten' => 'Tran Thi Ban Ve',
                'email' => 'banve@rap.com',
                'vai_tro' => 'nhan_vien_ban_ve',
            ],
            [
                'chi_nhanh_id' => $chiNhanhMacDinh,
                'ho_ten' => 'Pham Van Dich Vu',
                'email' => 'dichvu@rap.com',
                'vai_tro' => 'nhan_vien_dich_vu',
            ],
            [
                'chi_nhanh_id' => $chiNhanhMacDinh,
                'ho_ten' => 'Hoang Van Soat Ve',
                'email' => 'soatve@rap.com',
                'vai_tro' => 'nhan_vien_soat_ve',
            ],
            [
                'chi_nhanh_id' => $chiNhanhMacDinh,
                'ho_ten' => 'Do Van Ky Thuat',
                'email' => 'kythuat@rap.com',
                'vai_tro' => 'ky_thuat_vien',
            ],
        ];

        foreach ($nhanViens as $nhanVien) {
            NhanVien::updateOrCreate(
                ['email' => $nhanVien['email']],
                $nhanVien + [
                    'password' => $matKhau,
                    'trang_thai' => 'dang_lam',
                ],
            );
        }

        $this->call(BranchStaffSeeder::class);
    }
}
