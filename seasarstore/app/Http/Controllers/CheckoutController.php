<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductSizeMapping;
use App\Models\SystemSetting;
use App\Services\OrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);

        if ($cart === []) {
            return to_route('cart.index')->with('error', 'Giỏ hàng đang trống.');
        }

        $items = $this->getAvailableItems($cart);
        if ($items->count() !== count($cart)) {
            return to_route('cart.index')->with('error', 'Vui lòng kiểm tra lại sản phẩm và tồn kho trong giỏ hàng.');
        }

        /** @var Account $account */
        $account = $request->user();
        $customer = $account->customer;
        $subtotal = $items->sum('subtotal');
        $shippingFee = (float) (SystemSetting::query()->orderBy('setting_id')->value('shipping_fee') ?? 0);
        $total = $subtotal + $shippingFee;

        return view('checkout.create', compact(
            'account',
            'customer',
            'items',
            'subtotal',
            'shippingFee',
            'total',
        ));
    }

    public function history(Request $request): View
    {
        $orders = $request->user()->orders()
            ->withCount('details')
            ->latest('order_id')
            ->paginate(10);
        $statusLabels = Order::STATUSES;

        return view('account.orders.index', compact('orders', 'statusLabels'));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Account $account */
        $account = $request->user();
        $customer = $account->customer;
        $uniqueEmail = Rule::unique('customers', 'email');
        $uniquePhone = Rule::unique('customers', 'phone');
        if ($customer) {
            $uniqueEmail->ignore($customer->customer_id, 'customer_id');
            $uniquePhone->ignore($customer->customer_id, 'customer_id');
        }

        $validated = $request->validate([
            'receiver_name' => ['required', 'string', 'max:100'],
            'receiver_phone' => ['required', 'string', 'max:15', 'regex:/^\+?[0-9\s().-]{7,15}$/', $uniquePhone],
            'email' => ['required', 'email', 'max:100', $uniqueEmail],
            'shipping_address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'receiver_name.required' => 'Vui lòng nhập tên người nhận.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'receiver_phone.regex' => 'Số điện thoại không đúng định dạng.',
            'receiver_phone.unique' => 'Số điện thoại này đã được sử dụng cho khách hàng khác.',
            'email.required' => 'Vui lòng nhập email liên hệ.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng cho khách hàng khác.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
        ]);

        $cart = $request->session()->get('cart', []);
        if ($cart === []) {
            return to_route('cart.index')->with('error', 'Giỏ hàng đang trống.');
        }

        $order = DB::transaction(function () use ($account, $customer, $validated, $cart): Order {
            $items = $this->getAvailableItems($cart, lockStock: true);
            if ($items->count() !== count($cart)) {
                throw ValidationException::withMessages([
                    'cart' => 'Một hoặc nhiều sản phẩm đã hết hàng hoặc không còn đủ số lượng. Vui lòng kiểm tra lại giỏ hàng.',
                ]);
            }

            $customer ??= new Customer([
                'account_id' => $account->account_id,
                'password' => Hash::make(Str::random(40)),
                'status' => true,
            ]);
            $customer->fill([
                'full_name' => $validated['receiver_name'],
                'address' => $validated['shipping_address'],
                'phone' => $validated['receiver_phone'],
                'email' => $validated['email'],
            ]);
            $customer->save();

            $subtotal = $items->sum('subtotal');
            $discountAmount = $items->sum('discount_amount');
            $shippingFee = (float) (SystemSetting::query()->orderBy('setting_id')->value('shipping_fee') ?? 0);
            $order = Order::create([
                'customer_id' => $customer->customer_id,
                'status' => 'Pending',
                'receiver_name' => $validated['receiver_name'],
                'receiver_phone' => $validated['receiver_phone'],
                'shipping_address' => $validated['shipping_address'],
                'payment_method' => 'COD',
                'note' => $validated['note'] ?? null,
                'shipping_fee' => $shippingFee,
                'discount_amount' => $discountAmount,
                'total_price' => $subtotal + $shippingFee,
            ]);
            OrderStatusHistory::create([
                'order_id' => $order->order_id,
                'status' => $order->status,
                'note' => 'Đơn hàng đã được tạo.',
            ]);

            foreach ($items as $item) {
                OrderDetail::create([
                    'order_id' => $order->order_id,
                    'product_id' => $item['product']->product_id,
                    'size_id' => $item['size_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => $item['discount'],
                    'subtotal' => $item['subtotal'],
                ]);

                ProductSizeMapping::query()
                    ->where('product_id', $item['product']->product_id)
                    ->where('size_id', $item['size_id'])
                    ->decrement('stock_quantity', $item['quantity']);
            }

            return $order;
        });

        $request->session()->forget('cart');

        return to_route('orders.show', $order)->with('success', 'Đặt hàng thành công. Bạn sẽ thanh toán khi nhận hàng.');
    }

    public function show(Request $request, Order $order): View
    {
        $order->load(['customer', 'details.product', 'details.size']);

        abort_unless(
            (int) $order->customer?->account_id === (int) $request->user()->account_id,
            404,
        );

        $order->load('statusHistory');
        $statusLabels = Order::STATUSES;
        $trackingStatuses = array_keys(Order::STATUSES);

        return view('checkout.show', compact('order', 'statusLabels', 'trackingStatuses'));
    }

    public function cancel(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        abort_unless(
            (int) $order->customer?->account_id === (int) $request->user()->account_id,
            404,
        );

        $workflow->transition(
            $order,
            'Cancelled',
            $request->user(),
            'Đơn hàng được khách hàng hủy.',
            customerInitiated: true,
        );

        return to_route('orders.show', $order)
            ->with('success', 'Đơn hàng đã được hủy và tồn kho đã được cập nhật.');
    }

    /**
     * @param  array<string, array{product_id: int, size_id: int, quantity: int}>  $cart
     * @return Collection<int, array{product: Product, size_id: int, size_name: string, quantity: int, unit_price: float, discount: float, subtotal: float, discount_amount: float}>
     */
    private function getAvailableItems(array $cart, bool $lockStock = false): Collection
    {
        return collect($cart)->map(function (array $item) use ($lockStock): ?array {
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if (! $quantity || $quantity < 1) {
                return null;
            }

            $mappingQuery = ProductSizeMapping::query()
                ->with('size')
                ->where('product_id', $item['product_id'] ?? 0)
                ->where('size_id', $item['size_id'] ?? 0)
                ->where('is_active', true)
                ->where('stock_quantity', '>=', $quantity);
            if ($lockStock) {
                $mappingQuery->lockForUpdate();
            }

            $mapping = $mappingQuery->first();
            if (! $mapping) {
                return null;
            }

            $productQuery = Product::query()
                ->where('product_id', $mapping->product_id)
                ->where('status', 'Active');
            if ($lockStock) {
                $productQuery->lockForUpdate();
            }

            $product = $productQuery->first();
            if (! $product) {
                return null;
            }

            $unitPrice = (float) $product->selling_price;
            $discount = (float) $product->discount;
            $lineTotal = round($unitPrice * $quantity * (1 - $discount / 100), 2);

            return [
                'product' => $product,
                'size_id' => (int) $mapping->size_id,
                'size_name' => $mapping->size?->size_name ?? 'Free',
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount' => $discount,
                'subtotal' => $lineTotal,
                'discount_amount' => round($unitPrice * $quantity - $lineTotal, 2),
            ];
        })->filter()->values();
    }
}
