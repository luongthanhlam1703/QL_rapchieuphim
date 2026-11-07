<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBranchNumberingTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_remain_contiguous_across_pages_after_deletion_and_addition(): void
    {
        $admin = NhanVien::create(['ho_ten' => 'Admin', 'email' => 'admin@example.test',
            'password' => bcrypt('password'), 'vai_tro' => 'admin', 'trang_thai' => 'dang_lam']);
        foreach (range(1, 13) as $index) {
            ChiNhanh::forceCreate(['id' => $index * 2, 'ten_chi_nhanh' => 'Rạp ' . $index,
                'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        }
        $this->actingAs($admin, 'staff');
        $response = $this->get(route('admin.chinhanh.index', ['page' => 2]))->assertOk()
            ->assertViewHas('tongSoChiNhanh', 13)
            ->assertViewHas('chiNhanhs', fn ($rows) => $rows->pluck('id')->all() === [22, 24, 26]);
        preg_match_all('/<tr>\s*<td>(\d+)<\/td>/', $response->getContent(), $matches);
        $this->assertSame(['11', '12', '13'], $matches[1]);

        $this->delete(route('admin.chinhanh.destroy', 10))->assertRedirect(route('admin.chinhanh.index'));
        $new = ChiNhanh::create(['ten_chi_nhanh' => 'Rạp mới', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        $response = $this->get(route('admin.chinhanh.index', ['page' => 2]))->assertOk()
            ->assertViewHas('tongSoChiNhanh', 13)
            ->assertViewHas('chiNhanhs', fn ($rows) => $rows->pluck('id')->all() === [24, 26, $new->id]);
        preg_match_all('/<tr>\s*<td>(\d+)<\/td>/', $response->getContent(), $matches);
        $this->assertSame(['11', '12', '13'], $matches[1]);
        $this->assertDatabaseHas('chi_nhanh', ['id' => 24, 'ten_chi_nhanh' => 'Rạp 12']);
    }
}
