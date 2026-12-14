<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_cod_order_decrements_stock_and_clears_cart(): void
    {
        [$product, $size] = $this->createProductWithSize(stock: 5, discount: 10);
        $account = $this->createAccount();
        SystemSetting::create(['shipping_fee' => 30000]);
        $cartKey = $product->product_id.'_'.$size->size_id;

        $response = $this->actingAs($account)
            ->withSession([
                'cart' => [
                    $cartKey => [
                        'product_id' => $product->product_id,
                        'size_id' => $size->size_id,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyễn Thị B',
                'receiver_phone' => '0901234567',
                'email' => 'buyer@example.test',
                'shipping_address' => '12 Đường Láng, Hà Nội',
                'note' => 'Giao giờ hành chính',
                'payment_method' => 'Online',
                'total_price' => 1,
            ]);

        $order = Order::with('details')->firstOrFail();
        $response->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success')
            ->assertSessionMissing('cart');

        $this->assertSame('Pending', $order->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $order->order_number);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->order_id,
            'status' => 'Pending',
            'changed_by' => null,
        ]);
        $this->assertSame('COD', $order->payment_method);
        $this->assertEquals(30000, $order->shipping_fee);
        $this->assertEquals(3630000, $order->total_price);
        $this->assertEquals(400000, $order->discount_amount);
        $this->assertCount(1, $order->details);
        $this->assertSame(2, $order->details->first()->quantity);
        $this->assertEquals(3600000, $order->details->first()->subtotal);
        $this->assertSame(3, ProductSizeMapping::query()
            ->where('product_id', $product->product_id)
            ->where('size_id', $size->size_id)
            ->value('stock_quantity'));

        $customer = Customer::where('account_id', $account->account_id)->firstOrFail();
        $this->assertSame($customer->customer_id, $order->customer_id);
        $this->assertSame('Nguyễn Thị B', $customer->full_name);
        $this->assertSame('buyer@example.test', $customer->email);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Theo dõi đơn hàng')
            ->assertSee('#'.$order->order_number)
            ->assertSee('Thanh toán khi nhận hàng')
            ->assertSee('Lịch sử trạng thái')
            ->assertSee('Chờ xác nhận');
    }

    public function test_order_numbers_are_unique_six_digit_values(): void
    {
        $customer = Customer::create([
            'full_name' => 'Người mua',
            'address' => 'Hà Nội',
            'phone' => '0901234567',
            'email' => 'order-number@example.test',
            'password' => Hash::make('password'),
            'status' => true,
        ]);
        $orderDetails = [
            'customer_id' => $customer->customer_id,
            'status' => 'Pending',
            'receiver_name' => $customer->full_name,
            'receiver_phone' => $customer->phone,
            'shipping_address' => $customer->address,
            'payment_method' => 'COD',
            'total_price' => 100000,
        ];

        $firstOrder = Order::create($orderDetails);
        $secondOrder = Order::create($orderDetails);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $firstOrder->order_number);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $secondOrder->order_number);
        $this->assertNotSame($firstOrder->order_number, $secondOrder->order_number);
    }

    public function test_account_can_view_only_its_own_order_history(): void
    {
        [$product, $size] = $this->createProductWithSize(stock: 3);
        $account = $this->createAccount();
        $cartKey = $product->product_id.'_'.$size->size_id;

        $this->actingAs($account)
            ->withSession([
                'cart' => [
                    $cartKey => [
                        'product_id' => $product->product_id,
                        'size_id' => $size->size_id,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyễn Thị B',
                'receiver_phone' => '0901234567',
                'email' => 'buyer@example.test',
                'shipping_address' => '12 Đường Láng, Hà Nội',
            ]);

        $order = Order::firstOrFail();
        $this->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('Lịch sử đơn hàng')
            ->assertSee('Đơn #'.$order->order_number)
            ->assertSee('Theo dõi đơn');

        $otherAccount = $this->createAccount();
        $this->actingAs($otherAccount)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('Bạn chưa có đơn hàng nào')
            ->assertDontSee('Đơn #'.$order->order_number);
    }

    public function test_guest_is_redirected_to_login_to_checkout(): void
    {
        $this->get(route('checkout.create'))
            ->assertRedirect(route('login'));

        $account = $this->createAccount();
        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'password',
        ])->assertRedirect(route('checkout.create'));
    }

    public function test_checkout_rejects_insufficient_stock_without_creating_order(): void
    {
        [$product, $size] = $this->createProductWithSize(stock: 1);
        $account = $this->createAccount();
        $cartKey = $product->product_id.'_'.$size->size_id;

        $this->actingAs($account)
            ->withSession([
                'cart' => [
                    $cartKey => [
                        'product_id' => $product->product_id,
                        'size_id' => $size->size_id,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyễn Thị B',
                'receiver_phone' => '0901234567',
                'email' => 'buyer@example.test',
                'shipping_address' => '12 Đường Láng, Hà Nội',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('cart')
            ->assertSessionHas("cart.{$cartKey}.quantity", 2);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, ProductSizeMapping::query()
            ->where('product_id', $product->product_id)
            ->where('size_id', $size->size_id)
            ->value('stock_quantity'));
    }

    public function test_account_cannot_view_another_accounts_order(): void
    {
        [$product, $size] = $this->createProductWithSize(stock: 2);
        $owner = $this->createAccount();
        $cartKey = $product->product_id.'_'.$size->size_id;

        $this->actingAs($owner)
            ->withSession([
                'cart' => [
                    $cartKey => [
                        'product_id' => $product->product_id,
                        'size_id' => $size->size_id,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyễn Thị B',
                'receiver_phone' => '0901234567',
                'email' => 'buyer@example.test',
                'shipping_address' => '12 Đường Láng, Hà Nội',
            ]);

        $order = Order::firstOrFail();
        $this->actingAs($this->createAccount())
            ->get(route('orders.show', $order))
            ->assertNotFound();
    }

    private function createProductWithSize(int $stock, int $discount = 0): array
    {
        $category = Category::create(['category_name' => 'Áo đấu']);
        $brand = Brand::create(['brand_name' => 'SEASAR']);
        $product = Product::create([
            'product_name' => 'Áo đấu thanh toán',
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
        static $accountNumber = 0;
        $accountNumber++;

        return Account::create([
            'username' => 'buyer'.$accountNumber,
            'full_name' => 'Người mua',
            'password' => Hash::make('password'),
            'email' => 'account'.$accountNumber.'@example.test',
            'phone' => '091234567'.($accountNumber % 10),
            'status' => true,
        ]);
    }
}
