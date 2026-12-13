<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        return $this->catalogView($request, 'welcome', 8);
    }

    public function catalog(Request $request): View
    {
        return $this->catalogView($request, 'products.index', 12);
    }

    private function catalogView(Request $request, string $view, int $perPage): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'integer', 'exists:categories,category_id'],
            'brand' => ['nullable', 'integer', 'exists:brands,brand_id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,name_asc'],
        ]);

        $selectedCategory = $filters['category'] ?? null;

        $productQuery = Product::query()
            ->where('status', 'Active')
            ->with([
                'category',
                'brand',
                'mainImage',
                'sizeMappings' => fn ($query) => $query->where('is_active', true)->with('size'),
            ])
            ->when($selectedCategory, function ($query, $selectedCategory): void {
                $query->where('category_id', (int) $selectedCategory);
            })
            ->when($filters['brand'] ?? null, function ($query, $brandId): void {
                $query->where('brand_id', (int) $brandId);
            })
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $searchTerms = preg_split('/\s+/u', Str::ascii(mb_strtolower(trim($search)))) ?: [];

                $query->where(function ($query) use ($searchTerms): void {
                    foreach ($searchTerms as $searchTerm) {
                        if ($searchTerm !== '') {
                            $query->where('searchable_text', 'like', "%{$searchTerm}%");
                        }
                    }
                });
            })
            ->when(isset($filters['min_price']), fn ($query) => $query->where('selling_price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($query) => $query->where('selling_price', '<=', $filters['max_price']));

        match ($filters['sort'] ?? 'latest') {
            'price_asc' => $productQuery->orderBy('selling_price')->orderByDesc('product_id'),
            'price_desc' => $productQuery->orderByDesc('selling_price')->orderByDesc('product_id'),
            'name_asc' => $productQuery->orderBy('product_name')->orderByDesc('product_id'),
            default => $productQuery->latest('product_id'),
        };

        $products = $productQuery
            ->paginate($perPage)
            ->withQueryString()
            ->fragment('shop');

        $categories = Category::query()
            ->select(['category_id', 'category_name'])
            ->orderBy('category_name')
            ->get();

        $brands = Brand::query()
            ->whereHas('products', fn ($query) => $query->where('status', 'Active'))
            ->orderBy('brand_name')
            ->get(['brand_id', 'brand_name']);

        return view($view, compact('products', 'categories', 'brands', 'filters', 'selectedCategory'));
    }

    public function show(Product $product): View
    {
        abort_unless($product->status === 'Active', 404);

        $product->load([
            'category',
            'brand',
            'league',
            'team',
            'productImages' => fn ($query) => $query->orderByDesc('is_main')->orderBy('image_id'),
            'sizeMappings' => fn ($query) => $query->where('is_active', true)->with('size'),
        ]);

        $relatedProducts = Product::query()
            ->where('status', 'Active')
            ->where('category_id', $product->category_id)
            ->where('product_id', '!=', $product->product_id)
            ->with([
                'brand',
                'mainImage',
                'sizeMappings' => fn ($query) => $query->where('is_active', true)->with('size'),
            ])
            ->latest('product_id')
            ->limit(4)
            ->get();

        return view('products.show', compact('product', 'relatedProducts'));
    }
}