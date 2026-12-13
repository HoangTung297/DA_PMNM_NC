<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\League;
use App\Models\Product;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStoreReferenceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_leagues_and_teams_and_search_them(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->post(route('admin.catalog.store', 'leagues'), [
                'league_name' => 'V.League',
                'country' => 'Vietnam',
                'type' => 'National',
                'logo_url' => 'https://example.test/league.svg',
            ])
            ->assertRedirect(route('admin.catalog.index', 'leagues'));

        $league = League::query()->where('league_name', 'V.League')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.catalog.store', 'teams'), [
                'team_name' => 'Hanoi FC',
                'league_id' => $league->league_id,
                'country' => 'Vietnam',
                'logo_url' => 'https://example.test/team.svg',
            ])
            ->assertRedirect(route('admin.catalog.index', 'teams'));

        $team = Team::query()->where('team_name', 'Hanoi FC')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.catalog.index', ['teams', 'search' => 'Hanoi']))
            ->assertOk()
            ->assertSee('Hanoi FC')
            ->assertSee('V.League');

        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['teams', $team->team_id]), [
                'team_name' => 'Hanoi City FC',
                'league_id' => '',
                'country' => 'Vietnam',
                'logo_url' => '',
            ])
            ->assertRedirect(route('admin.catalog.index', 'teams'));

        $this->assertDatabaseHas('teams', [
            'team_id' => $team->team_id,
            'team_name' => 'Hanoi City FC',
            'league_id' => null,
        ]);
    }

    public function test_referenced_leagues_and_teams_cannot_be_deleted_or_renamed(): void
    {
        $admin = $this->createAdmin();
        $league = League::create(['league_name' => 'Premier League']);
        $team = Team::create(['team_name' => 'Manchester City', 'league_id' => $league->league_id]);
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo đội bóng',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'league_id' => $league->league_id,
            'team_id' => $team->team_id,
            'unit' => 'Cái',
            'selling_price' => 100000,
            'discount' => 0,
            'status' => 'Active',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.catalog.destroy', ['leagues', $league->league_id]))
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->delete(route('admin.catalog.destroy', ['teams', $team->team_id]))
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['leagues', $league->league_id]), [
                'league_name' => 'Premier League',
                'country' => 'England',
            ])
            ->assertRedirect(route('admin.catalog.index', 'leagues'));
        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['teams', $team->team_id]), [
                'team_name' => 'Manchester City',
                'league_id' => $league->league_id,
                'country' => 'England',
            ])
            ->assertRedirect(route('admin.catalog.index', 'teams'));
        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['leagues', $league->league_id]), [
                'league_name' => 'New League',
            ])
            ->assertSessionHasErrors('league_name');
        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['teams', $team->team_id]), [
                'team_name' => 'New Team',
                'league_id' => $league->league_id,
            ])
            ->assertSessionHasErrors('team_name');

        $this->assertDatabaseHas('products', ['product_id' => $product->product_id]);
    }

    private function createAdmin(): Account
    {
        return Account::create([
            'username' => 'reference-admin',
            'full_name' => 'Admin',
            'email' => 'reference-admin@example.test',
            'password' => Hash::make('password123'),
            'status' => true,
            'is_super_admin' => true,
        ]);
    }
}
