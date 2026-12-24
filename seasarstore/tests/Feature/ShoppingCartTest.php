<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Account;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShoppingCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_cards_add_default_available_size_and_show_discounted_price(): void
    {
        [$product, $size] = $this->createProductWithSize(7, 10);

        $this->get(route('seasarstore'))
            ->assertOk()
            ->assertSee('Thêm vào giỏ')
            ->assertSee('data-cart-form', false)
            ->assertSee('1.800.000', false)
            ->assertSee('2.000.000đ', false)
            ->assertSee('name="size_id"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('max="7"', false)
            ->assertSee('value="'.$size->size_id.'"', false);

        $response = $this->actingAs($this->createAccount())->post(route('cart.store'), [
            'product_id' => $product->product_id,
            'quantity' => 1,
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->product_name)
            ->assertSee('M')
            ->assertSee('1.800.000đ')
            ->assertSee('name="quantity"', false)
            ->assertSee('max="7"', false)
            ->assertSee('value="1"', false)
            ->assertSee('data-cart-auto-update', false)
            ->assertDontSee('>Cập nhật</button>', false)
            ->assertSee('cart-count">1</span>', false);
    }

    public function test_cart_store_returns_updated_count_for_ajax_additions(): void
    {
        [$product, $size] = $this->createProductWithSize(7, 0);
        $otherSize = ProductSize::create(['size_name' => 'L', 'size_type' => 'Clothing']);
        ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $otherSize->size_id,
            'stock_quantity' => 6,
            'is_active' => true,
        ]);

        $this->actingAs($this->createAccount())
            ->postJson(route('cart.store'), [
                'product_id' => $product->product_id,
                'size_id' => $size->size_id,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Đã thêm sản phẩm vào giỏ hàng.')
            ->assertJsonPath('cart_count', 1)
            ->assertSessionHas('cart');

        $this->postJson(route('cart.store'), [
            'product_id' => $product->product_id,
            'size_id' => $otherSize->size_id,
            'quantity' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('cart_count', 2)
            ->assertSessionHas("cart.{$product->product_id}_{$otherSize->size_id}.quantity", 3);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('cart-count">2</span>', false)
            ->assertSee('Giỏ hàng (2 mặt hàng)', false);
    }

    public function test_cart_can_change_size_and_merge_matching_items(): void
    {
        [$product, $size] = $this->createProductWithSize(5, 0);
        $otherSize = ProductSize::create(['size_name' => 'L', 'size_type' => 'Clothing']);
        ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $otherSize->size_id,
            'stock_quantity' => 6,
            'is_active' => true,
        ]);
        $oldKey = $product->product_id.'_'.$size->size_id;
        $newKey = $product->product_id.'_'.$otherSize->size_id;

        $this->withSession([
            'cart' => [
                $oldKey => [
                    'product_id' => $product->product_id,
                    'size_id' => $size->size_id,
                    'quantity' => 2,
                ],
                $newKey => [
                    'product_id' => $product->product_id,
                    'size_id' => $otherSize->size_id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->patch(route('cart.update', $oldKey), [
            'size_id' => $otherSize->size_id,
            'quantity' => 2,
        ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionMissing("cart.{$oldKey}")
            ->assertSessionHas("cart.{$newKey}.quantity", 3);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('L')
            ->assertSee('Số lượng');
    }

    public function test_cart_updates_and_removes_items(): void
    {
        [$product, $size] = $this->createProductWithSize(5, 0);
        $key = $product->product_id.'_'.$size->size_id;

        $this->withSession([
            'cart' => [
                $key => [
                    'product_id' => $product->product_id,
                    'size_id' => $size->size_id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->patch(route('cart.update', $key), [
            'quantity' => 3,
            'size_id' => $size->size_id,
        ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionMissing('success')
            ->assertSessionHas("cart.{$key}.quantity", 3);

        $this->delete(route('cart.destroy', $key))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', []);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Giỏ hàng đang trống');
    }

    public function test_cart_rejects_quantities_above_size_stock(): void
    {
        [$product, $size] = $this->createProductWithSize(2, 0);

        $this->actingAs($this->createAccount())
            ->from(route('products.show', $product))
            ->post(route('cart.store'), [
                'product_id' => $product->product_id,
                'size_id' => $size->size_id,
                'quantity' => 3,
            ])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHasErrors('quantity')
            ->assertSessionMissing('cart');
    }

    public function test_product_detail_has_add_to_cart_form_with_available_sizes(): void
    {
        [$product, $size] = $this->createProductWithSize(4, 10);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Thêm vào giỏ hàng')
            ->assertSee('name="size_id"', false)
            ->assertSee('value="'.$size->size_id.'"', false)
            ->assertSee('max="4"', false);

        $this->actingAs($this->createAccount())
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Thêm vào giỏ hàng')
            ->assertSee('name="size_id"', false)
            ->assertSee('value="'.$size->size_id.'"', false)
            ->assertSee('max="4"', false);
    }

    public function test_guest_cannot_add_products_to_cart(): void
    {
        [$product] = $this->createProductWithSize(4, 0);

        $this->post(route('cart.store'), [
            'product_id' => $product->product_id,
            'quantity' => 1,
        ])
            ->assertRedirect(route('login'))
            ->assertSessionMissing('cart');
    }

    private function createProductWithSize(int $stock, int $discount): array
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo đấu kiểm thử',
            'description' => 'Áo thể thao kiểm thử',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 2000000,
            'discount' => $discount,
            'status' => 'Active',
        ]);
        $size = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'stock_quantity' => $stock,
            'is_active' => true,
        ]);

        return [$product, $size];
    }

    private function createAccount(): Account
    {
        return Account::create([
            'username' => fake()->unique()->userName(),
            'password' => Hash::make('password'),
            'status' => true,
        ]);
    }
}
