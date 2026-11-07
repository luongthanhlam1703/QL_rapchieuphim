<?php

namespace Tests\Feature;

use App\Models\NhanVien;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken {
            protected function runningUnitTests() { return false; }
        });
    }

    public function test_expired_login_returns_to_fresh_form_without_replaying_credentials(): void
    {
        $this->withSession(['_token' => 'current-token'])->post('/staff/login', [
            '_token' => 'expired-token', 'email' => 'admin@rap.com', 'password' => 'private-password',
        ])->assertRedirect(route('staff.login'))->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'admin@rap.com')->assertSessionMissing('_old_input.password');
        $this->assertGuest('staff');
        $this->get('/staff/login')->assertOk()->assertSee('Phiên đăng nhập đã hết hạn')
            ->assertSee('name="_token"', false)->assertDontSee('private-password');
    }

    public function test_admin_can_log_in_and_open_admin_pages_with_current_csrf_token(): void
    {
        $admin = NhanVien::create(['ho_ten' => 'Admin Test', 'email' => 'admin@example.test',
            'password' => Hash::make('test-password'), 'vai_tro' => 'admin', 'trang_thai' => 'dang_lam']);
        $this->get('/staff/login')->assertOk();
        $token = session()->token();
        $this->post('/staff/login', ['_token' => $token, 'email' => $admin->email, 'password' => 'test-password', 'vai_tro' => 'admin'])
            ->assertSessionHasNoErrors()->assertRedirect(route('staff.login'));
        $this->assertAuthenticatedAs($admin, 'staff');
        $this->get(route('staff.dashboard'))->assertRedirect(route('staff.login'));
        $this->get(route('staff.login'))->assertOk()->assertSee('Xin chào,')->assertSee($admin->ho_ten)->assertDontSee('id="login-form"', false);
        $this->get(route('admin.tag.index'))->assertOk();
    }

    public function test_expired_logout_of_guest_returns_to_login(): void
    {
        $this->withSession(['_token' => 'current-token'])->post('/staff/logout', ['_token' => 'expired-token'])
            ->assertRedirect(route('staff.logout.confirm'));
        $this->get('/staff/logout')->assertRedirect(route('staff.login'));
    }

    public function test_expired_logout_requires_fresh_confirmation_before_logging_out_active_staff(): void
    {
        $admin = NhanVien::create(['ho_ten' => 'Admin Test', 'email' => 'admin@example.test',
            'password' => Hash::make('test-password'), 'vai_tro' => 'admin', 'trang_thai' => 'dang_lam']);
        $this->actingAs($admin, 'staff')->withSession(['_token' => 'current-token'])
            ->post('/staff/logout', ['_token' => 'expired-token'])->assertRedirect(route('staff.logout.confirm'));
        $this->assertAuthenticatedAs($admin, 'staff');
        $this->get('/staff/logout')->assertOk()->assertSee('Xác nhận đăng xuất')->assertSee('name="_token"', false)
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertAuthenticatedAs($admin, 'staff');
        $this->post('/staff/logout', ['_token' => session()->token()])->assertRedirect(route('staff.login'));
        $this->assertGuest('staff');
        $this->assertDatabaseHas('nhat_ky_dang_nhap', ['nhan_vien_id' => $admin->id, 'ket_qua' => 'dang_xuat']);
    }

    public function test_internal_action_csrf_failure_returns_to_staff_login_while_login_and_logout_keep_their_handlers(): void
    {
        $this->withSession(['_token' => 'current-token'])->post('/staff/tiep-tuc', ['_token' => 'expired-token'])
            ->assertRedirect(route('staff.login'))->assertSessionHas('staff_session_expired');
        $this->postJson('/staff/logout', ['_token' => 'expired-token'])->assertStatus(419);
        $this->postJson('/staff/login', ['_token' => 'expired-token'])->assertStatus(419);
    }

    public function test_expired_admin_ajax_form_returns_internal_login_url_and_never_replays_action(): void
    {
        $this->withSession(['_token' => 'current-token'])->postJson('/admin/tag', ['_token' => 'expired-token'])
            ->assertUnauthorized()->assertJsonPath('redirect', route('staff.login'))
            ->assertJsonPath('message', \App\Http\Middleware\StaffIdleSession::MESSAGE);
        $this->assertGuest('staff');
    }

    public function test_login_form_lists_all_supported_roles(): void
    {
        $this->get('/staff/login')->assertOk()
            ->assertSee('name="vai_tro"', false)
            ->assertSeeInOrder(['Chọn chức vụ', 'Admin', 'Chủ', 'Quản lý', 'Thu ngân',
                'Nhân viên bán vé', 'Nhân viên dịch vụ', 'Nhân viên soát vé', 'Kỹ thuật viên', '</fieldset>', 'Email công việc', 'Mật khẩu', 'ĐĂNG NHẬP HỆ THỐNG'], false);
    }

    public function test_staff_cannot_log_in_with_another_role_even_with_remember_enabled(): void
    {
        $staff = NhanVien::create(['ho_ten' => 'Staff Test', 'email' => 'staff@example.test',
            'password' => Hash::make('test-password'), 'vai_tro' => 'nhan_vien_ban_ve', 'trang_thai' => 'dang_lam']);
        $this->get('/staff/login');
        $this->from('/staff/login')->post('/staff/login', [
            '_token' => session()->token(), 'email' => $staff->email, 'password' => 'test-password',
            'vai_tro' => 'admin', 'remember' => 'on',
        ])->assertRedirect('/staff/login')
            ->assertSessionHasErrors(['email' => 'Bạn không có quyền truy cập vào chức vụ này.'])
            ->assertSessionHasInput('email', $staff->email)->assertSessionHasInput('vai_tro', 'admin')
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest('staff');
        $this->assertNull($staff->fresh()->remember_token);
        $this->assertNull($staff->fresh()->dang_nhap_cuoi_luc);
        $this->assertDatabaseHas('nhat_ky_dang_nhap', ['nhan_vien_id' => $staff->id,
            'ket_qua' => 'that_bai', 'ly_do' => 'Không có quyền truy cập chức vụ: admin']);
        $this->get('/staff/login')->assertSee('Bạn không có quyền truy cập vào chức vụ này.');

        $this->post('/staff/login', ['_token' => session()->token(), 'email' => $staff->email,
            'password' => 'test-password', 'vai_tro' => 'nhan_vien_ban_ve'])
            ->assertSessionHasNoErrors()->assertRedirect(route('staff.login'));
        $this->assertAuthenticatedAs($staff, 'staff');
    }

    public function test_login_requires_a_valid_role(): void
    {
        $this->get('/staff/login');
        foreach ([null, 'invalid-role'] as $role) {
            $this->post('/staff/login', ['_token' => session()->token(), 'email' => 'staff@example.test',
                'password' => 'test-password', 'vai_tro' => $role])->assertSessionHasErrors('vai_tro');
            $this->assertGuest('staff');
        }
    }

    public function test_ajax_login_returns_welcome_with_fresh_tokens_and_continue_uses_actual_role(): void
    {
        $staff = NhanVien::create(['ho_ten' => 'Nhân viên CineViet', 'email' => 'staff@example.test',
            'password' => Hash::make('test-password'), 'vai_tro' => 'nhan_vien_ban_ve', 'trang_thai' => 'dang_lam']);
        $this->get('/staff/login');
        $response = $this->postJson('/staff/login', ['_token' => session()->token(), 'email' => $staff->email,
            'password' => 'test-password', 'vai_tro' => 'nhan_vien_ban_ve'])
            ->assertOk()->assertJsonStructure(['html'])->assertHeader('Cache-Control', 'no-store, private');
        $this->assertAuthenticatedAs($staff, 'staff');
        $html = $response->json('html');
        $this->assertStringContainsString('Xin chào,', $html);
        $this->assertStringContainsString($staff->ho_ten, $html);
        $this->assertStringContainsString('Nhân viên bán vé', $html);
        $this->assertStringContainsString('value="'.session()->token().'"', $html);
        $this->assertStringNotContainsString('test-password', $html);
        $this->post(route('staff.continue'), ['_token' => session()->token()])
            ->assertRedirect(route('staff.banve.index'));
        $this->get('/staff/login')->assertOk()->assertSee($staff->ho_ten)->assertDontSee('id="login-form"', false);
        $this->post(route('staff.logout'), ['_token' => session()->token()])->assertRedirect('/staff/login');
        $this->assertGuest('staff');
        $this->get('/staff/login')->assertSee('id="login-form"', false)->assertDontSee('id="welcome-heading"', false);
    }

    public function test_ajax_role_mismatch_returns_error_without_authenticating(): void
    {
        $staff = NhanVien::create(['ho_ten' => 'Staff Test', 'email' => 'staff@example.test',
            'password' => Hash::make('test-password'), 'vai_tro' => 'thu_ngan', 'trang_thai' => 'dang_lam']);
        $this->get('/staff/login');
        $this->postJson('/staff/login', ['_token' => session()->token(), 'email' => $staff->email,
            'password' => 'test-password', 'vai_tro' => 'admin'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Bạn không có quyền truy cập vào chức vụ này.');
        $this->assertGuest('staff');
    }

    public function test_wrong_password_does_not_reveal_role_mismatch(): void
    {
        $staff = NhanVien::create(['ho_ten' => 'Staff Test', 'email' => 'staff@example.test',
            'password' => Hash::make('test-password'), 'vai_tro' => 'thu_ngan', 'trang_thai' => 'dang_lam']);
        $this->get('/staff/login');
        $this->post('/staff/login', ['_token' => session()->token(), 'email' => $staff->email,
            'password' => 'wrong-password', 'vai_tro' => 'admin'])
            ->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng, hoặc tài khoản đã nghỉ.']);
        $this->assertGuest('staff');
    }
}
