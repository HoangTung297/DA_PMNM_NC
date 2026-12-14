@extends('layouts.store')

@section('title', 'Lịch sử đơn hàng | SEASAR')

@section('content')
    <section class="account-orders-page shell">
        <div class="cart-page-heading">
            <div>
                <p class="eyebrow eyebrow-blue"><span></span> ORDER HISTORY</p>
                <h1>Lịch sử đơn hàng</h1>
            </div>
            <a href="{{ route('account.show') }}">← Quay lại tài khoản</a>
        </div>

        @if ($orders->isEmpty())
            <div class="cart-empty">
                <span aria-hidden="true">📦</span>
                <h2>Bạn chưa có đơn hàng nào</h2>
                <p>Các đơn hàng sau khi đặt sẽ xuất hiện tại đây để bạn tiện theo dõi.</p>
                <a class="cart-primary-button" href="{{ route('seasarstore') }}#shop">Khám phá sản phẩm</a>
            </div>
        @else
            <div class="account-orders-list">
                @foreach ($orders as $order)
                    <article class="account-order-card">
                        <div class="account-order-card-main">
                            <strong class="account-order-number">Đơn #{{ $order->order_number }}</strong>
                            <span class="account-order-date">Đặt ngày {{ $order->order_date?->format('d/m/Y H:i') ?? $order->created_at?->format('d/m/Y H:i') }}</span>
                            <span class="account-order-items">{{ $order->details_count }} sản phẩm · {{ $order->payment_method === 'COD' ? 'Thanh toán khi nhận hàng' : $order->payment_method }}</span>
                        </div>
                        <span class="account-order-status status-{{ strtolower($order->status) }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                        <strong class="account-order-total">{{ number_format((float) $order->total_price, 0, ',', '.') }}đ</strong>
                        <a class="account-order-track" href="{{ route('orders.show', $order) }}">Theo dõi đơn <span aria-hidden="true">→</span></a>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
