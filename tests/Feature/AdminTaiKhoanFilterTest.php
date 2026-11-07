<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTaiKhoanFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_search_and_sidebar_role_are_combined_and_reset_keeps_role(): void
    {
        $branch = ChiNhanh::create(['ten_chi_nhanh' => 'Rạp A', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        $other = ChiNhanh::create(['ten_chi_nhanh' => 'Rạp B', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        $admin = NhanVien::create(['ho_ten' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('password'),
            'vai_tro' => 'admin', 'trang_thai' => 'dang_lam']);
        $target = null;
        foreach ([[$branch->id, 'nhan_vien_ban_ve'], [$other->id, 'nhan_vien_ban_ve'], [$branch->id, 'thu_ngan']] as $index => [$branchId, $role]) {
            $staff = NhanVien::create(['ho_ten' => 'Tên cần tìm ' . $index, 'email' => 'staff' . $index . '@example.test',
                'so_dien_thoai' => '090000000' . $index, 'password' => bcrypt('password'),
                'vai_tro' => $role, 'chi_nhanh_id' => $branchId, 'trang_thai' => 'dang_lam']);
            $target ??= $staff;
        }
        $this->actingAs($admin, 'staff');
        foreach (['Tên cần tìm', '@example.test', '090000000'] as $search) {
            $this->get(route('admin.taikhoan.index', ['vai_tro' => 'nhan_vien_ban_ve', 'chi_nhanh_id' => $branch->id, 'q' => $search]))
                ->assertOk()
                ->assertViewHas('taiKhoans', fn ($rows) => $rows->pluck('id')->all() === [$target->id])
                ->assertSee('name="chi_nhanh_id"', false)
                ->assertSee('Rạp A')->assertSee('Rạp B')
                ->assertDontSee('<select name="loai"', false)
                ->assertDontSee('<select name="vai_tro"', false)
                ->assertSee('href="' . route('admin.taikhoan.index', ['vai_tro' => 'nhan_vien_ban_ve']) . '">Làm mới', false);
        }
    }
}
