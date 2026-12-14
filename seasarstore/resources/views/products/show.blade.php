@extends('layouts.store')

@section('title', $product->product_name.' | SEASAR')

@section('content')
    @php
        $images = $product->productImages;
        $mainImage = $images->first();
        $totalStock = $product->sizeMappings->sum('stock_quantity');
        $discountedPrice = (float) $product->selling_price * (1 - (float) $product->discount / 100);
    @endphp

    <section class="product-detail shell">
        <nav class="product-breadcrumbs" aria-label="Đường dẫn">
            <a href="{{ route('seasarstore') }}">Cửa hàng</a>
            <span aria-hidden="true">/</span>
            @if ($product->category)
                <a href="{{ route('seasarstore', ['category' => $product->category_id]) }}#shop">{{ $product->category->category_name }}</a>
                <span aria-hidden="true">/</span>
            @endif
            <span aria-current="page">{{ $product->product_name }}</span>
        </nav>

        <div class="product-detail-layout">
            <div class="product-gallery" data-product-gallery>
                <div class="product-gallery-main">
                    <img
                        src="{{ $mainImage?->image_url ?: $product->image_url }}"
                        alt="{{ $product->product_name }}"
                        data-gallery-main
                    >
                    @if ($product->discount > 0)
                        <span class="product-gallery-discount">-{{ rtrim(rtrim(number_format((float) $product->discount, 2, '.', ''), '0'), '.') }}%</span>
                    @endif
                </div>
                @if ($images->count() > 1)
                    <div class="product-gallery-thumbnails" aria-label="Hình ảnh sản phẩm">
                        @foreach ($images as $index => $image)
                            <button
                                type="button"
                                class="product-gallery-thumbnail {{ $index === 0 ? 'is-active' : '' }}"
                                aria-label="Xem hình {{ $index + 1 }} của {{ $product->product_name }}"
                                aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                data-gallery-thumbnail
                                data-image-url="{{ $image->image_url }}"
                                data-image-alt="{{ $product->product_name }} - hình {{ $index + 1 }}"
                            >
                                <img src="{{ $image->image_url }}" alt="">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="product-detail-info">
                <p class="product-detail-eyebrow">
                    {{ $product->brand?->brand_name ?? 'SEASAR' }}
                    @if ($product->category) <span>·</span> {{ $product->category->category_name }} @endif
                </p>
                <h1>{{ $product->product_name }}</h1>

                <div class="product-detail-price">
                    <strong>{{ number_format($discountedPrice, 0, ',', '.') }}đ</strong>
                    @if ($product->discount > 0)
                        <del>{{ number_format((float) $product->selling_price, 0, ',', '.') }}đ</del>
                        <span>Tiết kiệm {{ number_format((float) $product->selling_price - $discountedPrice, 0, ',', '.') }}đ</span>
                    @endif
                </div>

                <div class="product-stock-summary {{ $totalStock > 0 ? 'is-in-stock' : 'is-out-of-stock' }}">
                    <span aria-hidden="true"></span>
                    @if ($totalStock > 0)
                        Còn hàng <strong>{{ number_format($totalStock) }}</strong>
                    @else
                        Tạm hết hàng
                    @endif
                </div>

                @if ($product->description)
                    <div class="product-detail-description">
                        <h2>Mô tả sản phẩm</h2>
                        <p>{{ $product->description }}</p>
                    </div>
                @endif

                <div class="product-detail-sizes">
                    <div class="product-detail-subheading">
                        <h2>Kích cỡ & tồn kho</h2>
                        <span>{{ $product->unit ?: 'Cái' }}</span>
                    </div>
                    @if ($product->sizeMappings->isNotEmpty())
                        <ul>
                            @foreach ($product->sizeMappings as $mapping)
                                <li class="{{ $mapping->stock_quantity > 0 ? 'size-in-stock' : 'size-out-of-stock' }}">
                                    <span>{{ $mapping->size?->size_name ?? 'Free' }}</span>
                                    <small>{{ $mapping->stock_quantity > 0 ? 'Còn '.$mapping->stock_quantity : 'Hết hàng' }}</small>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="product-no-sizes">Chưa có thông tin size hoặc tồn kho cho sản phẩm này.</p>
                    @endif
                </div>

                <form class="product-detail-cart" method="POST" action="{{ route('cart.store') }}" data-cart-form>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                    <label for="detail-size">Chọn kích cỡ</label>
                    <select id="detail-size" name="size_id" required data-stock-selector @disabled($product->sizeMappings->where('stock_quantity', '>', 0)->isEmpty())>
                        @forelse ($product->sizeMappings->where('stock_quantity', '>', 0) as $mapping)
                            <option value="{{ $mapping->size_id }}" data-stock="{{ $mapping->stock_quantity }}">
                                {{ $mapping->size?->size_name ?? 'Free' }} — còn {{ $mapping->stock_quantity }}
                            </option>
                        @empty
                            <option value="">Tạm hết hàng</option>
                        @endforelse
                    </select>
                    @error('size_id') <small class="filter-error" role="alert">{{ $message }}</small> @enderror
                    <div class="product-detail-cart-actions">
                        <div class="product-detail-quantity">
                            <label for="detail-quantity">Số lượng</label>
                            <input id="detail-quantity" type="number" name="quantity" value="1" min="1" max="{{ $product->sizeMappings->where('stock_quantity', '>', 0)->first()?->stock_quantity ?? 1 }}" required data-stock-quantity>
                        </div>
                        <button type="submit" @disabled($product->sizeMappings->where('stock_quantity', '>', 0)->isEmpty())>
                            Thêm vào giỏ hàng <span aria-hidden="true">→</span>
                        </button>
                    </div>
                    @error('quantity') <small class="filter-error" role="alert">{{ $message }}</small> @enderror
                </form>

                <dl class="product-specifications">
                    @if ($product->team)
                        <div><dt>Đội bóng</dt><dd>{{ $product->team->team_name }}</dd></div>
                    @endif
                    @if ($product->league)
                        <div><dt>Giải đấu</dt><dd>{{ $product->league->league_name }}</dd></div>
                    @endif
                    @if ($product->season)
                        <div><dt>Mùa giải</dt><dd>{{ $product->season }}</dd></div>
                    @endif
                    @if ($product->player_name)
                        <div><dt>Cầu thủ</dt><dd>{{ $product->player_name }}</dd></div>
                    @endif
                    @if ($product->kit_type)
                        <div><dt>Loại áo</dt><dd>{{ $product->kit_type }}</dd></div>
                    @endif
                    @if ($product->version)
                        <div><dt>Phiên bản</dt><dd>{{ $product->version }}</dd></div>
                    @endif
                    @if ($product->target_group)
                        <div><dt>Đối tượng</dt><dd>{{ $product->target_group }}</dd></div>
                    @endif
                    <div><dt>Đơn vị</dt><dd>{{ $product->unit ?: 'Cái' }}</dd></div>
                </dl>

                <a class="product-detail-back" href="{{ route('seasarstore', request()->query()) }}#shop">← Tiếp tục xem sản phẩm</a>
            </div>
        </div>
    </section>

    @if ($relatedProducts->isNotEmpty())
        <section class="related-products shell">
            <div class="section-heading">
                <div><p class="eyebrow eyebrow-blue"><span></span> Có thể bạn cũng thích</p><h2>Sản phẩm <em>liên quan.</em></h2></div>
            </div>
            <div class="product-grid">
                @foreach ($relatedProducts as $relatedProduct)
                    @php
                        $relatedPrice = (float) $relatedProduct->selling_price * (1 - (float) $relatedProduct->discount / 100);
                        $relatedAvailableSizes = $relatedProduct->sizeMappings->filter(fn ($mapping) => $mapping->stock_quantity > 0);
                    @endphp
                    <article class="product-card">
                        <a class="product-image" href="{{ route('products.show', ['product' => $relatedProduct->product_id, ...request()->query()]) }}">
                            <img src="{{ $relatedProduct->image_url }}" alt="{{ $relatedProduct->product_name }}">
                        </a>
                        <div class="product-info">
                            <div>
                                <h3><a href="{{ route('products.show', ['product' => $relatedProduct->product_id, ...request()->query()]) }}">{{ $relatedProduct->product_name }}</a></h3>
                                <p>{{ $relatedProduct->brand?->brand_name ?? 'Thương hiệu' }}</p>
                            </div>
                            <div class="product-card-prices">
                                <strong>{{ number_format($relatedPrice, 0, ',', '.') }}<span>đ</span></strong>
                                @if ($relatedProduct->discount > 0)
                                    <del>{{ number_format((float) $relatedProduct->selling_price, 0, ',', '.') }}đ</del>
                                    <small>-{{ rtrim(rtrim(number_format((float) $relatedProduct->discount, 2, '.', ''), '0'), '.') }}%</small>
                                @endif
                            </div>
                        </div>
                        <form class="product-card-cart" method="POST" action="{{ route('cart.store') }}" data-cart-form>
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $relatedProduct->product_id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" @disabled($relatedAvailableSizes->isEmpty())>Thêm vào giỏ <span aria-hidden="true">+</span></button>
                        </form>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
