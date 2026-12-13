@extends('layouts.store')

@section('title', 'Giỏ hàng | SEASAR')

@section('content')
    <section class="cart-page shell">
        <div class="cart-page-heading">
            <div>
                <p class="eyebrow eyebrow-blue"><span></span> YOUR SELECTION</p>
                <h1>Giỏ hàng</h1>
            </div>
            <a href="{{ route('seasarstore') }}#shop">← Tiếp tục mua sắm</a>
        </div>

        @if ($items->isEmpty())
            <div class="cart-empty">
                <span aria-hidden="true">🛒</span>
                <h2>Giỏ hàng đang trống</h2>
                <p>Thêm sản phẩm yêu thích từ cửa hàng để bắt đầu.</p>
                <a class="cart-primary-button" href="{{ route('seasarstore') }}#shop">Khám phá sản phẩm</a>
            </div>
        @else
            <div class="cart-layout">
                <div class="cart-items">
                    @foreach ($items as $item)
                        <article class="cart-item">
                            @if ($item['product'])
                                <a class="cart-item-image" href="{{ route('products.show', $item['product']) }}">
                                    <img src="{{ $item['product']->image_url }}" alt="{{ $item['product']->product_name }}">
                                </a>
                            @else
                                <div class="cart-item-image"></div>
                            @endif
                            <div class="cart-item-details">
                                <div class="cart-item-heading">
                                    <div>
                                        <p>{{ $item['product']?->brand?->brand_name ?? 'Sản phẩm' }}</p>
                                        <h2>{{ $item['product']?->product_name ?? 'Sản phẩm không còn tồn tại' }}</h2>
                                        <small>Kích cỡ hiện tại: {{ $item['size']?->size_name ?? 'Không xác định' }}</small>
                                    </div>
                                    <strong class="cart-item-price">{{ number_format($item['unit_price'], 0, ',', '.') }}<span>đ</span></strong>
                                </div>

                                @if (! $item['is_available'])
                                    <p class="cart-item-unavailable">Sản phẩm/kích cỡ này hiện không còn bán hoặc đã hết hàng.</p>
                                @elseif ($item['quantity'] > $item['stock'])
                                    <p class="cart-item-unavailable">Tồn kho hiện chỉ còn {{ $item['stock'] }} sản phẩm.</p>
                                @else
                                    <p class="cart-item-stock">Còn {{ $item['stock'] }} sản phẩm</p>
                                @endif

                                <div class="cart-item-actions">
                                    <form class="cart-quantity-form" method="POST" action="{{ route('cart.update', $item['key']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label for="size-{{ $item['key'] }}">Kích cỡ</label>
                                        <select
                                            id="size-{{ $item['key'] }}"
                                            name="size_id"
                                            required
                                            data-stock-selector
                                            @disabled($item['available_sizes']->isEmpty())
                                        >
                                            @foreach ($item['available_sizes'] as $mapping)
                                                <option
                                                    value="{{ $mapping->size_id }}"
                                                    data-stock="{{ $mapping->stock_quantity }}"
                                                    @selected((int) $item['selected_size_id'] === (int) $mapping->size_id)
                                                >
                                                    {{ $mapping->size?->size_name ?? 'Free' }} (còn {{ $mapping->stock_quantity }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <label for="quantity-{{ $item['key'] }}">Số lượng</label>
                                        <input
                                            id="quantity-{{ $item['key'] }}"
                                            type="number"
                                            name="quantity"
                                            min="1"
                                            max="{{ max(1, $item['available_sizes']->firstWhere('size_id', $item['selected_size_id'])?->stock_quantity ?? 1) }}"
                                            value="{{ $item['quantity'] }}"
                                            required
                                            data-stock-quantity
                                            @disabled($item['available_sizes']->isEmpty())
                                        >
                                        <button type="submit" @disabled($item['available_sizes']->isEmpty())>Cập nhật</button>
                                    </form>
                                    <form method="POST" action="{{ route('cart.destroy', $item['key']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="cart-remove-button" type="submit">Xóa</button>
                                    </form>
                                </div>
                                @error('size_id') <small class="filter-error" role="alert">{{ $message }}</small> @enderror
                                @error('quantity') <small class="filter-error" role="alert">{{ $message }}</small> @enderror
                            </div>
                            <strong class="cart-item-subtotal">{{ number_format($item['subtotal'], 0, ',', '.') }}đ</strong>
                        </article>
                    @endforeach
                </div>

                <aside class="cart-summary">
                    <h2>Tóm tắt đơn hàng</h2>
                    <div><span>Sản phẩm</span><strong>{{ number_format($availableItems->sum('quantity')) }}</strong></div>
                    <div class="cart-total"><span>Tạm tính</span><strong>{{ number_format($total, 0, ',', '.') }}đ</strong></div>
                    <p>Phí vận chuyển sẽ được tính khi xác nhận đơn hàng.</p>
                    <a class="cart-checkout-button {{ $canCheckout ? '' : 'is-disabled' }}" href="{{ $canCheckout ? route('checkout.create') : '#' }}" @if (! $canCheckout) aria-disabled="true" @endif>
                        Tiếp tục thanh toán
                    </a>
                    @unless ($canCheckout)
                        <small>Vui lòng cập nhật hoặc xóa sản phẩm không còn đủ hàng trước khi thanh toán.</small>
                    @endunless
                </aside>
            </div>
        @endif
    </section>
@endsection
