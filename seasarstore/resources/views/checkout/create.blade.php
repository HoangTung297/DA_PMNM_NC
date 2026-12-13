@extends('layouts.store')

@section('title', 'Thanh toán | SEASAR')

@section('content')
    <section class="checkout-page shell">
        <div class="cart-page-heading">
            <div>
                <p class="eyebrow eyebrow-blue"><span></span> CHECKOUT</p>
                <h1>Thanh toán</h1>
            </div>
            <a href="{{ route('cart.index') }}">← Quay lại giỏ hàng</a>
        </div>

        @error('cart')
            <div class="cart-notice cart-notice-error" role="alert">{{ $message }}</div>
        @enderror

        <div class="checkout-layout">
            <form class="checkout-form" method="POST" action="{{ route('checkout.store') }}">
                @csrf
                <section class="checkout-section">
                    <h2>Thông tin giao hàng</h2>
                    <div class="checkout-fields">
                        <div class="checkout-field">
                            <label for="receiver_name">Họ và tên người nhận *</label>
                            <input id="receiver_name" name="receiver_name" value="{{ old('receiver_name', $customer?->full_name ?? $account->full_name) }}" maxlength="100" required autocomplete="name">
                            @error('receiver_name') <small role="alert">{{ $message }}</small> @enderror
                        </div>
                        <div class="checkout-field">
                            <label for="receiver_phone">Số điện thoại *</label>
                            <input id="receiver_phone" name="receiver_phone" type="tel" value="{{ old('receiver_phone', $customer?->phone ?? $account->phone) }}" maxlength="15" required autocomplete="tel">
                            @error('receiver_phone') <small role="alert">{{ $message }}</small> @enderror
                        </div>
                        <div class="checkout-field">
                            <label for="email">Email nhận xác nhận *</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $customer?->email ?? $account->email) }}" maxlength="100" required autocomplete="email">
                            @error('email') <small role="alert">{{ $message }}</small> @enderror
                        </div>
                        <div class="checkout-field checkout-field-wide">
                            <label for="shipping_address">Địa chỉ giao hàng *</label>
                            <textarea id="shipping_address" name="shipping_address" rows="3" maxlength="255" required autocomplete="street-address">{{ old('shipping_address', $customer?->address) }}</textarea>
                            @error('shipping_address') <small role="alert">{{ $message }}</small> @enderror
                        </div>
                        <div class="checkout-field checkout-field-wide">
                            <label for="note">Ghi chú đơn hàng</label>
                            <textarea id="note" name="note" rows="3" maxlength="1000">{{ old('note') }}</textarea>
                            @error('note') <small role="alert">{{ $message }}</small> @enderror
                        </div>
                    </div>
                </section>

                <section class="checkout-section checkout-payment">
                    <h2>Phương thức thanh toán</h2>
                    <p><strong>Thanh toán khi nhận hàng (COD)</strong></p>
                    <small>Bạn thanh toán bằng tiền mặt cho đơn vị giao hàng khi nhận được sản phẩm.</small>
                </section>

                <button class="checkout-submit" type="submit">Xác nhận đặt hàng</button>
            </form>

            <aside class="checkout-summary">
                <h2>Đơn hàng của bạn</h2>
                <div class="checkout-summary-items">
                    @foreach ($items as $item)
                        <div class="checkout-summary-item">
                            <span>{{ $item['product']->product_name }} — {{ $item['size_name'] }} × {{ $item['quantity'] }}</span>
                            <strong>{{ number_format($item['subtotal'], 0, ',', '.') }}đ</strong>
                        </div>
                    @endforeach
                </div>
                <div><span>Tạm tính</span><strong>{{ number_format($subtotal, 0, ',', '.') }}đ</strong></div>
                <div><span>Phí vận chuyển</span><strong>{{ number_format($shippingFee, 0, ',', '.') }}đ</strong></div>
                <div class="checkout-total"><span>Tổng thanh toán</span><strong>{{ number_format($total, 0, ',', '.') }}đ</strong></div>
            </aside>
        </div>
    </section>
@endsection
