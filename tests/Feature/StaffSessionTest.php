<?php

namespace Tests\Feature;

use App\Http\Middleware\StaffIdleSession;
use App\Models\NhanVien;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffSessionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): NhanVien
    {
        return NhanVien::create(['ho_ten' => 'Admin', 'email' => 'idle@example.test',
            'password' => bcrypt('password'), 'vai_tro' => 'admin', 'trang_thai' => 'dang_lam']);
    }

    public function test_internal_guest_returns_to_internal_login_with_toast(): void
    {
        $this->get('/admin/tag')->assertRedirect(route('staff.login'))
            ->assertSessionHas('staff_session_expired', StaffIdleSession::MESSAGE);
        $this->get('/staff/login')->assertOk()->assertSee(StaffIdleSession::MESSAGE);
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_cookie_names_are_separate(): void
    {
        $name = config('session.cookie');
        $this->get('/staff/login')->assertCookie($name . '-staff')->assertCookieMissing($name);
        $this->get('/login')->assertCookie($name)->assertCookieMissing($name . '-staff');
    }

    public function test_activity_renews_idle_window_instead_of_expiring_two_hours_after_login(): void
    {
        $this->actingAs($this->admin(), 'staff')->withSession(['staff_last_activity' => now()->timestamp]);
        $this->travel(119)->minutes();
        $this->get(route('admin.tag.index'))->assertOk();
        $this->assertEquals(now()->timestamp, session('staff_last_activity'));
        $this->travel(119)->minutes();
        $this->postJson(route('staff.session.activity'))->assertNoContent();
        $this->assertAuthenticated('staff');
    }

    public function test_two_hours_idle_blocks_post_before_mutating_data(): void
    {
        $this->actingAs($this->admin(), 'staff')->withSession(['staff_last_activity' => now()->timestamp]);
        $this->travel(120)->minutes();
        $this->post(route('staff.continue'))->assertRedirect(route('staff.login'))
            ->assertSessionHas('staff_session_expired', StaffIdleSession::MESSAGE);
        $this->assertGuest('staff');
    }

    public function test_background_refresh_does_not_extend_idle_window(): void
    {
        $last = now()->timestamp;
        $this->actingAs($this->admin(), 'staff')->withSession(['staff_last_activity' => $last]);
        $this->travel(119)->minutes();
        $this->get(route('admin.tag.index'), ['X-Staff-Background' => '1'])->assertOk();
        $this->assertEquals($last, session('staff_last_activity'));
        $this->travel(1)->minutes();
        $this->getJson(route('admin.tag.index'), ['X-Staff-Background' => '1'])->assertUnauthorized()
            ->assertJsonPath('redirect', route('staff.login'));
        $this->assertGuest('staff');
    }

    public function test_logging_out_internal_session_does_not_destroy_customer_session(): void
    {
        config(['session.driver' => 'database']);
        app('session')->forgetDrivers();
        $admin = $this->admin();
        $customer = User::factory()->create();
        $customerId = Str::random(40);
        $staffId = Str::random(40);
        foreach ([
            $customerId => [Auth::guard('web')->getName() => $customer->id],
            $staffId => [Auth::guard('staff')->getName() => $admin->id, 'staff_last_activity' => now()->timestamp],
        ] as $id => $payload) {
            DB::table('sessions')->insert(['id' => $id, 'payload' => base64_encode(serialize($payload)),
                'last_activity' => now()->timestamp]);
        }
        $this->withCookies([config('session.cookie') => $customerId, config('session.cookie') . '-staff' => $staffId]);
        $this->get(route('admin.tag.index'))->assertOk();
        $this->post(route('staff.logout'))->assertRedirect(route('staff.login'));
        $this->assertDatabaseHas('sessions', ['id' => $customerId]);
        // Reset in-memory guards/store to emulate the next browser request.
        Auth::forgetGuards();
        Auth::setDefaultDriver('web');
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($customer, 'web');
    }
}
