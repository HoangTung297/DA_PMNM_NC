@extends('layouts.store')

@section('title', 'SEASAR | Football Supply')

@section('content')
    <?php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
    /** @var \Illuminate\Pagination\LengthAwarePaginator $products */
    ?>
    <section class="hero shell">
        <div class="hero-copy">
            <p class="eyebrow"><span></span> Bộ sưu tập bóng đá 2026</p>
            <h1>Chơi với<br><em>cảm hứng</em></h1>
            <p class="hero-description">Áo đấu, giày và phụ kiện được chọn cho những buổi tập dài, những trận đấu căng và mọi khoảnh khắc ở giữa.</p>
            <a class="button button-light" href="#shop">Khám phá sản phẩm <span>↗</span></a>
        </div>
        <div class="hero-art" aria-label="Trận đấu bóng đá">
            <div class="hero-rings"></div>
            <div class="hero-stats"><strong>90</strong><span>MINUTES<br>OF FOOTBALL</span></div>
            <img src="https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1100&q=85" alt="Trận đấu bóng đá trên sân cỏ">
            <span class="hero-label">EST. 2026 / HN - SG</span>
        </div>
    </section>

    <section class="category-strip" id="categories">
        <div class="shell section-heading">
            <div><p class="eyebrow eyebrow-blue"><span></span> Chọn vị trí của bạn</p><h2>Đồ cho mọi <em>nhịp chơi</em></h2></div>
            <a class="text-link" href="{{ route('products.index') }}">Xem tất cả <span>↗</span></a>
        </div>
        <div class="shell category-grid">
            <?php $categoryStyles = ['category-dark', 'category-sand', 'category-blue']; ?>
            <?php $categoryIndex = 0; ?>
            <?php foreach ($categories->take(3) as $category): ?>
                <a class="category-card {{ $categoryStyles[$categoryIndex % count($categoryStyles)] }}" href="{{ route('products.index', ['category' => $category->category_id]) }}#shop">
                    <span>{{ str_pad((string) ($categoryIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ $category->category_name }}</h3>
                    <b>Khám phá <i>↗</i></b>
                </a>
                <?php $categoryIndex++; ?>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="products shell" id="shop">
        <div class="section-heading">
            <div><p class="eyebrow eyebrow-blue"><span></span> The starting five</p><h2>Được chọn cho <em>trận tới</em></h2></div>
            <div class="product-filter"><span>{{ $products->total() }} sản phẩm phù hợp</span></div>
        </div>
        @if ($errors->has('quantity') || $errors->has('size_id'))
            <p class="cart-notice cart-notice-error" role="alert">{{ $errors->first('quantity') ?: $errors->first('size_id') }}</p>
        @endif
        <nav class="category-list" aria-label="Lọc sản phẩm theo danh mục">
            <a class="{{ $selectedCategory === null ? 'active' : '' }}" href="{{ route('seasarstore', request()->except(['category', 'page'])) }}#shop">Tất cả</a>
            <?php foreach ($categories as $category): ?>
                <a class="{{ (string) $selectedCategory === (string) $category->category_id ? 'active' : '' }}" href="{{ route('seasarstore', array_merge(request()->except(['category', 'page']), ['category' => $category->category_id])) }}#shop">{{ $category->category_name }}</a>
            <?php endforeach; ?>
        </nav>
        @error('category') <p class="filter-error" role="alert">{{ $message }}</p> @enderror
        <form class="store-filter-form" method="GET" action="{{ route('seasarstore') }}#shop">
            @if (! empty($filters['search']))
                <input type="hidden" name="search" value="{{ $filters['search'] }}">
            @endif
            @if ($selectedCategory)
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif
            <div class="store-filter-field">
                <label for="product-brand">Thương hiệu</label>
                <select id="product-brand" name="brand">
                    <option value="">Tất cả thương hiệu</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->brand_id }}" @selected((string) ($filters['brand'] ?? '') === (string) $brand->brand_id)>{{ $brand->brand_name }}</option>
                    @endforeach
                </select>
                @error('brand') <small class="filter-error">{{ $message }}</small> @enderror
            </div>
            <div class="store-filter-field">
                <label for="min-price">Giá từ</label>
                <input id="min-price" type="number" name="min_price" min="0" step="1000" value="{{ $filters['min_price'] ?? '' }}" placeholder="0đ">
                @error('min_price') <small class="filter-error">{{ $message }}</small> @enderror
            </div>
            <div class="store-filter-field">
                <label for="max-price">Đến</label>
                <input id="max-price" type="number" name="max_price" min="0" step="1000" value="{{ $filters['max_price'] ?? '' }}" placeholder="Không giới hạn">
                @error('max_price') <small class="filter-error">{{ $message }}</small> @enderror
            </div>
            <div class="store-filter-field">
                <label for="product-sort">Sắp xếp</label>
                <select id="product-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Mới nhất</option>
                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá tăng dần</option>
                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá giảm dần</option>
                    <option value="name_asc" @selected(($filters['sort'] ?? '') === 'name_asc')>Tên A–Z</option>
                </select>
                @error('sort') <small class="filter-error">{{ $message }}</small> @enderror
            </div>
            <div class="store-filter-actions">
                <button class="store-filter-submit" type="submit">Lọc sản phẩm <span aria-hidden="true">→</span></button>
                <a class="store-filter-reset" href="{{ route('seasarstore') }}#shop">Xóa bộ lọc</a>
            </div>
        </form>
        <div class="product-grid">
            <?php if ($products->isEmpty()): ?>
                <div class="empty-products">
                    <strong>Không tìm thấy sản phẩm phù hợp.</strong>
                    <p>Hãy thử đổi từ khóa hoặc điều chỉnh bộ lọc.</p>
                    <a href="{{ route('seasarstore') }}#shop">Xóa bộ lọc</a>
                </div>
            <?php else: ?>
            <?php foreach ($products as $product): ?>
                <?php
                    $totalStock = $product->sizeMappings->sum('stock_quantity');
                    $sizes = $product->sizeMappings->pluck('size.size_name')->filter()->unique()->implode(', ');
                    $cardPrice = (float) $product->selling_price * (1 - (float) $product->discount / 100);
                    $availableSizes = $product->sizeMappings->filter(fn ($mapping) => $mapping->stock_quantity > 0);
                ?>
                <article class="product-card">
                    <a class="product-image" href="{{ route('products.show', ['product' => $product->product_id, ...request()->query()]) }}" aria-label="Xem chi tiết {{ $product->product_name }}">
                        <span class="product-tag">{{ $totalStock > 0 ? 'Còn hàng' : 'Hết hàng' }}</span>
                        <img src="{{ $product->image_url }}" alt="{{ $product->product_name }}">
                    </a>
                    <div class="product-info">
                        <div>
                            <h3><a href="{{ route('products.show', ['product' => $product->product_id, ...request()->query()]) }}">{{ $product->product_name }}</a></h3>
                            <p>{{ $product->brand?->brand_name ?? 'Thương hiệu' }} · {{ $product->category?->category_name ?? 'Sản phẩm' }}</p>
                            <small>{{ $product->team?->team_name ?? 'Đội bóng' }} · Size {{ $sizes ?: 'Free' }}</small>
                        </div>
                        <div class="product-card-prices">
                            <strong>{{ number_format($cardPrice, 0, ',', '.') }}<span>đ</span></strong>
                            @if ($product->discount > 0)
                                <del>{{ number_format((float) $product->selling_price, 0, ',', '.') }}đ</del>
                                <small>-{{ rtrim(rtrim(number_format((float) $product->discount, 2, '.', ''), '0'), '.') }}%</small>
                            @endif
                        </div>
                    </div>
                    <form class="product-card-cart product-card-cart-inline" method="POST" action="{{ route('cart.store') }}" data-cart-form>
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                        <label class="sr-only" for="card-size-{{ $product->product_id }}">Kích cỡ</label>
                        <select
                            id="card-size-{{ $product->product_id }}"
                            name="size_id"
                            required
                            data-stock-selector
                            @disabled($availableSizes->isEmpty())
                        >
                            @forelse ($availableSizes as $mapping)
                                <option value="{{ $mapping->size_id }}" data-stock="{{ $mapping->stock_quantity }}">
                                    {{ $mapping->size?->size_name ?? 'Free' }} (còn {{ $mapping->stock_quantity }})
                                </option>
                            @empty
                                <option value="">Hết hàng</option>
                            @endforelse
                        </select>
                        <label class="sr-only" for="card-quantity-{{ $product->product_id }}">Số lượng</label>
                        <input
                            id="card-quantity-{{ $product->product_id }}"
                            type="number"
                            name="quantity"
                            min="1"
                            max="{{ max(1, $availableSizes->first()?->stock_quantity ?? 1) }}"
                            value="1"
                            required
                            data-stock-quantity
                            @disabled($availableSizes->isEmpty())
                        >
                        <button type="submit" @disabled($availableSizes->isEmpty())>Thêm vào giỏ <span aria-hidden="true">+</span></button>
                    </form>
                </article>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if ($products->hasPages()): ?>
            <nav class="pagination" aria-label="Phân trang sản phẩm">
                <?php if ($products->onFirstPage()): ?> <span class="disabled">← Trước</span> <?php else: ?> <a href="{{ $products->previousPageUrl() }}">← Trước</a> <?php endif; ?>
                <div class="pagination-pages">
                    <?php foreach ($products->getUrlRange(1, $products->lastPage()) as $page => $url): ?>
                        <?php if ($page === $products->currentPage()): ?>
                            <span class="current" aria-current="page">{{ $page }}</span>
                        <?php else: ?>
                            <a href="{{ $url }}" aria-label="Đến trang {{ $page }}">{{ $page }}</a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php if ($products->hasMorePages()): ?> <a href="{{ $products->nextPageUrl() }}">Sau →</a> <?php else: ?> <span class="disabled">Sau →</span> <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>

    <section class="story shell" id="story">
        <div class="story-image"><img src="https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1200&q=85" alt="Sân bóng đá ngoài trời"></div>
        <div class="story-copy"><p class="eyebrow"><span></span> Không chỉ là một môn thể thao</p><h2>Trên sân<br><em>Trong đời</em></h2><p>SEASAR sinh ra từ những sân bóng quen thuộc và tinh thần luôn muốn tiến thêm một bước. Chúng tôi chọn những món đồ giúp bạn thoải mái chơi theo cách của mình.</p><a class="button button-dark" href="#about">Câu chuyện SEASAR <span>↗</span></a></div>
    </section>
@endsection
