<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\League;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_detail_shows_catalog_information_gallery_sizes_and_stock(): void
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'Adidas']);
        $league = League::create(['league_name' => 'Premier League']);
        $team = Team::create([
            'team_name' => 'Manchester City',
            'league_id' => $league->league_id,
        ]);
        $product = Product::create([
            'product_name' => 'Áo đấu Manchester City Home',
            'description' => 'Áo thi đấu sân nhà phiên bản cổ động viên.',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'league_id' => $league->league_id,
            'team_id' => $team->team_id,
            'unit' => 'Cái',
            'selling_price' => 2000000,
            'discount' => 10,
            'season' => '2025/26',
            'kit_type' => 'Home',
            'version' => 'Fan',
            'target_group' => 'Men',
            'status' => 'Active',
        ]);
        $sizeM = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        $sizeL = ProductSize::create(['size_name' => 'L', 'size_type' => 'Clothing']);

        ProductImage::create([
            'product_id' => $product->product_id,
            'image_url' => 'https://images.example.test/city-front.jpg',
            'is_main' => true,
        ]);
        ProductImage::create([
            'product_id' => $product->product_id,
            'image_url' => 'https://images.example.test/city-back.jpg',
            'is_main' => false,
        ]);
        ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $sizeM->size_id,
            'stock_quantity' => 7,
            'is_active' => true,
        ]);
        ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $sizeL->size_id,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);

        $response = $this->get(route('products.show', $product));

        $response->assertOk()
            ->assertSee($product->product_name)
            ->assertSee($product->description)
            ->assertSee('1.800.000đ')
            ->assertSee('2.000.000đ')
            ->assertSee('Manchester City')
            ->assertSee('Premier League')
            ->assertSee('2025/26')
            ->assertSee('Còn 7')
            ->assertSee('Hết hàng')
            ->assertSee('city-front.jpg')
            ->assertSee('city-back.jpg')
            ->assertSee('data-gallery-thumbnail', false);
    }

    public function test_inactive_products_are_not_available_on_the_storefront_detail_page(): void
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'Adidas']);
        $product = Product::create([
            'product_name' => 'Discontinued jersey',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'selling_price' => 100000,
            'status' => 'Inactive',
        ]);

        $this->get(route('products.show', $product))->assertNotFound();
    }
}
