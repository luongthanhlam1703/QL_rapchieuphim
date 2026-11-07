<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_remember_flag_cannot_create_a_persistent_customer_login(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
            'remember' => 'on',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertNull($user->fresh()->remember_token);
        $this->assertSame(0, $response->getCookie(config('session.cookie'))->getExpiresTime());
    }

    public function test_legacy_remember_cookie_cannot_restore_customer_login(): void
    {
        $user = User::factory()->create(['remember_token' => 'legacy-remember-token']);
        $cookieName = Auth::guard('web')->getRecallerName();
        $cookieValue = $user->id.'|'.$user->remember_token.'|'.$user->password;

        $response = $this->withCookie($cookieName, $cookieValue)->get('/profile');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertCookieExpired($cookieName);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
