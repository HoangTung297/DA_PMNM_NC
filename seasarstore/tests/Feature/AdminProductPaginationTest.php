<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProductPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_list_has_one_styled_pagination_and_preserves_search(): void
    {
        $admin = Account::create([
            'username' => 'admin',
            'full_name' => 'Test Admin',
            'password' => Hash::make('password'),
            'email' => 'admin@example.test',
            'status' => true,
            'is_super_admin' => true,
        ]);
        $category = Category::create(['category_name' => 'Jerseys']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);

        foreach (range(1, 13) as $number) {
            Product::create([
                'product_name' => "Jersey {$number}",
                'category_id' => $category->category_id,
                'brand_id' => $brand->brand_id,
                'unit' => 'Cái',
                'selling_price' => 100000,
                'discount' => 0,
                'status' => 'Active',
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.products.index', ['search' => 'Jersey']));

        $response->assertOk()
            ->assertSee('Hiển thị')
            ->assertSee('1–12')
            ->assertSee('13')
            ->assertSee('search=Jersey&amp;page=2', false);

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'aria-label="Điều hướng trang sản phẩm"')
        );
    }
}
