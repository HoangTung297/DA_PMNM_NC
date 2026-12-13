<?php

namespace Tests\Feature;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_shipping_and_store_settings(): void
    {
        $admin = Account::create([
            'username' => 'settings-admin',
            'full_name' => 'Admin',
            'email' => 'settings-admin@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Cài đặt cửa hàng');

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'store_name' => 'SEASAR Football',
                'store_email' => 'store@example.test',
                'currency' => 'VND',
                'shipping_fee' => 45000,
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('system_settings', [
            'store_name' => 'SEASAR Football',
            'store_email' => 'store@example.test',
            'currency' => 'VND',
            'shipping_fee' => 45000,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('SEASAR Football')
            ->assertSee('mailto:store@example.test');
    }

    public function test_store_settings_validate_email_currency_and_nonnegative_shipping(): void
    {
        $admin = Account::create([
            'username' => 'settings-admin',
            'full_name' => 'Admin',
            'email' => 'settings-admin@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                'store_name' => 'SEASAR',
                'store_email' => 'not-an-email',
                'currency' => 'USD',
                'shipping_fee' => -1,
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors(['store_email', 'currency', 'shipping_fee']);

        $this->assertDatabaseCount('system_settings', 0);
    }
}
