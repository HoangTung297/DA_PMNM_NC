<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductSize;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FootballShopSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_fifty_catalog_products_with_images_and_sizes(): void
    {
        $this->seed();

        $this->assertDatabaseCount('products', 54);

        $boot = Product::query()
            ->where('product_name', 'Giày bóng đá Nike Mercurial Vapor 16 Elite Firm Ground')
            ->firstOrFail();
        $size = ProductSize::query()
            ->where('size_name', '42')
            ->where('size_type', 'Shoes')
            ->firstOrFail();

        $this->assertDatabaseHas('product_images', [
            'product_id' => $boot->product_id,
            'image_url' => '/images/products/'.$boot->product_id.'.webp',
            'is_main' => true,
        ]);
        $this->assertFileExists(public_path("images/products/{$boot->product_id}.webp"));
        $this->get(route('products.show', $boot))
            ->assertOk()
            ->assertSee('/images/products/'.$boot->product_id.'.webp', false);
        $this->assertDatabaseHas('product_size_mappings', [
            'product_id' => $boot->product_id,
            'size_id' => $size->size_id,
            'stock_quantity' => 12,
            'is_active' => true,
        ]);

        $jersey = Product::query()
            ->where('product_name', 'Áo đấu Adidas Bayern Munich 2025/26 Home Authentic')
            ->firstOrFail();

        $this->assertSame('Bundesliga', $jersey->league->league_name);
        $this->assertSame('Bayern Munich', $jersey->team->team_name);
    }
}
