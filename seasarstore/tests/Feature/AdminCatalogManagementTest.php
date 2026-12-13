<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_search_and_paginate_catalog_records(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.catalog.store', 'categories'), [
                'category_name' => 'Áo đấu',
                'description' => 'Trang phục thi đấu',
            ])
            ->assertRedirect(route('admin.catalog.index', 'categories'))
            ->assertSessionHas('success');

        $category = Category::query()->where('category_name', 'Áo đấu')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['categories', $category->category_id]), [
                'category_name' => 'Áo thi đấu',
                'description' => 'Trang phục bóng đá',
            ])
            ->assertRedirect(route('admin.catalog.index', 'categories'));

        $this->actingAs($admin)
            ->get(route('admin.catalog.index', ['categories', 'search' => 'Áo thi đấu']))
            ->assertOk()
            ->assertSee('Áo thi đấu');

        $this->actingAs($admin)
            ->post(route('admin.catalog.store', 'brands'), ['brand_name' => 'SEASAR'])
            ->assertRedirect(route('admin.catalog.index', 'brands'));

        foreach (range(1, 13) as $number) {
            Brand::create(['brand_name' => 'Brand '.$number]);
        }
        $this->actingAs($admin)
            ->get(route('admin.catalog.index', ['brands', 'search' => 'Brand']))
            ->assertOk()
            ->assertSee('search=Brand&amp;page=2', false);

        $this->actingAs($admin)
            ->post(route('admin.catalog.store', 'sizes'), [
                'size_name' => 'XL',
                'size_type' => 'Clothing',
            ])
            ->assertRedirect(route('admin.catalog.index', 'sizes'));
        $this->actingAs($admin)
            ->post(route('admin.catalog.store', 'sizes'), [
                'size_name' => 'XL',
                'size_type' => 'Shoes',
            ])
            ->assertRedirect(route('admin.catalog.index', 'sizes'));

        $this->assertDatabaseHas('categories', ['category_name' => 'Áo thi đấu']);
        $this->assertDatabaseHas('brands', ['brand_name' => 'SEASAR']);
        $this->assertDatabaseHas('product_sizes', ['size_name' => 'XL', 'size_type' => 'Clothing']);
        $this->assertDatabaseHas('product_sizes', ['size_name' => 'XL', 'size_type' => 'Shoes']);
    }

    public function test_catalog_rejects_duplicate_names_and_invalid_size_types(): void
    {
        $admin = $this->createAdmin();
        Category::create(['category_name' => 'Áo đấu']);
        ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);

        $this->actingAs($admin)
            ->from(route('admin.catalog.index', 'categories'))
            ->post(route('admin.catalog.store', 'categories'), ['category_name' => 'Áo đấu'])
            ->assertRedirect(route('admin.catalog.index', 'categories'))
            ->assertSessionHasErrors('category_name');

        $this->actingAs($admin)
            ->from(route('admin.catalog.index', 'sizes'))
            ->post(route('admin.catalog.store', 'sizes'), [
                'size_name' => 'M',
                'size_type' => 'Clothing',
            ])
            ->assertRedirect(route('admin.catalog.index', 'sizes'))
            ->assertSessionHasErrors('size_name');

        $this->actingAs($admin)
            ->from(route('admin.catalog.index', 'sizes'))
            ->post(route('admin.catalog.store', 'sizes'), [
                'size_name' => 'XL',
                'size_type' => 'Unknown',
            ])
            ->assertRedirect(route('admin.catalog.index', 'sizes'))
            ->assertSessionHasErrors('size_type');
    }

    public function test_catalog_records_in_use_cannot_be_deleted_or_made_incompatible(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $size = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        $product = Product::create([
            'product_name' => 'Áo đấu kiểm thử',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 100000,
            'discount' => 0,
            'status' => 'Active',
        ]);
        ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'stock_quantity' => 4,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.catalog.destroy', ['categories', $category->category_id]))
            ->assertRedirect(route('admin.catalog.index', 'categories'))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['categories', $category->category_id]), [
                'category_name' => 'Giày bóng đá',
            ])
            ->assertSessionHasErrors('category_name');

        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['sizes', $size->size_id]), [
                'size_name' => 'M',
                'size_type' => 'Shoes',
            ])
            ->assertSessionHasErrors('size_type');

        $this->actingAs($admin)
            ->delete(route('admin.catalog.destroy', ['sizes', $size->size_id]))
            ->assertRedirect(route('admin.catalog.index', 'sizes'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('product_sizes', ['size_id' => $size->size_id, 'size_type' => 'Clothing']);
    }

    public function test_non_admin_cannot_manage_catalog_records(): void
    {
        $customer = Account::create([
            'username' => 'catalog-customer',
            'full_name' => 'Customer',
            'password' => Hash::make('password'),
            'email' => 'catalog-customer@example.test',
            'status' => true,
            'is_super_admin' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.catalog.index', 'categories'))
            ->assertRedirect(route('seasarstore'));

        $this->actingAs($customer)
            ->post(route('admin.catalog.store', 'brands'), ['brand_name' => 'Blocked'])
            ->assertRedirect(route('seasarstore'));

        $this->assertDatabaseMissing('brands', ['brand_name' => 'Blocked']);
    }

    private function createAdmin(): Account
    {
        return Account::create([
            'username' => 'catalog-admin',
            'full_name' => 'Catalog Admin',
            'password' => Hash::make('password'),
            'email' => 'catalog-admin@example.test',
            'status' => true,
            'is_super_admin' => true,
        ]);
    }
}
