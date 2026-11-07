<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\ComboDichVu;
use App\Models\Ghe;
use App\Models\NhanVien;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Models\VeCombo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffDichVuTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_staff_without_branch_is_forbidden(): void
    {
        $nhanVien = $this->staff('nhan_vien_dich_vu');

        $this->actingAs($nhanVien, 'staff')
            ->get(route('staff.dich_vu'))
            ->assertForbidden();
    }

    public function test_other_staff_roles_cannot_open_service_page(): void
    {
        $thuNgan = $this->staff('thu_ngan', $this->branch()->id);

        $this->actingAs($thuNgan, 'staff')
            ->get(route('staff.dich_vu'))
            ->assertForbidden();
    }

    public function test_service_staff_only_sees_and_searches_paid_combos_in_their_branch(): void
    {
        $chiNhanhA = $this->branch('Chi nhanh A');
        $chiNhanhB = $this->branch('Chi nhanh B');
        $nhanVien = $this->staff('nhan_vien_dich_vu', $chiNhanhA->id);
        $comboA = $this->paidComboTicket($chiNhanhA, 'A000000001', 'a@example.test');
        $this->paidComboTicket($chiNhanhB, 'B000000001', 'b@example.test');

        $this->actingAs($nhanVien, 'staff')
            ->get(route('staff.dich_vu'))
            ->assertOk()
            ->assertSee($comboA->ve->ma_ve)
            ->assertDontSee('B000000001');

        $this->actingAs($nhanVien, 'staff')
            ->get(route('staff.dichvu.tracuu', ['ma_ve' => 'a@example.test']))
            ->assertOk()
            ->assertSee('Ma ve: A000000001');

        $this->actingAs($nhanVien, 'staff')
            ->get(route('staff.dichvu.tracuu', ['ma_ve' => 'b@example.test']))
            ->assertOk()
            ->assertSee('Khong tim thay ve');
    }

    public function test_service_staff_cannot_deliver_combo_from_another_branch(): void
    {
        $chiNhanhA = $this->branch('Chi nhanh A');
        $chiNhanhB = $this->branch('Chi nhanh B');
        $nhanVien = $this->staff('nhan_vien_dich_vu', $chiNhanhA->id);
        $comboB = $this->paidComboTicket($chiNhanhB, 'B000000002', 'b2@example.test');

        $this->actingAs($nhanVien, 'staff')
            ->patch(route('staff.dichvu.giao', $comboB))
            ->assertForbidden();
    }

    public function test_delivery_is_atomic_and_records_delivery_staff(): void
    {
        $chiNhanh = $this->branch();
        $nhanVien = $this->staff('nhan_vien_dich_vu', $chiNhanh->id);
        $veCombo = $this->paidComboTicket($chiNhanh, 'A000000003', 'a3@example.test');

        $this->actingAs($nhanVien, 'staff')
            ->patch(route('staff.dichvu.giao', $veCombo))
            ->assertRedirect();

        $this->assertDatabaseHas('ve_combo', [
            'id' => $veCombo->id,
            'da_giao' => true,
            'giao_boi_id' => $nhanVien->id,
        ]);

        $this->actingAs($nhanVien, 'staff')
            ->patch(route('staff.dichvu.giao', $veCombo))
            ->assertSessionHasErrors('loi');
    }

    public function test_manager_dashboard_shows_service_stats_by_staff(): void
    {
        $chiNhanh = $this->branch();
        $quanLy = $this->staff('quan_ly', $chiNhanh->id);
        $nhanVien = $this->staff('nhan_vien_dich_vu', $chiNhanh->id, 'Dich Vu Test');
        $veCombo = $this->paidComboTicket($chiNhanh, 'A000000004', 'a4@example.test');
        $veCombo->update([
            'da_giao' => true,
            'thoi_gian_giao' => now(),
            'giao_boi_id' => $nhanVien->id,
        ]);

        $this->actingAs($quanLy, 'staff')
            ->get(route('staff.quan_ly'))
            ->assertOk()
            ->assertSee('Dịch vụ theo nhân viên')
            ->assertSee('Dich Vu Test');
    }

    private function branch(string $name = 'Chi nhanh Demo'): ChiNhanh
    {
        return ChiNhanh::create([
            'ten_chi_nhanh' => $name . uniqid(),
            'dia_chi' => 'Da Nang',
            'trang_thai' => 'hoat_dong',
        ]);
    }

    private function staff(string $role, ?int $branchId = null, string $name = 'Nhan Vien Test'): NhanVien
    {
        $staff = NhanVien::create([
            'chi_nhanh_id' => $branchId,
            'ho_ten' => $name . uniqid(),
            'email' => $role . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'vai_tro' => $role,
            'trang_thai' => 'dang_lam',
        ]);
        if ($branchId && $staff->canPhanCa()) {
            \App\Models\PhanCa::create([
                'chi_nhanh_id' => $branchId, 'nhan_vien_id' => $staff->id,
                'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '00:00:00',
                'gio_ket_thuc' => '23:59:59', 'trang_thai' => 'di_lam', 'bat_dau_thuc_te' => now(),
            ]);
        }

        return $staff;
    }

    private function paidComboTicket(ChiNhanh $chiNhanh, string $maVe, string $email): VeCombo
    {
        $phim = Phim::create([
            'ten_phim' => 'Demo Movie ' . uniqid(),
            'the_loai' => 'Drama',
            'thoi_luong' => 120,
            'trang_thai' => 'dang_chieu',
        ]);
        $phong = PhongChieu::create([
            'chi_nhanh_id' => $chiNhanh->id,
            'ten_phong' => 'P1',
            'suc_chua' => 10,
            'trang_thai' => 'hoat_dong',
        ]);
        $ghe = Ghe::create([
            'phong_chieu_id' => $phong->id,
            'ky_hieu_ghe' => 'A1',
            'loai_ghe' => 'thuong',
            'gia_them' => 0,
        ]);
        $suatChieu = SuatChieu::create([
            'phim_id' => $phim->id,
            'phong_chieu_id' => $phong->id,
            'ngay_chieu' => now()->toDateString(),
            'gio_bat_dau' => '20:00:00',
            'gio_ket_thuc' => '22:00:00',
            'gia_ve_goc' => 90000,
        ]);
        $ve = Ve::create([
            'suat_chieu_id' => $suatChieu->id,
            'ghe_id' => $ghe->id,
            'ma_ve' => $maVe,
            'tong_tien' => 140000,
            'trang_thai' => 'da_thanh_toan',
            'nguon_dat' => 'online',
            'khach_email' => $email,
            'khach_so_dien_thoai' => '0900000000',
            'da_soat_ve' => false,
        ]);
        $combo = ComboDichVu::create([
            'ten_combo' => 'Combo Test',
            'gia' => 50000,
            'con_ban' => true,
        ]);

        return VeCombo::create([
            've_id' => $ve->id,
            'combo_dich_vu_id' => $combo->id,
            'so_luong' => 2,
            'don_gia' => 50000,
        ])->load('ve');
    }
}
