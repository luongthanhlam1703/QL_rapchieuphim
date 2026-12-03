<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\Ghe;
use App\Models\NhanVien;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerShowtimeTest extends TestCase
{
    use RefreshDatabase;

    private ChiNhanh $branch;
    private ChiNhanh $other;
    private NhanVien $manager;
    private PhongChieu $room;
    private PhongChieu $foreignRoom;
    private Phim $movie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 7)->setTime(9, 0));
        $this->branch = ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh A', 'dia_chi' => 'A', 'trang_thai' => 'hoat_dong']);
        $this->other = ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh B', 'dia_chi' => 'B', 'trang_thai' => 'hoat_dong']);
        $this->manager = $this->employee('quan_ly');
        $this->room = $this->room($this->branch, 'Phòng chi nhánh A');
        $this->foreignRoom = $this->room($this->other, 'Phòng riêng chi nhánh B');
        $this->movie = Phim::create(['ten_phim' => 'Phim đang chiếu', 'the_loai' => 'Hành động', 'thoi_luong' => 120, 'trang_thai' => 'dang_chieu']);
        $this->actingAs($this->manager, 'staff');
    }

    public function test_manager_only_sees_rooms_and_showtimes_in_their_branch(): void
    {
        $maintenance = $this->room($this->branch, 'Phòng đang bảo trì');
        $maintenance->update(['trang_thai' => 'bao_tri']);
        Phim::create(['ten_phim' => 'Phim đã ngừng', 'the_loai' => 'Test', 'thoi_luong' => 90, 'trang_thai' => 'ngung_chieu']);
        $futureMovie = Phim::create(['ten_phim' => 'Phim sắp chiếu', 'the_loai' => 'Test', 'thoi_luong' => 90, 'trang_thai' => 'sap_chieu']);
        $this->get(route('staff.quanly.suatchieu.themmoi'))->assertOk()->assertSee($this->room->ten_phong)
            ->assertSee($futureMovie->ten_phim)->assertDontSee($this->foreignRoom->ten_phong)
            ->assertDontSee($maintenance->ten_phong)->assertDontSee('Phim đã ngừng')
            ->assertDontSee('name="chi_nhanh_id"', false)->assertDontSee('name="so_do_ghe"', false);
        SuatChieu::create($this->data());
        SuatChieu::create(array_replace($this->data(), ['phong_chieu_id' => $this->foreignRoom->id]));
        $this->get(route('staff.quanly.suatchieu.index', ['ngay_chieu' => '2026-11-08']))->assertOk()
            ->assertSee($this->room->ten_phong)->assertDontSee($this->foreignRoom->ten_phong)
            ->assertViewHas('suatChieus', fn ($shows) => $shows->total() === 1);
    }

    public function test_manager_can_add_showtime_without_changing_branch_room_or_seats(): void
    {
        $seat = Ghe::create(['phong_chieu_id' => $this->room->id, 'ky_hieu_ghe' => 'A1', 'loai_ghe' => 'thuong', 'gia_them' => 0]);
        $branchBefore = $this->branch->fresh()->getAttributes();
        $roomBefore = $this->room->fresh()->getAttributes();
        $seatBefore = $seat->fresh()->getAttributes();
        $this->post(route('staff.quanly.suatchieu.luu'), $this->data())->assertRedirect(
            route('staff.quanly.suatchieu.index', ['ngay_chieu' => '2026-11-08'])
        )->assertSessionHasNoErrors();
        $show = SuatChieu::firstOrFail();
        $this->assertSame($this->room->id, $show->phong_chieu_id);
        $this->assertSame('2D', $show->dinh_dang);
        $this->assertSame('Phụ đề Việt', $show->ngon_ngu_hien_thi);
        $this->assertSame($branchBefore, $this->branch->fresh()->getAttributes());
        $this->assertSame($roomBefore, $this->room->fresh()->getAttributes());
        $this->assertSame($seatBefore, $seat->fresh()->getAttributes());
        $this->assertDatabaseCount('ghe', 1);
        $this->assertDatabaseCount('phong_chieu', 2);
    }

    public function test_manager_cannot_use_foreign_room_or_forge_branch(): void
    {
        foreach (['staff.quanly.suatchieu.themmoi', 'staff.quanly.suatchieu.index'] as $route) {
            $this->get(route($route, ['phong_chieu_id' => $this->foreignRoom->id]))->assertForbidden();
            $this->get(route($route, ['chi_nhanh_id' => $this->other->id]))->assertForbidden();
        }
        $this->postJson(route('staff.quanly.suatchieu.luu'), array_replace($this->data(), [
            'phong_chieu_id' => $this->foreignRoom->id,
        ]))->assertForbidden();
        $this->postJson(route('staff.quanly.suatchieu.luu'), $this->data() + ['chi_nhanh_id' => $this->other->id])->assertForbidden();
        $this->assertDatabaseCount('suat_chieu', 0);
    }

    public function test_creation_rejects_attempts_to_change_layout_or_capacity(): void
    {
        foreach (['so_do_ghe' => [[['loai_ghe' => 'doi']]], 'phongs_json' => '[]', 'suc_chua' => 999] as $key => $value) {
            $this->postJson(route('staff.quanly.suatchieu.luu'), $this->data() + [$key => $value])
                ->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->assertDatabaseCount('suat_chieu', 0);
        $this->assertSame($this->room->so_do_ghe, $this->room->fresh()->so_do_ghe);
        $this->assertSame(40, $this->room->fresh()->suc_chua);
    }

    public function test_manager_cannot_edit_or_delete_showtimes_or_reconfigure_branch_through_admin_routes(): void
    {
        $show = SuatChieu::create($this->data());
        $this->get(route('admin.suatchieu.create'))->assertForbidden();
        $this->post(route('admin.suatchieu.store'), $this->data())->assertForbidden();
        $this->get(route('admin.suatchieu.edit', $show))->assertForbidden();
        $this->put(route('admin.suatchieu.update', $show), $this->data())->assertForbidden();
        $this->delete(route('admin.suatchieu.destroy', $show))->assertForbidden();
        $this->delete(route('admin.suatchieu.bulk_destroy'), ['suat_chieu_ids' => [$show->id]])->assertForbidden();
        $this->get(route('admin.chinhanh.edit', $this->branch))->assertForbidden();
        $this->put(route('admin.chinhanh.update', $this->branch), ['phongs_json' => '[]'])->assertForbidden();
        $this->delete(route('admin.chinhanh.destroy', $this->branch))->assertForbidden();
        // The manager resource exposes only GET list/form and POST creation.
        $url = route('staff.quanly.suatchieu.index');
        $this->put($url, $this->data())->assertStatus(405);
        $this->delete($url)->assertStatus(405);
        $this->assertDatabaseCount('suat_chieu', 1);
        $this->assertDatabaseCount('phong_chieu', 2);
    }

    public function test_manager_without_branch_and_other_roles_cannot_create_showtimes(): void
    {
        $this->manager->update(['chi_nhanh_id' => null]);
        $this->get(route('staff.quanly.suatchieu.index'))->assertForbidden();
        $this->get(route('staff.quanly.suatchieu.themmoi'))->assertForbidden();
        $this->post(route('staff.quanly.suatchieu.luu'), $this->data())->assertForbidden();
        foreach (['thu_ngan', 'nhan_vien_ban_ve', 'nhan_vien_dich_vu', 'nhan_vien_soat_ve', 'ky_thuat_vien', 'chu'] as $role) {
            $this->actingAs($this->employee($role), 'staff')->get(route('staff.quanly.suatchieu.themmoi'))->assertForbidden();
            $this->post(route('staff.quanly.suatchieu.luu'), $this->data())->assertForbidden();
        }
        $this->assertDatabaseCount('suat_chieu', 0);
    }

    public function test_creation_keeps_film_room_and_branch_status_rules(): void
    {
        $this->movie->update(['trang_thai' => 'ngung_chieu']);
        $this->postJson(route('staff.quanly.suatchieu.luu'), $this->data())->assertUnprocessable()->assertJsonValidationErrors('phim_id');
        $this->movie->update(['trang_thai' => 'dang_chieu']);
        $this->room->update(['trang_thai' => 'bao_tri']);
        $this->postJson(route('staff.quanly.suatchieu.luu'), $this->data())->assertUnprocessable()->assertJsonValidationErrors('phong_chieu_id');
        $this->room->update(['trang_thai' => 'hoat_dong']);
        $this->branch->update(['trang_thai' => 'tam_ngung']);
        $this->postJson(route('staff.quanly.suatchieu.luu'), $this->data())->assertUnprocessable()->assertJsonValidationErrors('phong_chieu_id');
        $this->assertDatabaseCount('suat_chieu', 0);
    }

    public function test_schedule_overlap_and_fifteen_minute_cleanup_are_enforced_for_admin_and_manager(): void
    {
        $admin = $this->employee('admin');
        $this->actingAs($admin, 'staff')->post(route('admin.suatchieu.store'), $this->data())->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->manager, 'staff');
        foreach ([['11:00', '13:00'], ['12:14', '14:00'], ['08:00', '10:00']] as [$start, $end]) {
            $this->postJson(route('staff.quanly.suatchieu.luu'), array_replace($this->data(), [
                'gio_bat_dau' => $start, 'gio_ket_thuc' => $end,
            ]))->assertUnprocessable()->assertJsonValidationErrors('gio_bat_dau');
        }
        $this->assertDatabaseCount('suat_chieu', 1);
        $this->post(route('staff.quanly.suatchieu.luu'), array_replace($this->data(), [
            'gio_bat_dau' => '12:15', 'gio_ket_thuc' => '14:00',
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin, 'staff')->postJson(route('admin.suatchieu.store'), array_replace($this->data(), [
            'gio_bat_dau' => '13:00', 'gio_ket_thuc' => '15:00',
        ]))->assertUnprocessable()->assertJsonValidationErrors('gio_bat_dau');
        $this->assertDatabaseCount('suat_chieu', 2);
    }

    public function test_invalid_time_and_prices_are_rejected_and_list_filters_are_validated(): void
    {
        $this->postJson(route('staff.quanly.suatchieu.luu'), array_replace($this->data(), [
            'gio_ket_thuc' => '09:00',
        ]))->assertUnprocessable()->assertJsonValidationErrors('gio_ket_thuc');
        $this->postJson(route('staff.quanly.suatchieu.luu'), array_replace($this->data(), [
            'gia_ve_goc' => -1, 'gia_ve_doi' => -1,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['gia_ve_goc', 'gia_ve_doi']);
        $this->getJson(route('staff.quanly.suatchieu.index', ['ngay_chieu' => 'invalid']))->assertUnprocessable();
        $this->assertDatabaseCount('suat_chieu', 0);
    }

    private function employee(string $role): NhanVien
    {
        return NhanVien::create(['chi_nhanh_id' => $this->branch->id, 'ho_ten' => $role, 'email' => uniqid().'@example.test',
            'password' => bcrypt('secret123'), 'vai_tro' => $role, 'trang_thai' => 'dang_lam']);
    }

    private function room(ChiNhanh $branch, string $name): PhongChieu
    {
        return PhongChieu::create(['chi_nhanh_id' => $branch->id, 'ten_phong' => $name, 'suc_chua' => 40,
            'so_do_ghe' => [[['loai_ghe' => 'thuong']]], 'trang_thai' => 'hoat_dong']);
    }

    private function data(): array
    {
        return ['phim_id' => $this->movie->id, 'phong_chieu_id' => $this->room->id, 'ngay_chieu' => '2026-11-08',
            'gio_bat_dau' => '10:00', 'gio_ket_thuc' => '12:00', 'gia_ve_goc' => 80000, 'gia_ve_doi' => 160000];
    }
}
