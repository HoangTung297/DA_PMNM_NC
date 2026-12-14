@extends('layouts.admin')

@section('title', 'Tổng quan | SEASAR Admin')

@section('content')
    <div class="page-heading">
        <div>
            <p class="admin-kicker">CONTROL CENTER</p>
            <h1>Tổng quan</h1>
            <p class="page-description">Theo dõi nhanh tình trạng cửa hàng của bạn.</p>
        </div>
        <a class="primary-button" href="{{ route('admin.products.create') }}">Thêm sản phẩm <span>+</span></a>
    </div>

    <section class="stat-grid" aria-label="Số liệu cửa hàng">
        <article class="stat-card"><span>Tổng sản phẩm</span><strong>{{ $productCount }}</strong><small>Đang hiển thị trong cửa hàng</small></article>
        <article class="stat-card stat-card-blue"><span>Khách hàng</span><strong>{{ $customerCount }}</strong><small>Tài khoản người dùng</small></article>
        <article class="stat-card stat-card-orange"><span>Sắp hết hàng</span><strong>{{ $lowStockCount }}</strong><small>Sản phẩm còn tối đa 5 chiếc</small></article>
        <article class="stat-card"><span>Đơn hàng</span><strong>{{ $orderCount }}</strong><small>{{ $pendingOrderCount }} đơn chờ xác nhận</small></article>
    </section>

    <section class="panel">
        <div class="panel-heading"><div><p class="admin-kicker">ORDERS</p><h2>Đơn hàng mới</h2></div><a class="text-button" href="{{ route('admin.orders.index') }}">Quản lý đơn hàng <span>↗</span></a></div>
        <div class="compact-list">
            @forelse ($latestOrders as $order)
                <a class="compact-row" href="{{ route('admin.orders.show', $order) }}">
                    <div><strong>Đơn #{{ $order->order_number }} · {{ $order->receiver_name }}</strong><small>{{ $order->created_at?->format('d/m/Y H:i') }} · {{ $orderStatusLabels[$order->status] ?? $order->status }}</small></div>
                    <span>{{ number_format((float) $order->total_price, 0, ',', '.') }}đ</span>
                </a>
            @empty
                <p class="empty-state">Chưa có đơn hàng nào.</p>
            @endforelse
        </div>
    </section>

    <section class="panel">
        <div class="panel-heading"><div><p class="admin-kicker">CATALOG</p><h2>Sản phẩm mới cập nhật</h2></div><a class="text-button" href="{{ route('admin.products.index') }}">Xem tất cả <span>↗</span></a></div>
        <div class="compact-list">
            @forelse ($latestProducts as $product)
                <div class="compact-row"><div><strong>{{ $product->product_name }}</strong><small>{{ $product->brand?->brand_name ?? 'Chưa có thương hiệu' }} · {{ $product->category?->category_name ?? 'Chưa phân loại' }}</small></div><span>{{ number_format((float) $product->selling_price, 0, ',', '.') }}đ</span></div>
            @empty
                <p class="empty-state">Chưa có sản phẩm.</p>
            @endforelse
        </div>
    </section>
@endsection