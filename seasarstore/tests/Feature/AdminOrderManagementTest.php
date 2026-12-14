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

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_find_and_update_a_recently_placed_order(): void
    {
        $admin = $this->createAdmin();
        [$order] = $this->createOrder();

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => $order->order_number]))
            ->assertOk()
            ->assertSee('Quản lý đơn hàng')
            ->assertSee('#'.$order->order_number)
            ->assertSee('Nguyễn Văn B');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Đơn hàng mới')
            ->assertSee('#'.$order->order_number);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), [
                'status' => 'Confirmed',
                'return_to_index' => '1',
                'search' => 'Nguyễn',
                'page' => 2,
            ])
            ->assertRedirect(route('admin.orders.index', ['search' => 'Nguyễn', 'page' => 2]))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => 'Nguyễn', 'page' => 2]))
            ->assertOk()
            ->assertSee('Trạng thái đơn hàng đã được cập nhật.')
            ->assertSee('Quản lý đơn hàng');

        $this->assertDatabaseHas('orders', [
            'order_id' => $order->order_id,
            'status' => 'Confirmed',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->order_id,
            'status' => 'Confirmed',
            'changed_by' => $admin->account_id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Đã xác nhận')
            ->assertSee('Cập nhật trạng thái');
    }

    public function test_cancelling_order_restores_stock_and_cancelled_order_cannot_be_reopened(): void
    {
        $admin = $this->createAdmin();
        [$order, $mapping] = $this->createOrder(quantity: 2, stock: 3);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'Cancelled'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('product_size_mappings', [
            'product_id' => $mapping->product_id,
            'size_id' => $mapping->size_id,
            'stock_quantity' => 5,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'Pending'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('product_size_mappings', [
            'product_id' => $mapping->product_id,
            'size_id' => $mapping->size_id,
            'stock_quantity' => 5,
        ]);
    }

    public function test_admin_order_transitions_must_follow_the_fulfillment_flow(): void
    {
        $admin = $this->createAdmin();
        [$order] = $this->createOrder();

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'Shipping'])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'Confirmed'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'Shipping'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'Confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('Shipping', $order->fresh()->status);
    }

    public function test_non_admin_cannot_manage_orders(): void
    {
        $customer = Account::create([
            'username' => 'customer-account',
            'full_name' => 'Customer',
            'password' => Hash::make('password'),
            'email' => 'customer@example.test',
            'status' => true,
            'is_super_admin' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.orders.index'))
            ->assertRedirect(route('admin.login'));
    }

    private function createAdmin(): Account
    {
        return Account::create([
            'username' => 'admin-account',
            'full_name' => 'Admin',
            'password' => Hash::make('password'),
            'email' => 'admin@example.test',
            'status' => true,
            'is_super_admin' => true,
        ]);
    }

    private function createOrder(int $quantity = 1, int $stock = 5): array
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo kiểm thử đơn hàng',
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
            'stock_quantity' => $stock,
            'is_active' => true,
        ]);
        $customer = Customer::create([
            'full_name' => 'Nguyễn Văn B',
            'address' => 'Hà Nội',
            'phone' => '0901234567',
            'email' => 'buyer@example.test',
            'password' => Hash::make('password'),
            'status' => true,
        ]);
        $order = Order::create([
            'customer_id' => $customer->customer_id,
            'status' => 'Pending',
            'receiver_name' => $customer->full_name,
            'receiver_phone' => $customer->phone,
            'shipping_address' => $customer->address,
            'payment_method' => 'COD',
            'shipping_fee' => 30000,
            'total_price' => 500000 * $quantity + 30000,
        ]);
        OrderDetail::create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'quantity' => $quantity,
            'unit_price' => 500000,
            'discount' => 0,
            'subtotal' => 500000 * $quantity,
        ]);

        return [$order, $mapping];
    }
}
