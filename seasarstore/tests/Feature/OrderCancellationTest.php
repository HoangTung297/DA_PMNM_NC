<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_cancel_pending_order_and_stock_is_restored_once(): void
    {
        [$account, $order, $mapping] = $this->createOrder();

        $this->actingAs($account)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Hủy đơn hàng');

        $this->actingAs($account)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('Hủy đơn');

        $this->actingAs($account)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('Cancelled', $order->fresh()->status);
        $this->assertSame(5, $this->stockFor($mapping));
        $this->actingAs($account)
            ->get(route('orders.show', $order))
            ->assertDontSee('Hủy đơn hàng');
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->order_id,
            'status' => 'Cancelled',
            'changed_by' => $account->account_id,
            'note' => 'Đơn hàng được khách hàng hủy.',
        ]);

        $this->actingAs($account)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(5, $this->stockFor($mapping));
        $this->assertSame(2, OrderStatusHistory::query()->where('order_id', $order->order_id)->count());
    }

    public function test_customer_cannot_cancel_another_accounts_order_or_an_order_already_confirmed(): void
    {
        [$owner, $order, $mapping] = $this->createOrder();
        $otherAccount = $this->createAccount('other');

        $this->actingAs($otherAccount)
            ->post(route('orders.cancel', $order))
            ->assertNotFound();

        $admin = Account::create([
            'username' => 'order-admin',
            'full_name' => 'Admin',
            'password' => Hash::make('password'),
            'email' => 'order-admin@example.test',
            'status' => true,
            'is_super_admin' => true,
        ]);
        $this->actingAs($admin)
            ->patch(route('admin.catalog.update', ['sizes', $mapping->size_id]), [
                'size_name' => 'Large',
                'size_type' => 'Clothing',
            ])
            ->assertSessionHasErrors('size_name');

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'Confirmed'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->actingAs($owner)
            ->from(route('account.orders.index'))
            ->post(route('orders.cancel', $order))
            ->assertSessionHasErrors('status');

        $this->assertSame('Confirmed', $order->fresh()->status);
        $this->assertSame(3, $this->stockFor($mapping));
    }

    public function test_admin_product_edit_preserves_order_size_mapping_for_later_stock_restoration(): void
    {
        [$account, $order, $mapping, $product] = $this->createOrder();
        $admin = Account::create([
            'username' => 'inventory-admin',
            'full_name' => 'Admin',
            'password' => Hash::make('password'),
            'email' => 'inventory-admin@example.test',
            'status' => true,
            'is_super_admin' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'product_name' => $product->product_name,
                'category_id' => $product->category_id,
                'brand_id' => $product->brand_id,
                'unit' => $product->unit,
                'selling_price' => $product->selling_price,
                'discount' => $product->discount,
                'status' => $product->status,
                'stock' => [],
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->actingAs($account)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(2, $this->stockFor($mapping));
        $this->assertDatabaseHas('product_size_mappings', [
            'product_id' => $product->product_id,
            'size_id' => $mapping->size_id,
            'stock_quantity' => 2,
            'is_active' => true,
        ]);
    }

    private function createOrder(): array
    {
        $account = $this->createAccount('owner');
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo kiểm thử hủy đơn',
            'category_id' => $category->category_id,
            'brand_id' => $brand->brand_id,
            'unit' => 'Cái',
            'selling_price' => 500000,
            'discount' => 0,
            'status' => 'Active',
        ]);
        $size = ProductSize::create(['size_name' => 'M', 'size_type' => 'Clothing']);
        $mapping = ProductSizeMapping::create([
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'stock_quantity' => 3,
            'is_active' => true,
        ]);
        $customer = Customer::create([
            'account_id' => $account->account_id,
            'full_name' => 'Người mua',
            'address' => 'Hà Nội',
            'phone' => '0901234567',
            'email' => 'owner@example.test',
            'password' => Hash::make('password'),
            'status' => true,
        ]);
        $order = Order::create([
            'customer_id' => $customer->customer_id,
            'status' => 'Pending',
            'receiver_name' => 'Người mua',
            'receiver_phone' => '0901234567',
            'shipping_address' => 'Hà Nội',
            'payment_method' => 'COD',
            'shipping_fee' => 0,
            'total_price' => 1000000,
        ]);
        OrderDetail::create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'quantity' => 2,
            'unit_price' => 500000,
            'discount' => 0,
            'subtotal' => 1000000,
        ]);
        OrderStatusHistory::create([
            'order_id' => $order->order_id,
            'status' => 'Pending',
            'note' => 'Đơn hàng đã được tạo.',
        ]);

        return [$account, $order, $mapping, $product];
    }

    private function createAccount(string $username): Account
    {
        return Account::create([
            'username' => 'order-'.$username,
            'full_name' => 'Người mua',
            'password' => Hash::make('password'),
            'email' => $username.'@example.test',
            'status' => true,
            'is_super_admin' => false,
        ]);
    }

    private function stockFor(ProductSizeMapping $mapping): int
    {
        return (int) ProductSizeMapping::query()
            ->where('product_id', $mapping->product_id)
            ->where('size_id', $mapping->size_id)
            ->value('stock_quantity');
    }
}
