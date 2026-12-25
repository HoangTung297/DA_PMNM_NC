<section class="products shell" id="shop">
    <div class="section-heading">
        <div><p class="eyebrow eyebrow-blue"><span></span> {{ $catalogKicker }}</p><h2>{{ $catalogTitle }} <em>{{ $catalogTitleAccent }}</em></h2></div>
        <div class="product-filter"><span>{{ $products->total() }} sản phẩm phù hợp</span></div>
    </div>
    @if ($errors->has('quantity') || $errors->has('size_id'))
        <p class="cart-notice cart-notice-error" role="alert">{{ $errors->first('quantity') ?: $errors->first('size_id') }}</p>
    @endif
    <nav class="category-list" aria-label="Lọc sản phẩm theo danh mục">
        <a class="{{ $selectedCategory === null ? 'active' : '' }}" href="{{ route($catalogRoute, request()->except(['category', 'page'])) }}#shop">Tất cả</a>
        <?php foreach ($categories as $category): ?>
            <a class="{{ (string) $selectedCategory === (string) $category->category_id ? 'active' : '' }}" href="{{ route($catalogRoute, array_merge(request()->except(['category', 'page']), ['category' => $category->category_id])) }}#shop">{{ $category->category_name }}</a>
        <?php endforeach; ?>
    </nav>
    @error('category') <p class="filter-error" role="alert">{{ $message }}</p> @enderror
    <form class="store-filter-form" method="GET" action="{{ route($catalogRoute) }}#shop">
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
            <a class="store-filter-reset" href="{{ route($catalogRoute) }}#shop">Xóa bộ lọc</a>
        </div>
    </form>
    <div class="product-grid">
        <?php if ($products->isEmpty()): ?>
            <div class="empty-products">
                <strong>Không tìm thấy sản phẩm phù hợp.</strong>
                <p>Hãy thử đổi từ khóa hoặc điều chỉnh bộ lọc.</p>
                <a href="{{ route($catalogRoute) }}#shop">Xóa bộ lọc</a>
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
