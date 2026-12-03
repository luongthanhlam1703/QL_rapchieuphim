<?php

namespace Tests\Feature;

use App\Models\BaoTri;
use App\Models\ChiNhanh;
use App\Models\Ghe;
use App\Models\NhanVien;
use App\Models\NhatKyDangNhap;
use App\Models\NhatKyThaoTac;
use App\Models\PhanCa;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Services\ThongKeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerBranchAccessTest extends TestCase
{
    use RefreshDatabase;

    private ChiNhanh $branchA;

    private ChiNhanh $branchB;

    private NhanVien $manager;

    private NhanVien $staffA;

    private NhanVien $staffB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branchA = $this->branch('Branch A');
        $this->branchB = $this->branch('Branch B');
        $this->manager = $this->staff($this->branchA, 'quan_ly', 'Manager A');
        $this->staffA = $this->staff($this->branchA, 'thu_ngan', 'Staff A');
        $this->staffB = $this->staff($this->branchB, 'thu_ngan', 'Foreign Staff B');
        $this->actingAs($this->manager, 'staff');
    }

    public function test_manager_cannot_view_update_or_disable_foreign_staff_even_with_forged_branch(): void
    {
        $this->get(route('staff.quanly.nhanvien.sua', $this->staffB))->assertForbidden();
        $this->put(route('staff.quanly.nhanvien.capnhat', $this->staffB), $this->staffData() + ['chi_nhanh_id' => $this->branchA->id])->assertForbidden();
        $this->patch(route('staff.quanly.nhanvien.doitrangthai', $this->staffB))->assertForbidden();
        $this->post(route('staff.quanly.nhanvien.doitrangthai', $this->staffB))->assertForbidden();
        $this->assertDatabaseHas('nhan_vien', ['id' => $this->staffB->id, 'ho_ten' => 'Foreign Staff B', 'chi_nhanh_id' => $this->branchB->id, 'trang_thai' => 'dang_lam']);
    }

    public function test_manager_cannot_create_or_transfer_staff_to_another_branch_or_promote_staff_to_admin(): void
    {
        $this->post(route('staff.quanly.nhanvien.luu'), $this->staffData() + ['chi_nhanh_id' => $this->branchB->id])->assertForbidden();
        $this->put(route('staff.quanly.nhanvien.capnhat', $this->staffA), $this->staffData() + ['chi_nhanh_id' => $this->branchB->id])->assertForbidden();
        $this->putJson(route('staff.quanly.nhanvien.capnhat', $this->staffA), array_replace($this->staffData(), ['vai_tro' => 'admin']))->assertUnprocessable();
        $this->assertDatabaseHas('nhan_vien', ['id' => $this->staffA->id, 'chi_nhanh_id' => $this->branchA->id, 'vai_tro' => 'thu_ngan']);
        $this->assertDatabaseMissing('nhan_vien', ['email' => 'new-staff@example.test']);
        $this->post(route('staff.quanly.nhanvien.luu'), $this->staffData() + ['chi_nhanh_id' => $this->branchA->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('nhan_vien', ['email' => 'new-staff@example.test', 'chi_nhanh_id' => $this->branchA->id]);
    }

    public function test_manager_cannot_read_or_change_foreign_shifts_or_assign_foreign_staff(): void
    {
        $shift = $this->shift($this->staffB);
        $data = ['nhan_vien_id' => $this->staffB->id, 'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '08:00', 'gio_ket_thuc' => '16:00', 'trang_thai' => 'di_lam'];
        $this->get(route('staff.quanly.phanca.sua', $shift))->assertForbidden();
        $this->put(route('staff.quanly.phanca.capnhat', $shift), $data)->assertForbidden();
        $this->delete(route('staff.quanly.phanca.xoa', $shift))->assertForbidden();
        $this->post(route('staff.quanly.phanca.luu'), $data)->assertForbidden();
        $this->assertDatabaseCount('phan_ca', 1);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_staff_shift_and_log_lists_only_contain_assigned_branch_data(): void
    {
        $this->shift($this->staffA);
        $this->shift($this->staffB);
        foreach ([$this->staffA, $this->staffB] as $staff) {
            NhatKyDangNhap::create(['nhan_vien_id' => $staff->id, 'email' => $staff->email, 'ket_qua' => 'thanh_cong', 'created_at' => now()]);
        }
        foreach (['staff.quanly.nhanvien.danhsach', 'staff.quanly.phanca.danhsach', 'staff.quanly.nhatky', 'staff.quanly.thongbao.tao'] as $route) {
            $this->get(route($route))->assertOk()->assertSee($this->staffA->ho_ten)->assertDontSee($this->staffB->ho_ten);
        }
        $this->get(route('staff.quanly.nhatky', ['nhan_vien_id' => $this->staffB->id]))->assertForbidden();
    }

    public function test_manager_only_sees_own_revenue_films_showtimes_and_incidents(): void
    {
        $roomA = $this->ticket($this->branchA, 'Local Film A', 80000);
        $roomB = $this->ticket($this->branchB, 'Foreign Film B', 500000);
        $own = BaoTri::create(['phong_chieu_id' => $roomA->id, 'tieu_de' => 'Local incident', 'muc_do' => 'vua', 'trang_thai' => 'moi', 'thoi_gian_bao' => now()]);
        $foreign = BaoTri::create(['phong_chieu_id' => $roomB->id, 'tieu_de' => 'Foreign incident', 'muc_do' => 'vua', 'trang_thai' => 'moi', 'thoi_gian_bao' => now()]);
        $this->get(route('staff.quan_ly'))->assertOk()->assertSee('Local Film A')->assertDontSee('Foreign Film B')
            ->assertViewHas('tongQuan', fn ($data) => (int) $data['doanh_thu'] === 80000 && $data['so_phim'] === 1);
        $this->get(route('staff.quanly.thongke'))->assertOk()->assertSee('Local Film A')->assertDontSee('Foreign Film B')
            ->assertViewHas('tongQuan', fn ($data) => (int) $data['doanh_thu'] === 80000);
        $this->get(route('staff.quanly.baotri.danhsach'))->assertOk()->assertSee($own->tieu_de)->assertDontSee($foreign->tieu_de);
        $this->assertSame(2, app(ThongKeService::class)->tongQuan()['so_phim']);
    }

    public function test_manager_cannot_handle_incidents_from_another_branch(): void
    {
        $room = PhongChieu::create(['chi_nhanh_id' => $this->branchB->id, 'ten_phong' => 'Foreign room', 'suc_chua' => 20, 'trang_thai' => 'hoat_dong']);
        $incident = BaoTri::create(['phong_chieu_id' => $room->id, 'tieu_de' => 'Foreign incident', 'muc_do' => 'vua', 'trang_thai' => 'moi']);
        $this->post(route('staff.quanly.baotri.tamdung', $incident))->assertForbidden();
        $this->post(route('staff.quanly.baotri.tuchoi', $incident), ['ly_do' => 'Test'])->assertForbidden();
        $incident->update(['trang_thai' => 'da_sua']);
        $this->post(route('staff.quanly.baotri.molai', $incident))->assertForbidden();
        $this->assertDatabaseHas('bao_tri', ['id' => $incident->id, 'trang_thai' => 'da_sua', 'quan_ly_mo_lai_id' => null]);
        $this->assertSame('hoat_dong', $room->fresh()->trang_thai);
    }

    public function test_manager_cannot_override_branch_in_query_and_unassigned_manager_is_denied(): void
    {
        foreach (['staff.quan_ly', 'staff.quanly.nhanvien.danhsach', 'staff.quanly.phanca.danhsach', 'staff.quanly.thongke', 'staff.quanly.baotri.danhsach', 'staff.quanly.nhatky', 'staff.quanly.thongbao.tao'] as $route) {
            $this->get(route($route, ['chi_nhanh_id' => $this->branchB->id]))->assertForbidden();
        }
        $this->manager->update(['chi_nhanh_id' => null]);
        foreach (['staff.quan_ly', 'staff.quanly.nhanvien.danhsach', 'staff.quanly.phanca.danhsach', 'staff.quanly.thongke', 'staff.quanly.nhatky', 'staff.quanly.baotri.danhsach', 'staff.quanly.thongbao.tao'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_manager_cannot_access_admin_or_owner_routes(): void
    {
        foreach (['admin.taikhoan.index', 'admin.chinhanh.index', 'admin.thongke.index', 'staff.chu'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_dashboard_attendance_and_recent_activity_are_scoped_and_link_to_the_right_pages(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 7)->setTime(10, 0));
        $active = $this->shift($this->staffA);
        $active->update(['bat_dau_thuc_te' => now()]);
        $waitingStaff = $this->staff($this->branchA, 'ky_thuat_vien', 'Nhân viên chưa bắt đầu');
        $this->shift($waitingStaff);
        $foreignShift = $this->shift($this->staffB);
        $foreignShift->update(['bat_dau_thuc_te' => now()]);
        for ($i = 0; $i < 6; $i++) {
            NhatKyThaoTac::create([
                'chi_nhanh_id' => $this->branchA->id, 'nguoi_thuc_hien_id' => $this->manager->id,
                'hanh_dong' => 'phan_ca.sua', 'doi_tuong_loai' => 'phan_ca',
                'tom_tat' => 'Hoạt động chi nhánh A số '.$i, 'created_at' => now()->subMinutes(10 - $i),
            ]);
        }
        NhatKyThaoTac::create(['chi_nhanh_id' => $this->branchB->id, 'hanh_dong' => 'phan_ca.sua',
            'doi_tuong_loai' => 'phan_ca', 'tom_tat' => 'Hoạt động bí mật B', 'created_at' => now()]);
        NhatKyDangNhap::create(['nhan_vien_id' => $this->staffA->id, 'email' => $this->staffA->email,
            'ket_qua' => 'thanh_cong', 'created_at' => now()->subMinute()]);
        NhatKyDangNhap::create(['nhan_vien_id' => $this->staffB->id, 'email' => $this->staffB->email,
            'ket_qua' => 'that_bai', 'created_at' => now()]);
        $this->get(route('staff.quan_ly'))->assertOk()
            ->assertViewHas('soNhanVienTrongCa', 1)->assertViewHas('soNhanVienCoCa', 2)->assertViewHas('soCaChuaBatDau', 1)
            ->assertViewHas('hoatDongGanDay', fn ($rows) => $rows->count() === 5 && $rows->first()['loai'] === 'Truy cập')
            ->assertSee('Đang trong ca')->assertSee('Chưa bắt đầu')->assertSee('Hoạt động chi nhánh A số 5')
            ->assertDontSee('Hoạt động chi nhánh A số 0')->assertDontSee('Hoạt động bí mật B')->assertDontSee($this->staffB->ho_ten)
            ->assertSee(route('staff.quanly.baotri.danhsach', ['tab' => 'cho_xac_nhan']), false)
            ->assertSee(route('staff.quanly.baotri.danhsach', ['tab' => 'cho_mo_lai']), false)
            ->assertSee(route('staff.quanly.yeucau.index'), false)->assertSee(route('staff.quanly.lichsu'), false)
            ->assertDontSee('manager-context')->assertDontSee('<style>', false);
        $this->actingAs($this->staff($this->branchB, 'quan_ly', 'Manager B'), 'staff')->get(route('staff.quan_ly'))
            ->assertOk()->assertViewHas('soNhanVienCoCa', 1)->assertViewHas('soCaChuaBatDau', 0)
            ->assertDontSee('Hoạt động chi nhánh A số 5');
    }

    public function test_manager_journals_share_tabs_and_forms_keep_their_existing_routes(): void
    {
        foreach (['staff.quanly.nhatky', 'staff.quanly.lichsu'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('Truy cập')->assertSee('Thay đổi')
                ->assertSee('mgr-segmented')->assertSee('mgr-table-wrap')->assertSee('mgr-filterbar');
        }
        foreach (['staff.quanly.thongbao.tao', 'staff.quanly.thongbao.dagui'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('Soạn thông báo')->assertSee('Đã gửi')->assertSee('mgr-segmented');
        }
    }

    private function staffData(): array
    {
        return ['ho_ten' => 'New staff', 'email' => 'new-staff@example.test', 'vai_tro' => 'thu_ngan', 'trang_thai' => 'dang_lam'];
    }

    private function branch(string $name): ChiNhanh
    {
        return ChiNhanh::create(['ten_chi_nhanh' => $name, 'dia_chi' => 'Test', 'trang_thai' => 'hoat_dong']);
    }

    private function staff(ChiNhanh $branch, string $role, string $name): NhanVien
    {
        return NhanVien::create(['chi_nhanh_id' => $branch->id, 'ho_ten' => $name, 'email' => uniqid().'@example.test', 'password' => bcrypt('secret123'), 'vai_tro' => $role, 'trang_thai' => 'dang_lam']);
    }

    private function shift(NhanVien $staff): PhanCa
    {
        return PhanCa::create(['chi_nhanh_id' => $staff->chi_nhanh_id, 'nhan_vien_id' => $staff->id, 'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '08:00', 'gio_ket_thuc' => '16:00', 'trang_thai' => 'di_lam']);
    }

    private function ticket(ChiNhanh $branch, string $filmName, int $amount): PhongChieu
    {
        $room = PhongChieu::create(['chi_nhanh_id' => $branch->id, 'ten_phong' => 'Room '.$branch->id, 'suc_chua' => 20, 'trang_thai' => 'hoat_dong']);
        $seat = Ghe::create(['phong_chieu_id' => $room->id, 'ky_hieu_ghe' => 'A1', 'loai_ghe' => 'thuong', 'gia_them' => 0]);
        $film = Phim::create(['ten_phim' => $filmName, 'the_loai' => 'Test', 'thoi_luong' => 100, 'trang_thai' => 'dang_chieu']);
        $show = SuatChieu::create(['phim_id' => $film->id, 'phong_chieu_id' => $room->id, 'ngay_chieu' => now()->toDateString(), 'gio_bat_dau' => '20:00', 'gio_ket_thuc' => '21:40', 'gia_ve_goc' => $amount]);
        Ve::create(['suat_chieu_id' => $show->id, 'ghe_id' => $seat->id, 'ma_ve' => 'TEST'.$branch->id, 'tong_tien' => $amount, 'trang_thai' => 'da_thanh_toan', 'nguon_dat' => 'truc_tiep']);

        return $room;
    }
}
