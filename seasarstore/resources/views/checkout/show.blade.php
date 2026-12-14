@extends('layouts.store')

@section('title', 'Theo dõi đơn hàng | SEASAR')

@section('content')
    <section class="checkout-page shell">
        <div class="order-confirmation">
            <p class="eyebrow eyebrow-blue"><span></span> ORDER TRACKING</p>
            <h1>Theo dõi đơn hàng</h1>
            @if (session('success'))
                <p>{{ session('success') }}</p>
            @else
                <p>Xem trạng thái xử lý và thông tin chi tiết đơn hàng của bạn.</p>
            @endif
            <div class="order-reference">
                <span>Mã đơn hàng</span>
                <strong>#{{ $order->order_number }}</strong>
                <span class="account-order-status status-{{ strtolower($order->status) }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
            </div>

            <section class="order-tracking-history" aria-labelledby="order-tracking-title">
                <h2 id="order-tracking-title">Lịch sử trạng thái</h2>
                @if ($order->statusHistory->isNotEmpty())
                    <ol class="order-timeline">
                        @foreach ($order->statusHistory as $history)
                            <li class="{{ $loop->last ? 'is-current' : 'is-complete' }}">
                                <span class="order-timeline-marker" aria-hidden="true"></span>
                                <div>
                                    <strong>{{ $statusLabels[$history->status] ?? $history->status }}</strong>
                                    <time datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->format('d/m/Y H:i') }}</time>
                                    @if ($history->note)
                                        <p>{{ $history->note }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <ol class="order-timeline">
                        <li class="is-current">
                            <span class="order-timeline-marker" aria-hidden="true"></span>
                            <div>
                                <strong>{{ $statusLabels[$order->status] ?? $order->status }}</strong>
                                <time datetime="{{ ($order->order_date ?? $order->created_at)->toIso8601String() }}">{{ ($order->order_date ?? $order->created_at)->format('d/m/Y H:i') }}</time>
                                <p>Trạng thái hiện tại của đơn hàng.</p>
                            </div>
                        </li>
                    </ol>
                @endif
            </section>

            <div class="order-confirmation-details">
                <h2>Thông tin nhận hàng</h2>
                <p>{{ $order->receiver_name }} · {{ $order->receiver_phone }}</p>
                <p>{{ $order->shipping_address }}</p>
                <p>Phương thức thanh toán: Thanh toán khi nhận hàng (COD)</p>
                @if ($order->note)
                    <p>Ghi chú: {{ $order->note }}</p>
                @endif
            </div>

            <div class="order-confirmation-items">
                <h2>Chi tiết đơn hàng</h2>
                @foreach ($order->details as $detail)
                    <div>
                        <span>{{ $detail->product?->product_name ?? 'Sản phẩm' }} — {{ $detail->size?->size_name ?? 'Free' }} × {{ $detail->quantity }}</span>
                        <strong>{{ number_format((float) $detail->subtotal, 0, ',', '.') }}đ</strong>
                    </div>
                @endforeach
                <div><span>Phí vận chuyển</span><strong>{{ number_format((float) $order->shipping_fee, 0, ',', '.') }}đ</strong></div>
                <div class="checkout-total"><span>Tổng thanh toán (COD)</span><strong>{{ number_format((float) $order->total_price, 0, ',', '.') }}đ</strong></div>
            </div>

            @error('status')
                <p class="store-form-error" role="alert">{{ $message }}</p>
            @enderror
            @if ($order->status === 'Pending')
                <form class="order-cancel-form" method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?')">
                    @csrf
                    <button class="order-cancel-button" type="submit">Hủy đơn hàng</button>
                </form>
            @endif
            <a class="cart-primary-button" href="{{ route('seasarstore') }}#shop">Tiếp tục mua sắm</a>
            <a class="order-history-return" href="{{ route('account.orders.index') }}">Quay lại lịch sử đơn hàng</a>
        </div>
    </section>
@endsection
