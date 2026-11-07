<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffDefaultPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_manager_can_create_staff_with_default_or_custom_password(): void
    {
        $branch = ChiNhanh::create(['ten_chi_nhanh' => 'Rạp thử', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        foreach (['admin', 'quan_ly'] as $role) {
            $actor = NhanVien::create(['ho_ten' => $role, 'email' => $role . '@example.test',
                'password' => Hash::make('password'), 'vai_tro' => $role, 'chi_nhanh_id' => $branch->id, 'trang_thai' => 'dang_lam']);
            $this->actingAs($actor, 'staff');
            foreach (['', 'custom-password'] as $index => $password) {
                $email = $role . $index . '@example.test';
                $data = ['loai_tai_khoan' => 'nhan_vien', 'ho_ten' => 'Nhân viên mới', 'email' => $email,
                    'vai_tro' => 'thu_ngan', 'chi_nhanh_id' => $branch->id, 'trang_thai' => 'dang_lam',
                    'password' => $password, 'password_confirmation' => $password];
                $this->post(route($role === 'admin' ? 'admin.taikhoan.store' : 'staff.quanly.nhanvien.luu'), $data)
                    ->assertSessionHasNoErrors()->assertRedirect();
                $staff = NhanVien::where('email', $email)->firstOrFail();
                $this->assertTrue(Hash::check($password ?: '123456', $staff->password));
                $this->assertEquals($branch->id, $staff->chi_nhanh_id);
                $hash = $staff->password;
                $data['password'] = $data['password_confirmation'] = '';
                $url = $role === 'admin'
                    ? route('admin.taikhoan.update', ['nhan_vien', $staff->id])
                    : route('staff.quanly.nhanvien.capnhat', $staff);
                $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect();
                $this->assertSame($hash, $staff->fresh()->password);
            }
        }
    }
}
