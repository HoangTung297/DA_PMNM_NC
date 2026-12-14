<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $productIds = collect($cart)->pluck('product_id')->unique();
        $products = Product::query()
            ->whereIn('product_id', $productIds)
            ->with(['category', 'brand', 'mainImage'])
            ->get()
            ->keyBy('product_id');

        $sizes = ProductSize::query()
            ->whereIn('size_id', collect($cart)->pluck('size_id')->unique())
            ->get()
            ->keyBy('size_id');

        $mappings = ProductSizeMapping::query()
            ->whereIn('product_id', $productIds)
            ->with('size')
            ->get()
            ->keyBy(fn (ProductSizeMapping $mapping): string => $mapping->product_id.'_'.$mapping->size_id);

        $items = collect($cart)->map(function (array $item, string $key) use ($products, $sizes, $mappings): array {
            $product = $products->get($item['product_id']);
            $size = $sizes->get($item['size_id']);
            $mapping = $mappings->get($item['product_id'].'_'.$item['size_id']);
            $availableSizes = $mappings
                ->filter(fn (ProductSizeMapping $candidate): bool => (int) $candidate->product_id === (int) $item['product_id']
                    && $candidate->is_active
                    && $candidate->stock_quantity > 0)
                ->values();
            $isAvailable = $product
                && $product->status === 'Active'
                && $mapping
                && $mapping->is_active
                && $mapping->stock_quantity > 0;
            $unitPrice = $product
                ? (float) $product->selling_price * (1 - (float) $product->discount / 100)
                : 0;

            return [
                'key' => $key,
                'product' => $product,
                'size' => $size,
                'available_sizes' => $availableSizes,
                'selected_size_id' => $availableSizes->contains('size_id', $item['size_id'])
                    ? (int) $item['size_id']
                    : $availableSizes->first()?->size_id,
                'quantity' => (int) $item['quantity'],
                'stock' => $isAvailable ? $mapping->stock_quantity : 0,
                'is_available' => (bool) $isAvailable,
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice * (int) $item['quantity'],
            ];
        });

        $availableItems = $items->filter(
            fn (array $item): bool => $item['is_available'] && $item['quantity'] <= $item['stock']
        );
        $total = $availableItems->sum('subtotal');
        $canCheckout = $items->isNotEmpty() && $availableItems->count() === $items->count();

        return view('cart.index', compact('items', 'total', 'availableItems', 'canCheckout'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,product_id'],
            'size_id' => ['nullable', 'integer', 'exists:product_sizes,size_id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::query()
            ->where('product_id', $validated['product_id'])
            ->where('status', 'Active')
            ->firstOrFail();

        $mappingQuery = ProductSizeMapping::query()
            ->where('product_id', $product->product_id)
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0);
        $mapping = isset($validated['size_id'])
            ? $mappingQuery->where('size_id', $validated['size_id'])->first()
            : $mappingQuery->orderBy('size_id')->first();

        if (! $mapping) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Kích cỡ này hiện đã hết hàng.',
                ], 422);
            }

            return back()->withErrors(['size_id' => 'Kích cỡ này hiện đã hết hàng.'])->withInput();
        }

        $cart = $request->session()->get('cart', []);
        $key = $product->product_id.'_'.$mapping->size_id;
        $newQuantity = ($cart[$key]['quantity'] ?? 0) + $validated['quantity'];

        if ($newQuantity > $mapping->stock_quantity) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Số lượng trong giỏ vượt quá tồn kho của kích cỡ đã chọn.',
                ], 422);
            }

            return back()->withErrors([
                'quantity' => 'Số lượng trong giỏ vượt quá tồn kho của kích cỡ đã chọn.',
            ])->withInput();
        }

        $cart[$key] = [
            'product_id' => $product->product_id,
            'size_id' => (int) $mapping->size_id,
            'quantity' => $newQuantity,
        ];
        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
                'cart_count' => collect($cart)->sum('quantity'),
            ]);
        }

        return back()->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'size_id' => ['required', 'integer', 'exists:product_sizes,size_id'],
        ]);

        $cart = $request->session()->get('cart', []);

        if (! isset($cart[$key])) {
            return to_route('cart.index')->with('error', 'Sản phẩm không còn trong giỏ hàng.');
        }

        $item = $cart[$key];
        $mapping = ProductSizeMapping::query()
            ->where('product_id', $item['product_id'])
            ->where('size_id', $validated['size_id'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereHas('product', fn ($query) => $query->where('status', 'Active'))
            ->first();

        if (! $mapping) {
            return back()->withErrors([
                'size_id' => 'Kích cỡ đã chọn hiện không còn hàng.',
            ]);
        }

        $targetKey = $item['product_id'].'_'.$mapping->size_id;
        $quantityInTargetSize = $targetKey === $key
            ? 0
            : (int) ($cart[$targetKey]['quantity'] ?? 0);
        $newQuantity = $quantityInTargetSize + $validated['quantity'];

        if ($newQuantity > $mapping->stock_quantity) {
            return back()->withErrors([
                'quantity' => 'Số lượng yêu cầu vượt quá tồn kho hiện tại.',
            ]);
        }

        if ($targetKey !== $key) {
            unset($cart[$key]);
        }

        $cart[$targetKey] = [
            'product_id' => $item['product_id'],
            'size_id' => (int) $mapping->size_id,
            'quantity' => $newQuantity,
        ];
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', 'Đã cập nhật kích cỡ và số lượng.');
    }

    public function destroy(Request $request, string $key): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);

        if (! isset($cart[$key])) {
            return to_route('cart.index')->with('error', 'Sản phẩm không còn trong giỏ hàng.');
        }

        unset($cart[$key]);
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }
}
