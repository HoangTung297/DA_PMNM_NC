<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_navigation_opens_a_dedicated_catalog_with_all_active_products_paginated(): void
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);

        foreach (range(1, 13) as $number) {
            Product::create([
                'product_name' => 'Sản phẩm kiểm thử '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'category_id' => $category->category_id,
                'brand_id' => $brand->brand_id,
                'unit' => 'Cái',
                'selling_price' => 500000,
                'discount' => 0,
                'status' => 'Active',
            ]);
        }
        Product::create([
            'product_name' => 'Sản phẩm đã ngừng bán',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 500000,
            'discount' => 0,
            'status' => 'Inactive',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('products.index').'"', false)
            ->assertDontSee('brand-dot')
            ->assertDontSee('cảm hứng.</em>', false)
            ->assertDontSee('nhịp chơi.</em>', false)
            ->assertDontSee('trận tới.</em>', false);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Tất cả')
            ->assertDontSee('sản phẩm.</em>', false)
            ->assertDontSee('trận tới.</em>', false)
            ->assertSee('13 sản phẩm phù hợp')
            ->assertSee('Sản phẩm kiểm thử 13')
            ->assertSee('Sản phẩm kiểm thử 02')
            ->assertDontSee('Sản phẩm kiểm thử 01')
            ->assertDontSee('Sản phẩm đã ngừng bán')
            ->assertSee('products?page=2#shop', false);

        $this->get(route('products.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Sản phẩm kiểm thử 01');
    }

    public function test_product_detail_route_remains_available_alongside_catalog_route(): void
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo đấu kiểm thử',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 500000,
            'discount' => 0,
            'status' => 'Active',
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Áo đấu kiểm thử');
    }

    public function test_catalog_product_cards_allow_size_and_quantity_selection(): void
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo đấu có tùy chọn',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 500000,
            'discount' => 0,
            'status' => 'Active',
        ]);
        $size = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'stock_quantity' => 8,
            'is_active' => true,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('name="size_id"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('max="8"', false)
            ->assertSee('value="'.$size->size_id.'"', false);
    }

        public function test_catalog_can_search_filter_and_sort_products(): void
    {
        $catAo = Category::create(['category_name' => 'Áo đấu']);
        $catGiay = Category::create(['category_name' => 'Giày bóng đá']);
        $brandNike = Brand::create(['brand_name' => 'Nike']);
        $brandAdidas = Brand::create(['brand_name' => 'Adidas']);

        $ao = Product::create([
            'product_name' => 'Áo đấu Việt Nam',
            'category_id' => $catAo->category_id,
            'brand_id' => $brandNike->brand_id,
            'unit' => 'Cái',
            'selling_price' => 300000,
            'discount' => 0,
            'status' => 'Active',
        ]);
        $giay = Product::create([
            'product_name' => 'Giày Predator Elite',
            'category_id' => $catGiay->category_id,
            'brand_id' => $brandAdidas->brand_id,
            'unit' => 'Đôi',
            'selling_price' => 2500000,
            'discount' => 0,
            'status' => 'Active',
        ]);

        // Test tìm kiếm không dấu
        $this->get(route('products.index', ['search' => 'viet nam']))
            ->assertOk()
            ->assertSee($ao->product_name)
            ->assertDontSee($giay->product_name);

        // Test lọc theo danh mục, thương hiệu và khoảng giá
        $this->get(route('products.index', [
            'category' => $catGiay->category_id,
            'brand' => $brandAdidas->brand_id,
            'min_price' => 1000000,
            'max_price' => 3000000,
        ]))
            ->assertOk()
            ->assertSee($giay->product_name)
            ->assertDontSee($ao->product_name);

        // Test sắp xếp giá tăng dần
        $this->get(route('products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$ao->product_name, $giay->product_name]);
    }
}
