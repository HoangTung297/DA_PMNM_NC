<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Otp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_account_can_reset_password_with_one_time_email_code(): void
    {
        Mail::fake();
        $account = $this->createAccount();
        $customer = Customer::create([
            'account_id' => $account->account_id,
            'full_name' => 'Password Reset Customer',
            'address' => 'Hà Nội',
            'phone' => '0901234567',
            'email' => $account->email,
            'password' => Hash::make('old-password'),
            'status' => true,
        ]);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Quên mật khẩu');

        $this->post(route('password.email'), ['email' => strtoupper($account->email)])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('status');

        $code = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $otp = Otp::query()->where('email', $account->email)->firstOrFail();
        $this->assertTrue(Hash::check($code, $otp->otp_hash));
        $this->assertSame('', $otp->otp_code);

        $this->post(route('password.update'), [
            'email' => $account->email,
            'code' => $code,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password-123', $account->fresh()->password));
        $this->assertTrue(Hash::check('new-password-123', $customer->fresh()->password));
        $this->assertTrue($otp->fresh()->is_used);
        $this->post(route('login.store'), ['email' => $account->email, 'password' => 'new-password-123'])
            ->assertRedirect(route('seasarstore'));
    }

    public function test_password_reset_request_does_not_disclose_unknown_emails(): void
    {
        Mail::fake();

        $this->post(route('password.email'), ['email' => 'missing@example.test'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('status');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('otps', 0);
    }

    public function test_invalid_code_attempts_are_counted_and_code_expires(): void
    {
        Mail::fake();
        $account = $this->createAccount();

        $this->post(route('password.email'), ['email' => $account->email]);
        $otp = Otp::query()->firstOrFail();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$attempt])
                ->post(route('password.update'), [
                    'email' => $account->email,
                    'code' => '000000',
                    'password' => 'new-password-123',
                    'password_confirmation' => 'new-password-123',
                ])
                ->assertSessionHasErrors('code');
        }

        $this->assertSame(5, $otp->fresh()->failed_attempts);
        $this->assertTrue($otp->fresh()->is_used);
        $this->assertTrue(Hash::check('old-password', $account->fresh()->password));
    }

    public function test_expired_code_is_rejected_and_marked_used(): void
    {
        Mail::fake();
        $account = $this->createAccount();
        $this->post(route('password.email'), ['email' => $account->email]);
        $otp = Otp::query()->firstOrFail();
        $otp->update(['expiry_time' => now()->subMinute()]);

        $this->post(route('password.update'), [
            'email' => $account->email,
            'code' => '123456',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('code');

        $this->assertTrue($otp->fresh()->is_used);
        $this->assertTrue(Hash::check('old-password', $account->fresh()->password));
    }

    public function test_short_reset_password_is_rejected(): void
    {
        Mail::fake();
        $account = $this->createAccount();
        $this->post(route('password.email'), ['email' => $account->email]);
        $otp = Otp::query()->firstOrFail();

        $this->post(route('password.update'), [
            'email' => $account->email,
            'code' => '111111',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertSame(0, $otp->fresh()->failed_attempts);
    }

    private function createAccount(): Account
    {
        return Account::create([
            'username' => 'reset-customer',
            'full_name' => 'Reset Customer',
            'email' => 'reset@example.test',
            'password' => Hash::make('old-password'),
            'status' => true,
            'is_super_admin' => false,
        ]);
    }
}
