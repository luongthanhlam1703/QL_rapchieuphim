<?php

namespace Tests\Feature;

use App\Models\BaoTri;
use App\Models\ChiNhanh;
use App\Models\Ghe;
use App\Models\NhanVien;
use App\Models\PhongChieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffKyThuatTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_technician_who_claimed_can_submit_the_repair_result(): void
    {
        $rap = $this->branch();
        $phong = $this->room($rap);
        $baoTri = $this->report($phong, null, 'Sự cố chờ nhận');
        $baoTri->update(['trang_thai' => 'dang_xu_ly']);
        $kyThuat = $this->staff('ky_thuat_vien', $rap->id);
        $dongNghiep = $this->staff('ky_thuat_vien', $rap->id);
        $url = route('staff.kythuat.trangthai', $baoTri);
        $this->actingAs($kyThuat, 'staff')->patch($url, ['trang_thai' => 'nhan_sua'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($kyThuat->id, $baoTri->fresh()->nhan_vien_xu_ly_id);
        $this->actingAs($dongNghiep, 'staff')->patch($url, ['trang_thai' => 'da_sua', 'ghi_chu_sua' => 'Thử ghi'])->assertSessionHasErrors('loi');
        $this->actingAs($kyThuat, 'staff')->patchJson($url, ['trang_thai' => 'da_sua'])->assertUnprocessable()->assertJsonValidationErrors('ghi_chu_sua');
        $this->patch($url, ['trang_thai' => 'da_sua', 'ghi_chu_sua' => 'Đã kiểm tra lại thiết bị'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('da_sua', $baoTri->fresh()->trang_thai);
        $this->assertSame('Đã kiểm tra lại thiết bị', $baoTri->fresh()->ghi_chu_sua);
    }

    public function test_technician_without_branch_is_forbidden(): void
    {
        $kyThuat = $this->staff('ky_thuat_vien');

        $this->actingAs($kyThuat, 'staff')
            ->get(route('staff.ky_thuat'))
            ->assertForbidden();
    }

    public function test_other_staff_roles_cannot_open_technician_page(): void
    {
        $thuNgan = $this->staff('thu_ngan', $this->branch()->id);

        $this->actingAs($thuNgan, 'staff')
            ->get(route('staff.ky_thuat'))
            ->assertForbidden();
    }

    public function test_technician_only_sees_reports_rooms_and_seats_in_their_branch(): void
    {
        $chiNhanhA = $this->branch('Chi nhanh A');
        $chiNhanhB = $this->branch('Chi nhanh B');
        $phongA = $this->room($chiNhanhA, 'Phong A');
        $phongB = $this->room($chiNhanhB, 'Phong B');
        $gheA = $this->seat($phongA, 'A1');
        $this->seat($phongB, 'B1');
        $this->report($phongA, $gheA, 'Loi A');
        $this->report($phongB, null, 'Loi B');
        $kyThuat = $this->staff('ky_thuat_vien', $chiNhanhA->id);

        $this->actingAs($kyThuat, 'staff')
            ->get(route('staff.ky_thuat'))
            ->assertOk()
            ->assertSee('Loi A')
            ->assertDontSee('Loi B');

        $this->actingAs($kyThuat, 'staff')
            ->get(route('staff.kythuat.tao'))
            ->assertOk()
            ->assertSee('Phong A')
            ->assertSee('A1')
            ->assertDontSee('Phong B')
            ->assertDontSee('B1');
    }

    public function test_technician_creates_report_waiting_for_manager_confirmation(): void
    {
        $chiNhanh = $this->branch();
        $phong = $this->room($chiNhanh);
        $ghe = $this->seat($phong);
        $kyThuat = $this->staff('ky_thuat_vien', $chiNhanh->id);

        $this->actingAs($kyThuat, 'staff')
            ->post(route('staff.kythuat.luu'), [
                'phong_chieu_id' => $phong->id,
                'ghe_id' => $ghe->id,
                'tieu_de' => 'Ghe hong',
                'mo_ta' => 'Can sua',
                'muc_do' => 'vua',
            ])
            ->assertRedirect(route('staff.ky_thuat'));

        $this->assertDatabaseHas('bao_tri', [
            'phong_chieu_id' => $phong->id,
            'ghe_id' => $ghe->id,
            'nhan_vien_bao_id' => $kyThuat->id,
            'tieu_de' => 'Ghe hong',
            'trang_thai' => 'moi',
        ]);
        $this->assertDatabaseHas('phong_chieu', [
            'id' => $phong->id,
            'trang_thai' => 'hoat_dong',
        ]);
    }

    public function test_technician_cannot_update_report_from_another_branch(): void
    {
        $chiNhanhA = $this->branch('Chi nhanh A');
        $chiNhanhB = $this->branch('Chi nhanh B');
        $kyThuat = $this->staff('ky_thuat_vien', $chiNhanhA->id);
        $baoTriB = $this->report($this->room($chiNhanhB), null, 'Loi B');

        $this->actingAs($kyThuat, 'staff')
            ->patch(route('staff.kythuat.trangthai', $baoTriB), ['trang_thai' => 'dang_xu_ly'])
            ->assertForbidden();
    }

    public function test_status_updates_record_handler_and_reopen_room_when_all_issues_done(): void
    {
        $chiNhanh = $this->branch();
        $phong = $this->room($chiNhanh);
        $phong->update(['trang_thai' => 'bao_tri']);
        $kyThuat = $this->staff('ky_thuat_vien', $chiNhanh->id);
        $baoTri = $this->report($phong, null, 'May chieu loi');
        $quanLy = $this->staff('quan_ly', $chiNhanh->id);

        $this->actingAs($quanLy, 'staff')
            ->post(route('staff.quanly.baotri.tamdung', $baoTri))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bao_tri', [
            'id' => $baoTri->id,
            'trang_thai' => 'dang_xu_ly',
            'quan_ly_xac_nhan_id' => $quanLy->id,
        ]);

        $this->actingAs($kyThuat, 'staff')
            ->patch(route('staff.kythuat.trangthai', $baoTri), ['trang_thai' => 'da_sua'])
            ->assertRedirect();

        $this->assertDatabaseHas('bao_tri', [
            'id' => $baoTri->id,
            'trang_thai' => 'da_sua',
            'nhan_vien_xu_ly_id' => $kyThuat->id,
        ]);
        $this->assertDatabaseHas('phong_chieu', ['id' => $phong->id, 'trang_thai' => 'bao_tri']);
        $this->actingAs($quanLy, 'staff')
            ->post(route('staff.quanly.baotri.molai', $baoTri))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phong_chieu', [
            'id' => $phong->id,
            'trang_thai' => 'hoat_dong',
        ]);
    }

    public function test_manager_statistics_shows_technician_stats_by_staff(): void
    {
        $chiNhanh = $this->branch();
        $phong = $this->room($chiNhanh);
        $quanLy = $this->staff('quan_ly', $chiNhanh->id);
        $kyThuat = $this->staff('ky_thuat_vien', $chiNhanh->id, 'Ky Thuat Test');
        $baoTri = $this->report($phong, null, 'Bao loi test', $kyThuat->id);
        $baoTri->update([
            'trang_thai' => 'da_sua',
            'nhan_vien_xu_ly_id' => $kyThuat->id,
            'thoi_gian_hoan_tat' => now(),
        ]);

        $this->actingAs($quanLy, 'staff')
            ->get(route('staff.quanly.thongke'))
            ->assertOk()
            ->assertSee('Kỹ thuật')
            ->assertSee('Ky Thuat Test');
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

    private function room(ChiNhanh $chiNhanh, string $name = 'Phong 1'): PhongChieu
    {
        return PhongChieu::create([
            'chi_nhanh_id' => $chiNhanh->id,
            'ten_phong' => $name,
            'suc_chua' => 10,
            'trang_thai' => 'hoat_dong',
        ]);
    }

    private function seat(PhongChieu $phong, string $label = 'A1'): Ghe
    {
        return Ghe::create([
            'phong_chieu_id' => $phong->id,
            'ky_hieu_ghe' => $label,
            'loai_ghe' => 'thuong',
            'gia_them' => 0,
        ]);
    }

    private function report(PhongChieu $phong, ?Ghe $ghe = null, string $title = 'Su co', ?int $reporterId = null): BaoTri
    {
        return BaoTri::create([
            'phong_chieu_id' => $phong->id,
            'ghe_id' => $ghe?->id,
            'nhan_vien_bao_id' => $reporterId,
            'tieu_de' => $title,
            'mo_ta' => 'Mo ta',
            'muc_do' => 'vua',
            'trang_thai' => 'moi',
            'thoi_gian_bao' => now(),
        ]);
    }
}
