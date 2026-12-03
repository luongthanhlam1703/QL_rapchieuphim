<?php

namespace Tests\Feature;

use App\Models\BaoTri;
use App\Models\ChiNhanh;
use App\Models\NhanVien;
use App\Models\NhatKyThaoTac;
use App\Models\PhanCa;
use App\Models\PhongChieu;
use App\Models\YeuCauCa;
use App\Services\NhatKyThaoTacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ManagerAuditLogTest extends TestCase
{
    use RefreshDatabase;

    private NhanVien $manager;
    private NhanVien $staff;
    private NhanVien $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 7)->setTime(10, 0));
        $branch = ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh A', 'dia_chi' => 'A', 'trang_thai' => 'hoat_dong']);
        $other = ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh B', 'dia_chi' => 'B', 'trang_thai' => 'hoat_dong']);
        $this->manager = $this->employee($branch->id, 'quan_ly', 'Quản lý A');
        $this->staff = $this->employee($branch->id, 'ky_thuat_vien', 'Kỹ thuật A');
        $this->foreign = $this->employee($other->id, 'ky_thuat_vien', 'Kỹ thuật B');
    }

    public function test_shift_create_update_delete_record_snapshots_and_actor(): void
    {
        $data = $this->shiftData();
        $this->actingAs($this->manager, 'staff')->post(route('staff.quanly.phanca.luu'), $data)
            ->assertRedirect()->assertSessionHasNoErrors();
        $shift = PhanCa::firstOrFail();
        $created = NhatKyThaoTac::firstOrFail();
        $this->assertSame('phan_ca.tao', $created->hanh_dong);
        $this->assertSame($this->manager->id, $created->nguoiThucHien->id);
        $this->assertSame($this->staff->id, $created->nhanVienLienQuan->id);
        $this->assertSame($this->manager->chi_nhanh_id, $created->chi_nhanh_id);
        $this->assertNull($created->truoc);
        $this->assertSame('08:00', $created->sau['gio_bat_dau']);
        $this->put(route('staff.quanly.phanca.capnhat', $shift), array_replace($data, [
            'gio_bat_dau' => '14:00', 'gio_ket_thuc' => '22:00', 'ghi_chu' => 'Ca chiều',
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $edited = NhatKyThaoTac::where('hanh_dong', 'phan_ca.sua')->firstOrFail();
        $this->assertSame('08:00', $edited->truoc['gio_bat_dau']);
        $this->assertSame('14:00', $edited->sau['gio_bat_dau']);
        $this->assertSame('Ca chiều', $edited->sau['ghi_chu']);
        $this->assertStringContainsString('08:00-12:00 → 14:00-22:00', $edited->tom_tat);
        $this->delete(route('staff.quanly.phanca.xoa', $shift))->assertRedirect()->assertSessionHasNoErrors();
        $deleted = NhatKyThaoTac::where('hanh_dong', 'phan_ca.xoa')->firstOrFail();
        $this->assertSame($shift->id, $deleted->doi_tuong_id);
        $this->assertSame('14:00', $deleted->truoc['gio_bat_dau']);
        $this->assertNull($deleted->sau);
        $this->assertDatabaseCount('nhat_ky_thao_tac', 3);
        $this->assertDatabaseMissing('phan_ca', ['id' => $shift->id]);
    }

    public function test_leave_approval_rejection_and_transfer_are_logged_once(): void
    {
        foreach (['duyet', 'tu_choi', 'doi_ca'] as $decision) {
            $shift = PhanCa::create($this->shiftData() + ['chi_nhanh_id' => $this->staff->chi_nhanh_id]);
            $replacement = $decision === 'doi_ca' ? $this->employee($this->staff->chi_nhanh_id, 'ky_thuat_vien', 'Người thay') : null;
            $request = YeuCauCa::create([
                'chi_nhanh_id' => $this->staff->chi_nhanh_id, 'nhan_vien_id' => $this->staff->id,
                'phan_ca_id' => $shift->id, 'loai' => $replacement ? 'doi_ca' : 'nghi',
                'ly_do' => 'Việc gia đình', 'ca_goc' => $shift->anhChupLich(), 'nhan_vien_thay_id' => $replacement?->id,
            ]);
            $this->actingAs($this->manager, 'staff')->post(route('staff.quanly.yeucau.duyet', $request), [
                'quyet_dinh' => $decision === 'tu_choi' ? 'tu_choi' : 'duyet', 'phan_hoi' => 'Phản hồi của quản lý',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $log = NhatKyThaoTac::latest('id')->firstOrFail();
            $this->assertSame('yeu_cau_ca.'.($decision === 'tu_choi' ? 'tu_choi' : 'duyet'), $log->hanh_dong);
            $this->assertSame('Phản hồi của quản lý', $log->sau['phan_hoi']);
            $this->assertSame($replacement?->id, $log->sau['nhan_vien_thay_id']);
            $this->assertSame($decision === 'duyet' ? 'co_phep' : 'di_lam', $shift->fresh()->trang_thai);
            if ($replacement) {
                $this->assertSame($this->staff->id, $log->truoc['ca']['nhan_vien_id']);
                $this->assertSame($replacement->id, $log->sau['ca']['nhan_vien_id']);
            }
        }
        $this->assertDatabaseCount('nhat_ky_thao_tac', 3);
    }

    public function test_employee_changes_do_not_log_passwords_or_hashes(): void
    {
        $data = ['ho_ten' => 'Nhân viên mới', 'email' => 'new@example.test', 'password' => 'super-secret',
            'vai_tro' => 'thu_ngan', 'trang_thai' => 'dang_lam'];
        $this->actingAs($this->manager, 'staff')->post(route('staff.quanly.nhanvien.luu'), $data)
            ->assertRedirect()->assertSessionHasNoErrors();
        $employee = NhanVien::where('email', $data['email'])->firstOrFail();
        $this->put(route('staff.quanly.nhanvien.capnhat', $employee), array_replace($data, [
            'ho_ten' => 'Tên mới', 'password' => 'another-secret',
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $this->patch(route('staff.quanly.nhanvien.doitrangthai', $employee))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['nhan_vien.tao', 'nhan_vien.sua', 'nhan_vien.doi_trang_thai'], NhatKyThaoTac::orderBy('id')->pluck('hanh_dong')->all());
        $edited = NhatKyThaoTac::where('hanh_dong', 'nhan_vien.sua')->firstOrFail();
        $this->assertStringContainsString('Đặt lại mật khẩu', $edited->tom_tat);
        $this->assertSame('Nhân viên mới', $edited->truoc['ho_ten']);
        $this->assertSame('Tên mới', $edited->sau['ho_ten']);
        $snapshots = NhatKyThaoTac::all()->map(fn ($log) => [$log->truoc, $log->sau])->toJson();
        foreach (['password', 'remember_token', 'super-secret', 'another-secret', $employee->fresh()->password] as $secret) {
            $this->assertStringNotContainsString($secret, $snapshots);
        }
    }

    public function test_service_recursively_removes_sensitive_keys(): void
    {
        $this->actingAs($this->manager, 'staff');
        $log = app(NhatKyThaoTacService::class)->ghi('nhan_vien.sua', $this->manager->chi_nhanh_id, 'Đặt lại mật khẩu', [
            'truoc' => ['password' => 'secret', 'remember_token' => 'token', 'ho_ten' => 'Tên cũ'],
            'sau' => ['nested' => ['PASSWORD' => 'hash', 'api_key' => 'key', 'ho_ten' => 'Tên mới']],
        ]);
        $this->assertSame(['ho_ten' => 'Tên cũ'], $log->truoc);
        $this->assertSame(['nested' => ['ho_ten' => 'Tên mới']], $log->sau);
    }

    public function test_history_is_scoped_and_renders_readable_escaped_details_and_filters(): void
    {
        $this->actingAs($this->manager, 'staff');
        $service = app(NhatKyThaoTacService::class);
        $service->ghi('phan_ca.sua', $this->manager->chi_nhanh_id, 'Ca được sửa', [
            'nhan_vien_lien_quan_id' => $this->staff->id,
            'truoc' => ['gio_bat_dau' => '08:00'], 'sau' => ['gio_bat_dau' => '14:00', 'ghi_chu' => '<script>alert(1)</script>'],
        ]);
        $service->ghi('nhan_vien.sua', $this->manager->chi_nhanh_id, 'Hồ sơ được sửa');
        $service->ghi('phan_ca.sua', $this->foreign->chi_nhanh_id, 'Bản ghi bí mật chi nhánh B');
        $this->get(route('staff.quanly.lichsu'))->assertOk()->assertSee('Ca được sửa')
            ->assertSee('Hồ sơ được sửa')->assertSee('Giờ bắt đầu')->assertSee('08:00')->assertSee('14:00')
            ->assertDontSee('Bản ghi bí mật chi nhánh B')->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('gio_bat_dau');
        $this->get(route('staff.quanly.lichsu', ['nhom' => 'phan_ca', 'nhan_vien_id' => $this->staff->id]))
            ->assertOk()->assertSee('Ca được sửa')->assertDontSee('Hồ sơ được sửa');
        $this->get(route('staff.quanly.lichsu', ['den_ngay' => '2026-11-06']))->assertOk()->assertDontSee('Ca được sửa');
        $this->get(route('staff.quanly.lichsu', ['tu_ngay' => '2026-11-08']))->assertOk()->assertDontSee('Ca được sửa');
        $this->get(route('staff.quanly.lichsu', ['nhan_vien_id' => $this->foreign->id]))->assertForbidden();
        $this->getJson(route('staff.quanly.lichsu', ['tu_ngay' => '2026-11-08', 'den_ngay' => '2026-11-07']))->assertUnprocessable();
    }

    public function test_history_paginates_thirty_records_and_keeps_filters(): void
    {
        $this->actingAs($this->manager, 'staff');
        for ($i = 0; $i < 31; $i++) {
            app(NhatKyThaoTacService::class)->ghi('phan_ca.tao', $this->manager->chi_nhanh_id, 'Ca số '.$i);
        }
        $this->get(route('staff.quanly.lichsu', ['nhom' => 'phan_ca']))->assertOk()
            ->assertViewHas('nhatKys', fn ($logs) => $logs->count() === 30 && $logs->total() === 31 && str_contains($logs->nextPageUrl(), 'nhom=phan_ca'));
    }

    public function test_non_managers_cannot_view_history(): void
    {
        foreach (['admin', 'chu', 'thu_ngan', 'nhan_vien_ban_ve', 'nhan_vien_dich_vu', 'nhan_vien_soat_ve', 'ky_thuat_vien'] as $role) {
            $staff = $this->employee($this->manager->chi_nhanh_id, $role, $role);
            $this->actingAs($staff, 'staff')->get(route('staff.quanly.lichsu'))->assertForbidden();
        }
        $this->manager->update(['chi_nhanh_id' => null]);
        $this->actingAs($this->manager, 'staff')->get(route('staff.quanly.lichsu'))->assertForbidden();
    }

    public function test_room_notifications_only_reach_active_managers_in_the_room_branch(): void
    {
        $second = $this->employee($this->manager->chi_nhanh_id, 'quan_ly', 'Quản lý thứ hai');
        $inactive = $this->employee($this->manager->chi_nhanh_id, 'quan_ly', 'Quản lý đã nghỉ');
        $inactive->update(['trang_thai' => 'da_nghi']);
        $foreignManager = $this->employee($this->foreign->chi_nhanh_id, 'quan_ly', 'Quản lý B');
        $room = $this->room();
        $this->clockIn();
        $this->actingAs($this->staff, 'staff')->post(route('staff.kythuat.luu'), [
            'phong_chieu_id' => $room->id, 'tieu_de' => 'Máy chiếu lỗi', 'muc_do' => 'nang',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $report = BaoTri::firstOrFail();
        $this->assertSame('moi', $report->trang_thai);
        $this->assertSame('hoat_dong', $room->fresh()->trang_thai);
        foreach ([$this->manager, $second] as $manager) {
            $notification = $manager->notifications()->firstOrFail()->data;
            $this->assertSame('su_co', $notification['loai']);
            $this->assertSame('Báo lỗi phòng mới', $notification['tieu_de']);
            $this->assertStringContainsString($room->ten_phong, $notification['noi_dung']);
            $this->assertStringContainsString('Nặng', $notification['noi_dung']);
            $this->assertStringContainsString($this->staff->ho_ten, $notification['noi_dung']);
        }
        $this->patch(route('staff.kythuat.trangthai', $report), ['trang_thai' => 'da_sua'])->assertSessionHasErrors('loi');
        $this->assertSame(1, $this->manager->notifications()->count());
        $report->update(['trang_thai' => 'dang_xu_ly']);
        $room->update(['trang_thai' => 'bao_tri']);
        $this->patch(route('staff.kythuat.trangthai', $report), ['trang_thai' => 'da_sua'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $this->manager->notifications()->get()->filter(fn ($n) => $n->data['tieu_de'] === 'Phòng đã sửa xong, chờ mở lại')->count());
        $this->patch(route('staff.kythuat.trangthai', $report), ['trang_thai' => 'da_sua'])->assertSessionHasErrors('loi');
        $this->assertSame(2, $this->manager->notifications()->count());
        $this->assertSame(2, $second->notifications()->count());
        foreach ([$inactive, $foreignManager, $this->staff, $this->foreign] as $staff) {
            $this->assertSame(0, $staff->notifications()->count());
        }
        $this->assertSame('bao_tri', $room->fresh()->trang_thai);
    }

    public function test_audit_failure_rolls_back_business_change(): void
    {
        $mock = Mockery::mock(NhatKyThaoTacService::class);
        $mock->shouldReceive('ghi')->once()->andThrow(new RuntimeException('Audit unavailable'));
        $this->app->instance(NhatKyThaoTacService::class, $mock);
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->manager, 'staff')->post(route('staff.quanly.phanca.luu'), $this->shiftData());
            $this->fail('Expected audit failure');
        } catch (RuntimeException $e) {
            $this->assertSame('Audit unavailable', $e->getMessage());
        }
        $this->assertDatabaseCount('phan_ca', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('nhat_ky_thao_tac', 0);
    }

    public function test_notification_failure_rolls_back_room_report(): void
    {
        $this->clockIn();
        $room = $this->room();
        Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('Notification unavailable'));
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->staff, 'staff')->post(route('staff.kythuat.luu'), [
                'phong_chieu_id' => $room->id, 'tieu_de' => 'Máy chiếu lỗi', 'muc_do' => 'vua',
            ]);
            $this->fail('Expected notification failure');
        } catch (RuntimeException $e) {
            $this->assertSame('Notification unavailable', $e->getMessage());
        }
        $this->assertDatabaseCount('bao_tri', 0);
    }

    private function employee(int $branchId, string $role, string $name): NhanVien
    {
        return NhanVien::create(['chi_nhanh_id' => $branchId, 'ho_ten' => $name, 'email' => uniqid().'@example.test',
            'password' => bcrypt('secret123'), 'vai_tro' => $role, 'trang_thai' => 'dang_lam']);
    }

    private function shiftData(): array
    {
        return ['nhan_vien_id' => $this->staff->id, 'ngay_lam' => '2026-11-08', 'gio_bat_dau' => '08:00',
            'gio_ket_thuc' => '12:00', 'trang_thai' => 'di_lam', 'ghi_chu' => 'Ca sáng'];
    }

    private function clockIn(): void
    {
        PhanCa::create(array_replace($this->shiftData(), ['chi_nhanh_id' => $this->staff->chi_nhanh_id,
            'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '09:00', 'bat_dau_thuc_te' => now()]));
    }

    private function room(): PhongChieu
    {
        return PhongChieu::create(['chi_nhanh_id' => $this->staff->chi_nhanh_id, 'ten_phong' => 'Phòng A1',
            'suc_chua' => 10, 'trang_thai' => 'hoat_dong']);
    }
}
