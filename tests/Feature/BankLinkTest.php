<?php

namespace Tests\Feature;

use App\Mail\BankLinkOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class BankLinkTest extends TestCase
{
    use RefreshDatabase;

    private const BANK = [
        'bank_name' => 'Vietcombank',
        'account_holder_name' => 'Nguyễn Văn An',
        'account_number' => '0012345678',
    ];

    public function test_email_and_phone_are_masked_by_default(): void
    {
        $this->actingAs(User::factory()->create(['so_dien_thoai' => '0900000001']))
            ->get(route('profile.edit'))->assertOk()
            ->assertSee('id="email" name="email" type="password"', false)
            ->assertSee('id="so_dien_thoai" name="so_dien_thoai" type="password"', false)
            ->assertSee('aria-controls="email"', false)
            ->assertSee('aria-controls="so_dien_thoai"', false)
            ->assertSee('Liên kết ngân hàng')
            ->assertSee('<optgroup label="Ngân hàng">', false)
            ->assertSee('<optgroup label="Ví điện tử">', false)
            ->assertSee('name="account_holder_name"', false);
    }

    public function test_code_is_sent_to_the_signed_in_account_and_consumed_on_confirmation(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson(route('profile.bank-link.otp'), self::BANK + ['email' => 'another@example.test'])
            ->assertOk()->assertJsonPath('retry_after', 60)->assertJsonPath('expires_in', 300)
            ->assertJsonMissingPath('otp');
        Mail::assertSent(BankLinkOtpMail::class, fn (BankLinkOtpMail $mail) => $mail->hasTo($user->email));
        Mail::assertSent(BankLinkOtpMail::class, 1);
        $otp = $this->lastCode();
        $confirm = route('profile.bank-link.confirm');

        $this->postJson($confirm, array_replace(self::BANK, ['account_number' => '0022345678', 'otp' => $otp]))
            ->assertUnprocessable();
        $this->postJson($confirm, array_replace(self::BANK, ['account_holder_name' => 'Nguyễn Văn Bình', 'otp' => $otp]))
            ->assertUnprocessable();
        $this->assertNull($user->bankLink()->firstOrFail()->bank_name);
        $this->postJson($confirm, self::BANK + ['otp' => $otp])
            ->assertOk()->assertJsonPath('masked_account_number', '•••• 5678')
            ->assertJsonMissingPath('account_number')->assertJsonMissingPath('account_holder_name');
        $link = $user->bankLink()->firstOrFail();
        $this->assertSame(self::BANK['bank_name'], $link->bank_name);
        $this->assertSame(self::BANK['account_holder_name'], $link->account_holder_name);
        $this->assertSame(self::BANK['account_number'], $link->account_number);
        $this->assertNotSame(self::BANK['account_number'], $link->getRawOriginal('account_number'));
        $this->assertNull($link->otp_digest);
        $this->postJson($confirm, self::BANK + ['otp' => $otp])->assertUnprocessable();
        $this->get(route('profile.edit'))->assertOk()
            ->assertSee('•••• 5678')->assertDontSee(self::BANK['account_number']);
    }

    public function test_a_supported_wallet_can_be_linked_and_all_details_are_required(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->actingAs($user);
        $send = route('profile.bank-link.otp');
        $confirm = route('profile.bank-link.confirm');
        $wallet = array_replace(self::BANK, ['bank_name' => 'MoMo']);

        $this->postJson($send, array_replace($wallet, ['bank_name' => 'Unlisted', 'account_holder_name' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors(['bank_name', 'account_holder_name']);
        Mail::assertNothingSent();

        $this->postJson($send, $wallet)->assertOk();
        $this->postJson($confirm, $wallet + ['otp' => $this->lastCode()])->assertOk()
            ->assertJsonPath('bank_name', 'MoMo');
        $this->assertDatabaseHas('bank_links', [
            'user_id' => $user->id,
            'bank_name' => 'MoMo',
            'account_holder_name' => $wallet['account_holder_name'],
        ]);
    }

    public function test_code_can_only_be_resent_after_a_minute_and_expires_after_five_minutes(): void
    {
        Mail::fake();
        $this->freezeSecond();
        $this->actingAs(User::factory()->create());
        $send = route('profile.bank-link.otp');
        $confirm = route('profile.bank-link.confirm');

        $this->postJson($send, self::BANK)->assertOk();
        $oldCode = $this->lastCode();
        $this->travel(59)->seconds();
        $this->postJson($send, self::BANK)->assertStatus(429)->assertHeader('Retry-After', '1');
        Mail::assertSentCount(1);

        $this->travel(1)->second();
        $this->postJson($send, self::BANK)->assertOk();
        $newCode = $this->lastCode();
        $this->postJson($confirm, self::BANK + ['otp' => $oldCode])->assertUnprocessable();
        $this->travel(5)->minutes();
        $this->postJson($confirm, self::BANK + ['otp' => $newCode])->assertUnprocessable();
        $this->assertDatabaseHas('bank_links', ['bank_name' => null]);
    }

    public function test_codes_are_limited_to_five_attempts_and_bound_to_the_original_email(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->actingAs($user);
        $send = route('profile.bank-link.otp');
        $confirm = route('profile.bank-link.confirm');
        $this->postJson($send, self::BANK)->assertOk();
        $otp = $this->lastCode();

        $oldEmail = $user->email;
        $user->update(['email' => 'changed@example.test']);
        $this->postJson($confirm, self::BANK + ['otp' => $otp])->assertUnprocessable();
        $user->update(['email' => $oldEmail]);
        $wrongOtp = $otp === '000000' ? '000001' : '000000';
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson($confirm, self::BANK + ['otp' => $wrongOtp])->assertUnprocessable();
        }
        $this->postJson($confirm, self::BANK + ['otp' => $otp])->assertUnprocessable()
            ->assertJsonPath('message', 'Bạn đã nhập sai quá nhiều lần. Hãy yêu cầu mã mới.');
        $this->assertDatabaseHas('bank_links', ['bank_name' => null]);
    }

    public function test_guest_cannot_send_or_confirm_and_failed_delivery_can_be_retried(): void
    {
        $this->postJson(route('profile.bank-link.otp'), self::BANK)->assertUnauthorized();
        $this->postJson(route('profile.bank-link.confirm'), self::BANK + ['otp' => '012345'])->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        Mail::shouldReceive('mailer')->once()->with('smtp')->andThrow(new TransportException('Delivery failed'));
        $this->postJson(route('profile.bank-link.otp'), self::BANK)->assertServiceUnavailable();
        $this->assertDatabaseCount('bank_links', 0);
    }

    private function lastCode(): string
    {
        return Mail::sent(BankLinkOtpMail::class)->last()->otp;
    }
}
