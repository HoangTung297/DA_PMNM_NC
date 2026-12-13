<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\League;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['category', 'brand', 'mainImage', 'sizeMappings'])
            ->withSum(['sizeMappings as total_stock' => fn ($query) => $query->where('is_active', true)], 'stock_quantity')
            ->when($request->input('search'), function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('product_name', 'like', "%{$search}%")
                        ->orWhereHas('brand', fn ($brandQuery) => $brandQuery->where('brand_name', 'like', "%{$search}%"))
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('category_name', 'like', "%{$search}%"));
                });
            })
            ->latest('product_id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        return view('admin.products.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $uploadedImageUrl = $this->storeUploadedImage($validated['image'] ?? null);
        $imageUrl = $uploadedImageUrl ?? ($validated['image_url'] ?? null);
        $stocks = $validated['stock'] ?? [];
        unset($validated['image'], $validated['image_url'], $validated['stock']);

        try {
            DB::transaction(function () use ($validated, $imageUrl, $stocks): void {
                $product = Product::create($validated);
                $this->syncMainImage($product, $imageUrl);
                $this->syncStock($product, $stocks);
            });
        } catch (Throwable $exception) {
            if ($uploadedImageUrl) {
                Storage::disk('public')->delete($uploadedImageUrl);
            }

            throw $exception;
        }

        return to_route('admin.products.index')->with('success', 'Đã thêm sản phẩm.');
    }

    public function edit(Product $product): View
    {
        $product->load(['mainImage', 'sizeMappings']);

        return view('admin.products.edit', array_merge($this->formOptions(), compact('product')));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validated($request);
        $oldImageUrl = $product->mainImage()->value('image_url');
        $uploadedImageUrl = $this->storeUploadedImage($validated['image'] ?? null);
        $imageUrl = $uploadedImageUrl ?? ($validated['image_url'] ?? null);
        $stocks = $validated['stock'] ?? [];
        unset($validated['image'], $validated['image_url'], $validated['stock']);

        try {
            DB::transaction(function () use ($product, $validated, $imageUrl, $stocks): void {
                $product->update($validated);
                $this->syncMainImage($product, $imageUrl);
                $this->syncStock($product, $stocks);
            });
        } catch (Throwable $exception) {
            if ($uploadedImageUrl) {
                Storage::disk('public')->delete($uploadedImageUrl);
            }

            throw $exception;
        }

        if ($oldImageUrl && $oldImageUrl !== $imageUrl) {
            $this->deleteStoredImage($oldImageUrl);
        }

        return to_route('admin.products.index')->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (OrderDetail::where('product_id', $product->product_id)->exists()) {
            return back()->with('error', 'Không thể xóa sản phẩm đã xuất hiện trong đơn hàng. Hãy chuyển trạng thái sang Ngừng bán.');
        }

        $imageUrls = $product->productImages()->pluck('image_url');
        $product->delete();

        foreach ($imageUrls as $imageUrl) {
            $this->deleteStoredImage($imageUrl);
        }

        return to_route('admin.products.index')->with('success', 'Đã xóa sản phẩm.');
    }

    private function formOptions(): array
    {
        return [
            'categories' => Category::query()->orderBy('category_name')->get(),
            'brands' => Brand::query()->orderBy('brand_name')->get(),
            'leagues' => League::query()->orderBy('league_name')->get(),
            'sizes' => ProductSize::query()->orderBy('size_type')->orderBy('size_name')->get(),
            'teams' => Team::query()->orderBy('team_name')->get(),
            'product' => null,
        ];
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'integer', 'exists:categories,category_id'],
            'brand_id' => ['required', 'integer', 'exists:brands,brand_id'],
            'league_id' => ['nullable', 'integer', 'exists:leagues,league_id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,team_id'],
            'unit' => ['required', 'string', 'max:20'],
            'import_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'discount' => ['required', 'numeric', 'between:0,100'],
            'season' => ['nullable', 'string', 'max:20'],
            'player_name' => ['nullable', 'string', 'max:100'],
            'kit_type' => ['nullable', 'string', 'max:20'],
            'version' => ['nullable', 'string', 'max:20'],
            'target_group' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'string', 'in:Active,Inactive'],
            'stock' => ['nullable', 'array'],
            'stock.*' => ['nullable', 'integer', 'min:0'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $category = Category::query()->findOrFail($validated['category_id']);
        $sizeIds = array_keys($validated['stock'] ?? []);
        $hasIncompatibleSize = ProductSize::query()
            ->whereIn('size_id', $sizeIds)
            ->whereNotIn('size_type', $category->sizeTypes())
            ->exists();

        if ($hasIncompatibleSize) {
            throw ValidationException::withMessages([
                'stock' => 'Vui lòng nhập tồn kho theo kích thước phù hợp với danh mục đã chọn.',
            ]);
        }

        return $validated;
    }

    private function storeUploadedImage(?UploadedFile $image): ?string
    {
        return $image?->store('products', 'public');
    }

    private function syncMainImage(Product $product, ?string $imageUrl): void
    {
        $mainImage = ProductImage::query()
            ->where('product_id', $product->product_id)
            ->where('is_main', true)
            ->first();

        if (! $imageUrl) {
            $mainImage?->delete();

            return;
        }

        if ($mainImage) {
            $mainImage->update(['image_url' => $imageUrl]);

            return;
        }

        ProductImage::create([
            'product_id' => $product->product_id,
            'image_url' => $imageUrl,
            'is_main' => true,
        ]);
    }

    private function syncStock(Product $product, array $stocks): void
    {
        $validSizeIds = ProductSize::query()
            ->whereIn('size_id', array_keys($stocks))
            ->pluck('size_id')
            ->map(fn ($sizeId) => (int) $sizeId)
            ->all();
        $validSizeIds = array_fill_keys($validSizeIds, true);
        $existingMappings = $product->sizeMappings()->lockForUpdate()->get()->keyBy('size_id');

        foreach ($validSizeIds as $sizeId) {
            $quantity = (int) ($stocks[$sizeId] ?? $stocks[(string) $sizeId] ?? 0);
            $mapping = $existingMappings->get($sizeId);

            if ($mapping) {
                ProductSizeMapping::query()
                    ->where('product_id', $product->product_id)
                    ->where('size_id', $sizeId)
                    ->update([
                        'stock_quantity' => $quantity,
                        'is_active' => $quantity > 0,
                    ]);
            } elseif ($quantity > 0) {
                $product->sizeMappings()->create([
                    'size_id' => $sizeId,
                    'stock_quantity' => $quantity,
                    'is_active' => true,
                ]);
            }
        }

        foreach ($existingMappings as $sizeId => $mapping) {
            if (! isset($validSizeIds[(int) $sizeId])) {
                ProductSizeMapping::query()
                    ->where('product_id', $product->product_id)
                    ->where('size_id', $sizeId)
                    ->update([
                        'stock_quantity' => 0,
                        'is_active' => false,
                    ]);
            }
        }
    }

    private function deleteStoredImage(?string $imageUrl): void
    {
        if ($imageUrl && $this->isStoredImage($imageUrl)) {
            Storage::disk('public')->delete($imageUrl);
        }
    }

    private function isStoredImage(string $imageUrl): bool
    {
        return ! Str::startsWith($imageUrl, ['http://', 'https://', '/']);
    }
}
