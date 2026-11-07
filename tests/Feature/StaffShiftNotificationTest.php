<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Notifications\StaffNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffShiftNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 10, 30)->setTime(10, 0));
    }

    public function test_staff_can_login_view_pages_and_read_notifications_without_a_shift(): void
    {
        $staff = $this->staff('ky_thuat_vien');
        $staff->notify(new StaffNotification(['tieu_de' => 'Lịch họp', 'noi_dung' => 'Họp đầu tuần']));
        $this->post(route('staff.login'), ['email' => $staff->email, 'password' => 'secret123', 'vai_tro' => $staff->vai_tro])->assertRedirect();
        $this->assertAuthenticatedAs($staff, 'staff');
        $this->get(route('staff.ky_thuat'))->assertOk()->assertSee('Chưa vào ca làm việc');
        $this->get(route('staff.ca_cua_toi'))->assertOk();
        $this->get(route('staff.thongbao.index'))->assertOk()->assertSee('Lịch họp');
        $this->patch(route('staff.thongbao.doc', $staff->notifications()->first()->id))->assertRedirect();
        $this->assertSame(0, $staff->unreadNotifications()->count());
    }

    public function test_seller_can_paginate_and_read_notifications_inline_without_a_shift(): void
    {
        $staff = $this->staff('nhan_vien_ban_ve');
        $other = $this->staff('nhan_vien_ban_ve');
        for ($index = 0; $index < 21; $index++) {
            $staff->notify(new StaffNotification(['tieu_de' => 'Thông báo '.$index, 'noi_dung' => '<script>alert(1)</script>']));
        }
        $other->notify(new StaffNotification(['tieu_de' => 'Thông báo riêng tư']));
        $this->actingAs($staff, 'staff');
        $this->get(route('staff.banve.index'))->assertOk()
            ->assertSee('data-seller-notifications', false)->assertSee('id="seller-notifications"', false);
        $page = $this->getJson(route('staff.thongbao.index'))->assertOk()->assertJsonPath('unread_count', 21);
        $this->assertSame(20, substr_count($page->json('html'), 'data-notification-id='));
        $this->assertStringContainsString('Trang sau', $page->json('html'));
        $this->assertStringNotContainsString('Thông báo riêng tư', $page->json('html'));
        $this->assertStringNotContainsString('<script>', $page->json('html'));
        $second = $this->getJson(route('staff.thongbao.index', ['page' => 2]))->assertOk();
        $this->assertSame(1, substr_count($second->json('html'), 'data-notification-id='));
        $notification = $staff->notifications()->first();
        $this->patchJson(route('staff.thongbao.doc', $notification->id))->assertOk()->assertJsonPath('unread_count', 20);
        $this->assertNotNull($notification->fresh()->read_at);
        $this->patchJson(route('staff.thongbao.doc', $notification->id))->assertOk()->assertJsonPath('unread_count', 20);
        $this->patchJson(route('staff.thongbao.doc', $other->notifications()->first()->id))->assertNotFound();
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_outside_shift_blocks_business_actions_for_html_and_json_without_writing_data(): void
    {
        $staff = $this->staff('ky_thuat_vien');
        $this->actingAs($staff, 'staff')->post(route('staff.kythuat.luu'), [])
            ->assertRedirect(route('staff.ca_cua_toi'))->assertSessionHasErrors('ca_lam');
        $this->postJson(route('staff.kythuat.luu'), [])->assertForbidden()->assertJsonValidationErrors('ca_lam');
        $this->post(route('staff.kythuat.luu'), [], ['Accept' => 'text/html', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertForbidden()->assertJsonValidationErrors('ca_lam');
        $this->assertDatabaseCount('bao_tri', 0);
        $this->post(route('staff.session.activity'))->assertNoContent();
        $this->post(route('staff.logout'))->assertRedirect();
        $this->assertGuest('staff');
    }

    public function test_shift_starts_inclusively_ends_exclusively_and_requires_working_status_and_branch(): void
    {
        $staff = $this->staff('ky_thuat_vien');
        $shift = $this->shift($staff);
        $this->actingAs($staff, 'staff');
        $this->travelTo(now()->setTime(8, 59, 59));
        $this->postJson(route('staff.kythuat.luu'), [])->assertForbidden();
        $this->travelTo(now()->setTime(9, 0));
        $this->postJson(route('staff.kythuat.luu'), [])->assertUnprocessable()->assertJsonValidationErrors('phong_chieu_id');
        $this->travelTo(now()->setTime(12, 0));
        $this->withSession(['staff_last_activity' => now()->timestamp]);
        $this->postJson(route('staff.kythuat.luu'), [])->assertForbidden();
        $this->travelTo(now()->setTime(10, 0));
        foreach (['nghi', 'co_phep'] as $status) {
            $shift->update(['trang_thai' => $status]);
            $this->postJson(route('staff.kythuat.luu'), [])->assertForbidden();
        }
        $shift->update(['trang_thai' => 'di_lam', 'chi_nhanh_id' => $this->branch()->id]);
        $this->postJson(route('staff.kythuat.luu'), [])->assertForbidden();
    }

    public function test_manager_shift_changes_notify_both_staff_when_reassigned_and_notify_deletion(): void
    {
        $manager = $this->staff('quan_ly');
        $staff = $this->staff('ky_thuat_vien', $manager->chi_nhanh_id);
        $other = $this->staff('thu_ngan', $manager->chi_nhanh_id);
        $data = ['nhan_vien_id' => $staff->id, 'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '12:00', 'trang_thai' => 'di_lam'];
        $this->actingAs($manager, 'staff')->post(route('staff.quanly.phanca.luu'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $shift = PhanCa::firstOrFail();
        $this->assertSame(1, $staff->notifications()->count());
        $this->put(route('staff.quanly.phanca.capnhat', $shift), array_replace($data, ['nhan_vien_id' => $other->id]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $staff->notifications()->count());
        $this->assertSame(1, $other->notifications()->count());
        $this->delete(route('staff.quanly.phanca.xoa', $shift))->assertRedirect();
        $this->assertSame(2, $other->notifications()->count());
        $this->assertDatabaseMissing('phan_ca', ['id' => $shift->id]);
    }

    public function test_manager_can_only_notify_staff_in_their_branch_and_notifications_are_private(): void
    {
        $manager = $this->staff('quan_ly');
        $staff = $this->staff('ky_thuat_vien', $manager->chi_nhanh_id);
        $foreign = $this->staff('ky_thuat_vien');
        $data = ['tieu_de' => 'Họp chi nhánh', 'noi_dung' => 'Họp lúc 8 giờ'];
        $this->actingAs($manager, 'staff')->get(route('staff.quanly.thongbao.tao'))->assertOk();
        $this->post(route('staff.quanly.thongbao.gui'), $data)->assertRedirect();
        $this->assertSame(1, $staff->notifications()->count());
        $this->assertSame(0, $foreign->notifications()->count());
        $this->post(route('staff.quanly.thongbao.gui'), $data + ['nhan_vien_id' => $foreign->id])->assertUnprocessable();
        $this->actingAs($foreign, 'staff')->get(route('staff.thongbao.index'))->assertOk()->assertDontSee('Họp chi nhánh');
        $this->patch(route('staff.thongbao.doc', $staff->notifications()->first()->id))->assertNotFound();
        $this->post(route('staff.quanly.thongbao.gui'), $data)->assertForbidden();
    }

    public function test_all_operational_roles_have_shift_middleware_on_their_actions(): void
    {
        foreach (['staff.banve.luu', 'staff.banve.huy', 'staff.thungan.xacnhan', 'staff.thungan.huy', 'staff.thungan.inve', 'staff.dichvu.giao', 'staff.soatve.xacnhan', 'staff.soatve.xacnhandon', 'staff.kythuat.luu', 'staff.kythuat.trangthai'] as $route) {
            $this->assertContains('staff.shift', app('router')->getRoutes()->getByName($route)->gatherMiddleware(), $route);
        }
    }

    private function branch(): ChiNhanh
    {
        return ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh test', 'dia_chi' => 'Đà Nẵng', 'so_dien_thoai' => '0900000000', 'trang_thai' => 'dang_hoat_dong']);
    }

    private function staff(string $role, ?int $branchId = null): NhanVien
    {
        return NhanVien::create(['chi_nhanh_id' => $branchId ?? $this->branch()->id, 'ho_ten' => 'Nhân viên test', 'email' => uniqid().'@example.test', 'password' => bcrypt('secret123'), 'vai_tro' => $role, 'trang_thai' => 'dang_lam']);
    }

    private function shift(NhanVien $staff): PhanCa
    {
        return PhanCa::create(['chi_nhanh_id' => $staff->chi_nhanh_id, 'nhan_vien_id' => $staff->id, 'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '12:00', 'trang_thai' => 'di_lam', 'bat_dau_thuc_te' => now()->setTime(9, 0)]);
    }
}
