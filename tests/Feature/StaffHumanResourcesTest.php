<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\YeuCauCa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffHumanResourcesTest extends TestCase
{
    use RefreshDatabase;

    private NhanVien $manager;

    private NhanVien $staff;

    private NhanVien $replacement;

    private NhanVien $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 10, 30)->setTime(10, 0));
        $branch = ChiNhanh::create(['ten_chi_nhanh' => 'Own branch', 'dia_chi' => 'Test', 'trang_thai' => 'hoat_dong']);
        $other = ChiNhanh::create(['ten_chi_nhanh' => 'Foreign branch', 'dia_chi' => 'Test', 'trang_thai' => 'hoat_dong']);
        $this->manager = $this->employee($branch->id, 'quan_ly', 'Manager');
        $this->staff = $this->employee($branch->id, 'ky_thuat_vien', 'Own employee');
        $this->replacement = $this->employee($branch->id, 'ky_thuat_vien', 'Replacement');
        $this->foreign = $this->employee($other->id, 'ky_thuat_vien', 'Foreign employee');
    }

    public function test_inline_shift_panel_filters_private_data_and_supports_attendance_and_requests(): void
    {
        $this->staff->update(['vai_tro' => 'nhan_vien_ban_ve']);
        $ca = $this->shift($this->staff, false);
        $future = $this->shift($this->staff);
        $this->shift($this->foreign);
        $this->actingAs($this->staff, 'staff')->get(route('staff.banve.index'))->assertOk()
            ->assertSee('data-seller-shifts', false)->assertSee('id="seller-shifts"', false);
        $panel = $this->getJson(route('staff.ca_cua_toi'))->assertOk()->assertJsonPath('on_shift', false);
        $this->assertStringContainsString('Bắt đầu ca', $panel->json('html'));
        $this->assertStringNotContainsString('Foreign branch', $panel->json('html'));
        $this->assertStringNotContainsString('<html', $panel->json('html'));
        $this->getJson(route('staff.ca_cua_toi', ['tu_ngay' => '2026-12-01', 'den_ngay' => '2026-12-02']))
            ->assertOk()->assertJsonFragment(['on_shift' => false]);
        $this->getJson(route('staff.ca_cua_toi', ['tu_ngay' => 'invalid']))->assertUnprocessable();
        $this->postJson(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'bat_dau'])->assertOk()
            ->assertJsonPath('message', 'Đã ghi nhận bắt đầu ca.');
        $this->getJson(route('staff.ca_cua_toi'))->assertOk()->assertJsonPath('on_shift', true);
        $this->postJson(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'ket_thuc'])->assertOk()
            ->assertJsonPath('message', 'Đã ghi nhận kết thúc ca.');
        $this->getJson(route('staff.ca_cua_toi'))->assertOk()->assertJsonPath('on_shift', false);
        $this->postJson(route('staff.ca.yeucau', $future), ['loai' => 'nghi', 'ly_do' => 'Việc gia đình'])
            ->assertOk()->assertJsonStructure(['message']);
        $this->assertDatabaseHas('yeu_cau_ca', ['nhan_vien_id' => $this->staff->id, 'ly_do' => 'Việc gia đình']);
        $panel = $this->getJson(route('staff.ca_cua_toi'))->assertOk();
        $this->assertStringContainsString('Việc gia đình', $panel->json('html'));
        $this->assertStringContainsString('Chờ duyệt', $panel->json('html'));
    }

    public function test_clock_in_is_required_for_business_and_clock_out_removes_permission(): void
    {
        $ca = $this->shift($this->staff, false);
        $this->actingAs($this->staff, 'staff')->postJson(route('staff.kythuat.luu'), [])->assertForbidden();
        $this->post(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'bat_dau'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($this->staff->dangTrongCa());
        $this->postJson(route('staff.kythuat.luu'), [])->assertUnprocessable()->assertJsonValidationErrors('phong_chieu_id');
        $this->postJson(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'bat_dau'])->assertUnprocessable();
        $this->post(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'ket_thuc'])->assertRedirect();
        $this->assertFalse($this->staff->dangTrongCa());
        $this->postJson(route('staff.kythuat.luu'), [])->assertForbidden();
        $this->postJson(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'bat_dau'])->assertUnprocessable();
        $this->get(route('staff.ca_cua_toi'))->assertOk()->assertSee('Đã kết thúc');
    }

    public function test_clock_in_rejects_future_rest_and_foreign_shifts_but_can_close_after_shift(): void
    {
        $future = $this->shift($this->staff);
        $foreign = $this->shift($this->foreign, false);
        $this->actingAs($this->staff, 'staff')->postJson(route('staff.ca.ghinhan', $future), ['thao_tac' => 'bat_dau'])->assertUnprocessable();
        $this->postJson(route('staff.ca.ghinhan', $foreign), ['thao_tac' => 'bat_dau'])->assertForbidden();
        $ca = $this->shift($this->staff, false);
        $ca->update(['trang_thai' => 'co_phep']);
        $this->postJson(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'bat_dau'])->assertUnprocessable();
        $ca->update(['trang_thai' => 'di_lam', 'bat_dau_thuc_te' => now()]);
        $this->travelTo(now()->setTime(18, 0));
        $this->withSession(['staff_last_activity' => now()->timestamp]);
        $this->post(route('staff.ca.ghinhan', $ca), ['thao_tac' => 'ket_thuc'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($ca->fresh()->ket_thuc_thuc_te);
    }

    public function test_leave_is_pending_until_manager_approval_and_notifies_staff(): void
    {
        $ca = $this->shift($this->staff);
        $this->request($ca, 'nghi');
        $this->assertSame('di_lam', $ca->fresh()->trang_thai);
        $this->assertSame(1, $this->manager->notifications()->count());
        $yc = YeuCauCa::firstOrFail();
        $this->actingAs($this->manager, 'staff')->post(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'duyet'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('co_phep', $ca->fresh()->trang_thai);
        $this->assertSame('da_duyet', $yc->fresh()->trang_thai);
        $this->assertSame(1, $this->staff->notifications()->count());
        $this->postJson(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'duyet'])->assertUnprocessable();
    }

    public function test_rejection_requires_reason_and_preserves_schedule(): void
    {
        $ca = $this->shift($this->staff);
        $this->request($ca, 'nghi');
        $yc = YeuCauCa::firstOrFail();
        $this->actingAs($this->manager, 'staff')->postJson(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'tu_choi'])->assertUnprocessable();
        $this->post(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'tu_choi', 'phan_hoi' => 'Thiếu nhân sự'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('di_lam', $ca->fresh()->trang_thai);
        $this->assertSame('tu_choi', $yc->fresh()->trang_thai);
    }

    public function test_transfer_checks_overlap_at_approval_and_notifies_both_staff(): void
    {
        $ca = $this->shift($this->staff);
        $this->request($ca, 'doi_ca', $this->replacement->id);
        $conflict = $this->shift($this->replacement);
        $yc = YeuCauCa::firstOrFail();
        $this->actingAs($this->manager, 'staff')->postJson(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'duyet'])->assertUnprocessable();
        $this->assertSame($this->staff->id, $ca->fresh()->nhan_vien_id);
        $conflict->update(['trang_thai' => 'nghi']);
        $this->post(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'duyet'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($this->replacement->id, $ca->fresh()->nhan_vien_id);
        $this->assertSame(1, $this->replacement->notifications()->count());
        $this->assertSame(1, $this->staff->notifications()->count());
    }

    public function test_request_rejects_foreign_replacement_duplicate_and_stale_schedule(): void
    {
        $ca = $this->shift($this->staff);
        $this->actingAs($this->staff, 'staff')->postJson(route('staff.ca.yeucau', $ca), ['loai' => 'doi_ca', 'ly_do' => 'Test', 'nhan_vien_thay_id' => $this->foreign->id])->assertUnprocessable();
        $this->request($ca, 'nghi');
        $this->postJson(route('staff.ca.yeucau', $ca), ['loai' => 'nghi', 'ly_do' => 'Trùng'])->assertUnprocessable();
        $ca->update(['gio_bat_dau' => '08:00']);
        $yc = YeuCauCa::firstOrFail();
        $this->actingAs($this->manager, 'staff')->postJson(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'duyet'])->assertUnprocessable();
        $this->assertSame('cho_duyet', $yc->fresh()->trang_thai);
        $this->assertSame('di_lam', $ca->fresh()->trang_thai);
    }

    public function test_foreign_manager_cannot_approve_and_staff_cannot_request_another_persons_shift(): void
    {
        $ca = $this->shift($this->staff);
        $this->actingAs($this->foreign, 'staff')->postJson(route('staff.ca.yeucau', $ca), ['loai' => 'nghi', 'ly_do' => 'Test'])->assertForbidden();
        $this->request($ca, 'nghi');
        $foreignManager = $this->employee($this->foreign->chi_nhanh_id, 'quan_ly', 'Other manager');
        $yc = YeuCauCa::firstOrFail();
        $this->actingAs($foreignManager, 'staff')->get(route('staff.quanly.yeucau.index'))->assertOk()->assertDontSee($this->staff->ho_ten);
        $this->post(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'duyet'])->assertForbidden();
        $this->assertSame('cho_duyet', $yc->fresh()->trang_thai);
    }

    public function test_started_shifts_cannot_be_edited_or_deleted_and_hr_pages_render_scoped_data(): void
    {
        $ca = $this->shift($this->staff, false);
        $ca->update(['bat_dau_thuc_te' => now()]);
        $this->shift($this->foreign);
        $this->actingAs($this->manager, 'staff')->deleteJson(route('staff.quanly.phanca.xoa', $ca))->assertUnprocessable();
        $this->putJson(route('staff.quanly.phanca.capnhat', $ca), ['nhan_vien_id' => $this->staff->id, 'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '12:00', 'trang_thai' => 'di_lam'])->assertUnprocessable();
        foreach (['staff.quanly.nhansu', 'staff.quanly.phanca.tuan'] as $route) {
            $this->get(route($route))->assertOk()->assertSee($this->staff->ho_ten)->assertDontSee($this->foreign->ho_ten);
        }
        $this->get(route('staff.quanly.nhansu'))->assertViewHas('tongHop', fn ($stats) => $stats['dang_lam'] === 1);
    }

    public function test_manager_can_track_read_receipts_only_in_own_branch(): void
    {
        $this->actingAs($this->manager, 'staff')->post(route('staff.quanly.thongbao.gui'), ['nhan_vien_id' => $this->staff->id, 'tieu_de' => 'Thông báo test', 'noi_dung' => 'Test'])->assertRedirect();
        $this->get(route('staff.quanly.thongbao.dagui'))->assertOk()->assertSee('Thông báo test')->assertSee('Chưa đọc');
        $this->actingAs($this->staff, 'staff')->patch(route('staff.thongbao.doc', $this->staff->notifications()->first()->id))->assertRedirect();
        $this->actingAs($this->manager, 'staff')->get(route('staff.quanly.thongbao.dagui'))->assertOk()->assertSee('Đã đọc');
        $other = $this->employee($this->foreign->chi_nhanh_id, 'quan_ly', 'Foreign manager');
        $this->actingAs($other, 'staff')->get(route('staff.quanly.thongbao.dagui'))->assertOk()->assertDontSee('Thông báo test');
    }

    public function test_quick_create_prefills_date_and_staff_but_rejects_foreign_staff(): void
    {
        $this->actingAs($this->manager, 'staff')->get(route('staff.quanly.phanca.themmoi', ['ngay' => '2026-11-02', 'nhan_vien_id' => $this->staff->id]))
            ->assertOk()->assertViewHas('phanCa', fn ($ca) => $ca->ngay_lam->toDateString() === '2026-11-02' && (int) $ca->nhan_vien_id === $this->staff->id);
        $this->get(route('staff.quanly.phanca.themmoi', ['nhan_vien_id' => $this->foreign->id]))->assertForbidden();
        $this->getJson(route('staff.quanly.phanca.tuan', ['ngay' => 'invalid']))->assertUnprocessable();
    }

    public function test_deleted_or_expired_shift_requests_can_be_rejected_but_not_approved(): void
    {
        $ca = $this->shift($this->staff);
        $this->request($ca, 'nghi');
        $yc = YeuCauCa::firstOrFail();
        $ca->delete();
        $this->actingAs($this->manager, 'staff')->postJson(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'duyet'])->assertUnprocessable();
        $this->post(route('staff.quanly.yeucau.duyet', $yc), ['quyet_dinh' => 'tu_choi', 'phan_hoi' => 'Lịch cũ đã xóa'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('tu_choi', $yc->fresh()->trang_thai);
        $ca = $this->shift($this->staff, false);
        $this->actingAs($this->staff, 'staff')->postJson(route('staff.ca.yeucau', $ca), ['loai' => 'nghi', 'ly_do' => 'Muộn'])->assertUnprocessable();
    }

    private function request(PhanCa $ca, string $loai, ?int $replacement = null): void
    {
        $this->actingAs($this->staff, 'staff')->post(route('staff.ca.yeucau', $ca), ['loai' => $loai, 'ly_do' => 'Việc cá nhân', 'nhan_vien_thay_id' => $replacement])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function employee(int $branch, string $role, string $name): NhanVien
    {
        return NhanVien::create(['chi_nhanh_id' => $branch, 'ho_ten' => $name, 'email' => uniqid().'@hr.test', 'password' => bcrypt('secret123'), 'vai_tro' => $role, 'trang_thai' => 'dang_lam']);
    }

    private function shift(NhanVien $staff, bool $future = true): PhanCa
    {
        return PhanCa::create(['chi_nhanh_id' => $staff->chi_nhanh_id, 'nhan_vien_id' => $staff->id, 'ngay_lam' => $future ? now()->addDay()->toDateString() : now()->toDateString(), 'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '12:00', 'trang_thai' => 'di_lam']);
    }
}
