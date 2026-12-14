<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_and_is_logged_in(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Tạo tài khoản')
            ->assertSee(route('login'));

        $this->post(route('register.store'), [
            'full_name' => 'Nguyễn Văn An',
            'email' => 'an@gmail.com',
            'phone' => '0901234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect(route('seasarstore'))
            ->assertSessionHas('success', 'Tạo tài khoản thành công.');

        $account = Account::query()->where('email', 'an@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($account);
        $this->assertSame('Nguyễn Văn An', $account->full_name);
        $this->assertSame('0901234567', $account->phone);
        $this->assertFalse($account->is_super_admin);
        $this->assertTrue(Hash::check('password123', $account->password));
        $this->assertDatabaseHas('customers', [
            'account_id' => $account->account_id,
            'full_name' => 'Nguyễn Văn An',
            'email' => 'an@gmail.com',
            'phone' => '0901234567',
        ]);

        $admin = Account::create([
            'username' => 'registration-admin',
            'full_name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => true,
        ]);
        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Nguyễn Văn An')
            ->assertSee('an@gmail.com');
    }

    public function test_registration_rejects_duplicate_email_and_invalid_password_confirmation(): void
    {
        Account::create([
            'username' => 'existing.user',
            'full_name' => 'Tài khoản có sẵn',
            'email' => 'existing@gmail.com',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => false,
        ]);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'full_name' => 'Tài khoản mới',
                'email' => 'existing@gmail.com',
                'phone' => '0901234568',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');

        $this->from(route('register'))
            ->post(route('register.store'), [
                'full_name' => 'Tài khoản mới',
                'email' => 'new@gmail.com',
                'phone' => '0901234569',
                'password' => 'x',
                'password_confirmation' => 'not-the-same',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('accounts', ['email' => 'new@gmail.com']);
    }

    public function test_registration_rejects_passwords_shorter_than_eight_characters(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [
                'full_name' => 'Tài khoản mới',
                'email' => 'short-password@gmail.com',
                'phone' => '0901234569',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('accounts', ['email' => 'short-password@gmail.com']);
    }

    public function test_registration_requires_phone_and_gmail_address(): void
    {
        $payload = [
            'full_name' => 'Tài khoản mới',
            'email' => 'new@example.test',
            'password' => 'x',
            'password_confirmation' => 'x',
        ];

        $this->from(route('register'))
            ->post(route('register.store'), $payload)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'phone']);

        $payload['email'] = 'new@gmail.com';
        $payload['phone'] = 'not-a-phone';

        $this->from(route('register'))
            ->post(route('register.store'), $payload)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('phone');
    }

    public function test_registration_rejects_phone_already_used_by_another_account_or_customer(): void
    {
        Account::create([
            'username' => 'phone.owner',
            'full_name' => 'Chủ số điện thoại',
            'email' => 'phone.owner@gmail.com',
            'phone' => '0901234567',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => false,
        ]);

        Customer::create([
            'full_name' => 'Khách hàng có sẵn',
            'address' => 'Hà Nội',
            'phone' => '0901234568',
            'email' => 'customer@gmail.com',
            'password' => Hash::make('password123'),
            'status' => true,
        ]);

        foreach (['0901234567', '0901234568'] as $phone) {
            $this->from(route('register'))
                ->post(route('register.store'), [
                    'full_name' => 'Tài khoản mới',
                    'email' => 'new'.substr($phone, -1).'@gmail.com',
                    'phone' => $phone,
                    'password' => 'x',
                    'password_confirmation' => 'x',
                ])
                ->assertRedirect(route('register'))
                ->assertSessionHasErrors('phone');
        }
    }

    public function test_registration_rejects_email_already_used_by_a_linked_customer(): void
    {
        $account = Account::create([
            'username' => 'linked.customer',
            'full_name' => 'Khách hàng đã có tài khoản',
            'email' => 'linked@gmail.com',
            'phone' => '0901234567',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => false,
        ]);
        Customer::create([
            'account_id' => $account->account_id,
            'full_name' => 'Khách hàng đã có tài khoản',
            'address' => 'Hà Nội',
            'phone' => '0901234567',
            'email' => 'linked@gmail.com',
            'password' => Hash::make('password123'),
            'status' => true,
        ]);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'full_name' => 'Tài khoản khác',
                'email' => 'linked@gmail.com',
                'phone' => '0901234569',
                'password' => 'x',
                'password_confirmation' => 'x',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');
    }

    public function test_registration_links_an_existing_customer_profile_to_the_new_account(): void
    {
        $customer = Customer::create([
            'full_name' => 'Khách hàng cũ',
            'address' => 'Hà Nội',
            'phone' => '0901234567',
            'email' => 'returning@gmail.com',
            'password' => Hash::make('old-password'),
            'status' => true,
        ]);

        $this->post(route('register.store'), [
            'full_name' => 'Khách hàng quay lại',
            'email' => 'returning@gmail.com',
            'phone' => '0901234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect(route('seasarstore'))
            ->assertSessionHas('success');

        $account = Account::query()->where('email', 'returning@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($account);
        $this->assertSame($account->account_id, $customer->fresh()->account_id);
        $this->assertSame('Khách hàng quay lại', $customer->fresh()->full_name);
    }

    public function test_backfill_migration_adds_customer_profiles_for_existing_accounts(): void
    {
        $account = Account::create([
            'username' => 'legacy.account',
            'full_name' => 'Tài khoản cũ',
            'email' => 'legacy.account@gmail.com',
            'phone' => '0901234588',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => false,
        ]);

        $migration = require database_path('migrations/2026_12_14_000001_backfill_customer_profiles_for_accounts.php');
        $migration->up();
        $migration->up();

        $this->assertSame(1, Customer::query()->where('account_id', $account->account_id)->count());
        $this->assertDatabaseHas('customers', [
            'account_id' => $account->account_id,
            'full_name' => 'Tài khoản cũ',
            'email' => 'legacy.account@gmail.com',
            'phone' => '0901234588',
        ]);
    }

    public function test_backfill_migration_preserves_existing_account_phone_numbers_up_to_twenty_characters(): void
    {
        $account = Account::create([
            'username' => 'long-phone.account',
            'full_name' => 'Tài khoản số dài',
            'email' => 'long-phone@gmail.com',
            'phone' => '0901234567890123',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => false,
        ]);

        $migration = require database_path('migrations/2026_12_14_000002_expand_customer_phone_and_backfill_accounts.php');
        $migration->up();

        $this->assertDatabaseHas('customers', [
            'account_id' => $account->account_id,
            'phone' => '0901234567890123',
        ]);
    }
}
