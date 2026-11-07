<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuanLyNhanVienTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_only_sees_staff_in_their_branch(): void
    {
        $chiNhanhA = $this->branch('Chi nhanh A');
        $chiNhanhB = $this->branch('Chi nhanh B');
        $quanLy = $this->staff('quan_ly', $chiNhanhA->id, 'Quan Ly A', 'quanly-a@example.test');
        $nhanVienA = $this->staff('thu_ngan', $chiNhanhA->id, 'Thu Ngan A', 'thungan-a@example.test');
        $nhanVienB = $this->staff('thu_ngan', $chiNhanhB->id, 'Thu Ngan B', 'thungan-b@example.test');

        $this->actingAs($quanLy, 'staff')
            ->get(route('staff.quanly.nhanvien.danhsach'))
            ->assertOk()
            ->assertSee($nhanVienA->ho_ten)
            ->assertDontSee($nhanVienB->ho_ten);
    }

    public function test_manager_cannot_edit_staff_from_another_branch(): void
    {
        $chiNhanhA = $this->branch('Chi nhanh A');
        $chiNhanhB = $this->branch('Chi nhanh B');
        $quanLy = $this->staff('quan_ly', $chiNhanhA->id, 'Quan Ly A', 'quanly-a@example.test');
        $nhanVienB = $this->staff('thu_ngan', $chiNhanhB->id, 'Thu Ngan B', 'thungan-b@example.test');

        $this->actingAs($quanLy, 'staff')
            ->get(route('staff.quanly.nhanvien.sua', $nhanVienB))
            ->assertForbidden();
    }

    public function test_manager_can_create_staff_in_their_branch_with_hashed_password(): void
    {
        $chiNhanh = $this->branch();
        $quanLy = $this->staff('quan_ly', $chiNhanh->id, 'Quan Ly', 'quanly@example.test');

        $this->actingAs($quanLy, 'staff')
            ->post(route('staff.quanly.nhanvien.luu'), [
                'ho_ten' => 'Nhan Vien Moi',
                'email' => 'nhanvien-moi@example.test',
                'password' => 'secret123',
                'so_dien_thoai' => '0900000000',
                'vai_tro' => 'nhan_vien_ban_ve',
                'trang_thai' => 'dang_lam',
            ])
            ->assertRedirect(route('staff.quanly.nhanvien.danhsach'));

        $nhanVien = NhanVien::where('email', 'nhanvien-moi@example.test')->firstOrFail();

        $this->assertSame($chiNhanh->id, $nhanVien->chi_nhanh_id);
        $this->assertTrue(Hash::check('secret123', $nhanVien->password));
    }

    public function test_update_keeps_existing_password_when_blank(): void
    {
        $chiNhanh = $this->branch();
        $quanLy = $this->staff('quan_ly', $chiNhanh->id, 'Quan Ly', 'quanly@example.test');
        $nhanVien = $this->staff('thu_ngan', $chiNhanh->id, 'Thu Ngan', 'thungan@example.test');
        $matKhauCu = $nhanVien->password;

        $this->actingAs($quanLy, 'staff')
            ->put(route('staff.quanly.nhanvien.capnhat', $nhanVien), [
                'ho_ten' => 'Thu Ngan Da Sua',
                'email' => 'thungan@example.test',
                'password' => '',
                'so_dien_thoai' => '0911111111',
                'vai_tro' => 'thu_ngan',
                'trang_thai' => 'dang_lam',
            ])
            ->assertRedirect(route('staff.quanly.nhanvien.danhsach'));

        $nhanVien->refresh();

        $this->assertSame('Thu Ngan Da Sua', $nhanVien->ho_ten);
        $this->assertSame($matKhauCu, $nhanVien->password);
    }

    private function branch(string $name = 'Chi nhanh Test'): ChiNhanh
    {
        return ChiNhanh::create([
            'ten_chi_nhanh' => $name,
            'dia_chi' => 'Dia chi test',
            'so_dien_thoai' => '0900000000',
            'trang_thai' => 'hoat_dong',
        ]);
    }

    private function staff(string $role, int $branchId, string $name, string $email): NhanVien
    {
        return NhanVien::create([
            'chi_nhanh_id' => $branchId,
            'ho_ten' => $name,
            'email' => $email,
            'password' => Hash::make('123456'),
            'so_dien_thoai' => '0900000000',
            'vai_tro' => $role,
            'trang_thai' => 'dang_lam',
        ]);
    }
}
