<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductSchemaAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_only_shows_active_products_and_active_stock(): void
    {
        [$category, $brand] = $this->createCatalogReferences();
        $size = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        $activeProduct = $this->createProduct($category, $brand, 'Active jersey', 'Active');
        $inactiveProduct = $this->createProduct($category, $brand, 'Inactive jersey', 'Inactive');

        ProductSizeMapping::create([
            'product_id' => $activeProduct->product_id,
            'size_id' => $size->size_id,
            'stock_quantity' => 20,
            'is_active' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Active jersey')
            ->assertDontSee('Inactive jersey')
            ->assertSee('Hết hàng');
    }

    public function test_admin_can_create_product_using_normalized_schema(): void
    {
        $admin = $this->createAdmin();
        [$category, $brand] = $this->createCatalogReferences();
        $size = ProductSize::create(['size_name' => 'L', 'size_type' => 'Clothing']);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'product_name' => 'Created jersey',
            'description' => 'Test product description',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 250000,
            'discount' => 10,
            'status' => 'Active',
            'image_url' => 'https://example.test/jersey.jpg',
            'stock' => [$size->size_id => 6],
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $product = Product::where('product_name', 'Created jersey')->firstOrFail();

        $this->assertDatabaseHas('products', [
            'product_id' => $product->product_id,
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'selling_price' => 250000,
        ]);
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->product_id,
            'image_url' => 'https://example.test/jersey.jpg',
            'is_main' => true,
        ]);
        $this->assertDatabaseHas('product_size_mappings', [
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'stock_quantity' => 6,
            'is_active' => true,
        ]);

        $this->get(route('admin.products.index'))->assertOk()->assertSee('Created jersey');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.customers.index'))->assertOk();
    }

    public function test_admin_login_uses_active_account_record(): void
    {
        $admin = $this->createAdmin();

        $response = $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_non_admin_account_cannot_open_admin_routes(): void
    {
        $account = Account::create([
            'username' => 'staff',
            'full_name' => 'Test Staff',
            'password' => Hash::make('password'),
            'email' => 'staff@example.test',
            'status' => true,
            'is_super_admin' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'password',
        ])->assertRedirect(route('seasarstore'));

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Đăng nhập quản trị')
            ->assertSee(route('admin.login.store'));

        $this->post(route('admin.login.store'), [
            'email' => $account->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');
        $this->assertAuthenticatedAs($account);

        $admin = $this->createAdmin();
        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_cannot_delete_a_product_referenced_by_an_order(): void
    {
        $admin = $this->createAdmin();
        [$category, $brand] = $this->createCatalogReferences();
        $size = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        $product = $this->createProduct($category, $brand, 'Ordered jersey', 'Active');
        $customer = Customer::create([
            'full_name' => 'Test Customer',
            'address' => 'Test address',
            'phone' => '0900000001',
            'email' => 'customer@example.test',
            'password' => Hash::make('password'),
        ]);
        $order = Order::create([
            'customer_id' => $customer->customer_id,
            'receiver_name' => $customer->full_name,
            'receiver_phone' => $customer->phone,
            'shipping_address' => $customer->address,
            'payment_method' => 'COD',
            'total_price' => 100000,
        ]);
        OrderDetail::create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'quantity' => 1,
            'unit_price' => 100000,
            'subtotal' => 100000,
        ]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['product_id' => $product->product_id]);
        $this->assertDatabaseHas('order_details', ['product_id' => $product->product_id]);
        $response->assertSessionHas('error');
    }

    private function createCatalogReferences(): array
    {
        return [
            Category::create(['category_name' => 'Jerseys']),
            Brand::create(['brand_name' => 'SEASAR']),
        ];
    }

    private function createProduct(Category $category, Brand $brand, string $name, string $status): Product
    {
        return Product::create([
            'product_name' => $name,
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 100000,
            'discount' => 0,
            'status' => $status,
        ]);
    }

    private function createAdmin(): Account
    {
        return Account::create([
            'username' => 'admin',
            'full_name' => 'Test Admin',
            'password' => Hash::make('password'),
            'email' => 'admin@example.test',
            'status' => true,
            'is_super_admin' => true,
        ]);
    }
}
