<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_view_and_lock_or_unlock_customer_account(): void
    {
        $admin = $this->createAdmin();
        $account = Account::create([
            'username' => 'managed-customer',
            'full_name' => 'Managed Customer',
            'email' => 'managed@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => false,
        ]);
        $customer = Customer::create([
            'account_id' => $account->account_id,
            'full_name' => 'Managed Customer',
            'address' => 'Hà Nội',
            'phone' => '0901234567',
            'email' => 'managed@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => 'Managed', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Managed Customer')
            ->assertSee('Chi tiết');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('managed@example.test')
            ->assertSee('Khóa tài khoản')
            ->assertSee('Khách hàng chưa có đơn hàng.');

        $this->actingAs($admin)
            ->patch(route('admin.customers.update', $customer), ['status' => '0'])
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', ['customer_id' => $customer->customer_id, 'status' => false]);
        $this->assertDatabaseHas('accounts', ['account_id' => $account->account_id, 'status' => false]);
        $this->post(route('login.store'), ['email' => $account->email, 'password' => 'password123'])
            ->assertRedirect('/');

        $this->actingAs($admin)
            ->patch(route('admin.customers.update', $customer), ['status' => '1'])
            ->assertRedirect(route('admin.customers.show', $customer));
        $this->assertDatabaseHas('accounts', ['account_id' => $account->account_id, 'status' => true]);
    }

    public function test_admin_cannot_lock_another_admin_account(): void
    {
        $admin = $this->createAdmin();
        $adminCustomer = Customer::create([
            'account_id' => $admin->account_id,
            'full_name' => 'Admin',
            'address' => 'Hà Nội',
            'phone' => '0909876543',
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.customers.update', $adminCustomer), ['status' => '0'])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->status);
    }

    public function test_customer_status_filter_matches_the_combined_display_status(): void
    {
        $admin = $this->createAdmin();
        $account = Account::create([
            'username' => 'legacy-locked-customer',
            'full_name' => 'Legacy Customer',
            'email' => 'legacy@example.test',
            'password' => Hash::make('password123'),
            'status' => false,
            'is_super_admin' => false,
        ]);
        Customer::create([
            'account_id' => $account->account_id,
            'full_name' => 'Legacy Customer',
            'address' => 'Hà Nội',
            'phone' => '0901111222',
            'email' => 'legacy@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['status' => 'locked']))
            ->assertOk()
            ->assertSee('Legacy Customer')
            ->assertSee('Đã khóa');

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['status' => 'active']))
            ->assertOk()
            ->assertDontSee('Legacy Customer');
    }

    private function createAdmin(): Account
    {
        return Account::create([
            'username' => 'customer-admin',
            'full_name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => true,
        ]);
    }
}
