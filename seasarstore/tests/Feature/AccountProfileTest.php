<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_account_can_view_profile_and_open_edit_form(): void
    {
        $account = $this->createAccount();

        $this->actingAs($account)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Tài khoản của tôi')
            ->assertSee('Hồ sơ cũ')
            ->assertSee('name="full_name"', false)
            ->assertSee('data-account-edit-toggle', false);
    }

    public function test_account_can_update_profile_and_change_password(): void
    {
        $account = $this->createAccount();

        $this->actingAs($account)
            ->patch(route('account.update'), [
                'username' => 'updated.user',
                'full_name' => 'Hồ sơ mới',
                'email' => 'updated@example.test',
                'phone' => '+84901234567',
                'current_password' => 'password123',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('success');

        $account->refresh();
        $this->assertSame('updated.user', $account->username);
        $this->assertSame('Hồ sơ mới', $account->full_name);
        $this->assertSame('updated@example.test', $account->email);
        $this->assertSame('+84901234567', $account->phone);
        $this->assertTrue(Hash::check('new-password-123', $account->password));
    }

    public function test_profile_changes_are_synced_to_the_customer_record(): void
    {
        $account = $this->createAccount();
        $account->update(['email' => 'old-profile@gmail.com']);
        $customer = Customer::create([
            'account_id' => $account->account_id,
            'full_name' => $account->full_name,
            'address' => 'Hà Nội',
            'phone' => $account->phone,
            'email' => 'old-profile@gmail.com',
            'password' => $account->password,
            'status' => true,
        ]);

        $this->actingAs($account)
            ->patch(route('account.update'), [
                'username' => $account->username,
                'full_name' => 'Tên đã cập nhật',
                'email' => 'updated-profile@gmail.com',
                'phone' => '0907654321',
            ])
            ->assertRedirect(route('account.show'));

        $this->assertDatabaseHas('customers', [
            'customer_id' => $customer->customer_id,
            'full_name' => 'Tên đã cập nhật',
            'email' => 'updated-profile@gmail.com',
            'phone' => '0907654321',
        ]);

        $this->post(route('logout'));
        $this->post(route('register.store'), [
            'full_name' => 'Tài khoản mới',
            'email' => 'old-profile@gmail.com',
            'phone' => '0901234599',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('seasarstore'));

        $this->assertDatabaseHas('accounts', ['email' => 'old-profile@gmail.com']);
    }

    public function test_profile_update_validates_unique_fields_phone_and_password_confirmation(): void
    {
        $account = $this->createAccount();
        Account::create([
            'username' => 'another.user',
            'full_name' => 'Tài khoản khác',
            'password' => Hash::make('password123'),
            'email' => 'another@example.test',
        ]);

        $this->actingAs($account)
            ->from(route('account.show'))
            ->patch(route('account.update'), [
                'username' => 'another.user',
                'full_name' => '',
                'email' => 'another@example.test',
                'phone' => 'not-a-phone',
                'current_password' => 'incorrect-password',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors([
                'username',
                'full_name',
                'email',
                'phone',
                'current_password',
                'password',
            ]);

        $this->assertSame('profile.user', $account->fresh()->username);
    }

    public function test_guest_is_redirected_from_account_profile(): void
    {
        $this->get(route('account.show'))
            ->assertRedirect(route('login'));
    }

    private function createAccount(): Account
    {
        return Account::create([
            'username' => 'profile.user',
            'full_name' => 'Hồ sơ cũ',
            'password' => Hash::make('password123'),
            'email' => 'profile@example.test',
            'phone' => '0901234567',
            'status' => true,
            'is_super_admin' => false,
        ]);
    }
}
