<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProductSizeCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_shows_only_size_groups_for_the_selected_category(): void
    {
        $admin = $this->createAdmin();
        $clothingCategory = Category::create(['category_name' => 'Áo đấu']);
        $shoeCategory = Category::create(['category_name' => 'Giày bóng đá']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo kiểm thử',
            'category_id' => $clothingCategory->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 100000,
            'discount' => 0,
            'status' => 'Active',
        ]);
        ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        ProductSize::create(['size_name' => '20', 'size_type' => 'Kids']);
        ProductSize::create(['size_name' => '42', 'size_type' => 'Shoes']);
        ProductSize::create(['size_name' => 'Free', 'size_type' => 'Free']);

        $response = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Size quần áo')
            ->assertSee('Size trẻ em')
            ->assertSee('data-size-group="Shoes"', false)
            ->assertSee('data-size-group="Free"', false)
            ->assertSee("data-size-types='[\"Shoes\"]'", false);

        $this->assertMatchesRegularExpression('/data-size-group="Shoes"\s+hidden/', $response->getContent());
        $this->assertMatchesRegularExpression('/data-size-group="Free"\s+hidden/', $response->getContent());
        $this->assertMatchesRegularExpression(
            '/name="stock\['.ProductSize::where('size_type', 'Shoes')->value('size_id').'\]"[^>]*disabled/',
            $response->getContent(),
        );
    }

    public function test_admin_cannot_submit_size_stock_from_another_category_type(): void
    {
        $admin = $this->createAdmin();
        $shoeCategory = Category::create(['category_name' => 'Giày bóng đá']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $clothingSize = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'product_name' => 'Giày không hợp size',
                'category_id' => $shoeCategory->category_id,
                'brand_id' => $brand->brand_id,
                'unit' => 'Đôi',
                'selling_price' => 100000,
                'discount' => 0,
                'status' => 'Active',
                'stock' => [$clothingSize->size_id => 8],
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('stock');

        $this->assertDatabaseMissing('products', ['product_name' => 'Giày không hợp size']);
    }

    private function createAdmin(): Account
    {
        return Account::create([
            'username' => 'size-admin',
            'full_name' => 'Admin',
            'password' => Hash::make('password'),
            'email' => 'size-admin@example.test',
            'status' => true,
            'is_super_admin' => true,
        ]);
    }
}
