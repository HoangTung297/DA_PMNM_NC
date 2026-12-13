<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\League;
use App\Models\Product;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreProductFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_combines_search_brand_category_and_price_filters(): void
    {
        [$shoes, $jerseys, $adidas, $nike] = $this->createCatalogOptions();
        $matching = $this->createProduct($shoes, $adidas, 'Predator Elite Boots', 2000000, 'Firm-ground football boots');
        $this->createProduct($shoes, $adidas, 'Copa League Boots', 1500000, 'Leather football boots');
        $this->createProduct($shoes, $nike, 'Phantom GX Boots', 2200000, 'Control football boots');
        $this->createProduct($jerseys, $adidas, 'Predator Training Jersey', 1800000, 'Football training top');
        $this->createProduct($shoes, $adidas, 'Predator Pro Boots', 3000000, 'Premium football boots');
        $this->createProduct($shoes, $adidas, 'Predator Discontinued Boots', 1900000, 'Football boots', 'Inactive');

        $response = $this->get(route('seasarstore', [
            'search' => 'Predator',
            'category' => $shoes->category_id,
            'brand' => $adidas->brand_id,
            'min_price' => 1000000,
            'max_price' => 2500000,
            'sort' => 'price_asc',
        ]));

        $response->assertOk()
            ->assertSee($matching->product_name)
            ->assertDontSee('Copa League Boots')
            ->assertDontSee('Phantom GX Boots')
            ->assertDontSee('Predator Training Jersey')
            ->assertDontSee('Predator Pro Boots')
            ->assertDontSee('Predator Discontinued Boots')
            ->assertSee('name="search" value="Predator"', false)
            ->assertSee('name="min_price" min="0" step="1000" value="1000000"', false);
    }

    public function test_storefront_search_matches_related_team_and_sorting_orders_prices(): void
    {
        [$shoes, , $adidas] = $this->createCatalogOptions();
        $this->createProduct($shoes, $adidas, 'Predator League Boots', 2400000, 'Football boots', 'Active', 'Manchester City');
        $this->createProduct($shoes, $adidas, 'Predator Elite Boots', 6900000, 'Football boots', 'Active', 'Manchester City');

        $response = $this->get(route('seasarstore', [
            'search' => 'Manchester City',
            'sort' => 'price_asc',
        ]));

        $response->assertOk()
            ->assertSeeInOrder(['Predator League Boots', 'Predator Elite Boots'])
            ->assertSee('value="price_asc" selected', false);
    }

    public function test_storefront_search_ignores_vietnamese_diacritics_and_combines_words(): void
    {
        [$jerseys, , $adidas] = $this->createCatalogOptions();
        $product = $this->createProduct(
            $jerseys,
            $adidas,
            'Áo đấu sân nhà',
            1450000,
            'Trang phục thi đấu chính thức',
            'Active',
            'Đội tuyển Việt Nam',
        );

        $response = $this->get(route('seasarstore', [
            'search' => 'ao dau viet nam',
        ]));

        $response->assertOk()
            ->assertSee($product->product_name)
            ->assertSee('name="search" value="ao dau viet nam"', false);
    }

    public function test_header_search_is_available_and_shipping_announcement_is_removed(): void
    {
        $response = $this->get(route('seasarstore'));

        $response->assertOk()
            ->assertDontSee('Miễn phí vận chuyển cho đơn từ 799.000đ')
            ->assertSee('data-search-toggle', false)
            ->assertSee('id="header-search-panel"', false)
            ->assertSee('id="header-product-search"', false);
    }

    public function test_search_pagination_links_keep_the_results_section_as_the_load_target(): void
    {
        [$shoes, , $adidas] = $this->createCatalogOptions();

        foreach (range(1, 9) as $number) {
            $this->createProduct($shoes, $adidas, "Football Boots {$number}", 1000000, 'Training boots');
        }

        $this->get(route('seasarstore', ['search' => 'boots']))
            ->assertOk()
            ->assertSee('search=boots&amp;page=2#shop', false);
    }

    public function test_storefront_validates_price_range(): void
    {
        $response = $this->from(route('seasarstore'))->get(route('seasarstore', [
            'min_price' => 500000,
            'max_price' => 100000,
        ]));

        $response->assertRedirect(route('seasarstore'))
            ->assertSessionHasErrors('max_price');
    }

    private function createCatalogOptions(): array
    {
        return [
            Category::create(['category_name' => 'Football Boots']),
            Category::create(['category_name' => 'Jerseys']),
            Brand::create(['brand_name' => 'Adidas']),
            Brand::create(['brand_name' => 'Nike']),
        ];
    }

    private function createProduct(
        Category $category,
        Brand $brand,
        string $name,
        int $price,
        string $description,
        string $status = 'Active',
        ?string $teamName = null,
    ): Product {
        $productData = [
            'product_name' => $name,
            'description' => $description,
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => $price,
            'discount' => 0,
            'status' => $status,
        ];

        if ($teamName) {
            $league = League::firstOrCreate(['league_name' => 'Premier League']);
            $team = Team::firstOrCreate([
                'team_name' => $teamName,
            ], [
                'league_id' => $league->league_id,
            ]);
            $productData['team_id'] = $team->team_id;
        }

        return Product::create($productData);
    }
}
