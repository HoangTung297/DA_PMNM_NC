@extends('layouts.admin')

@section('title', 'Đơn hàng | SEASAR Admin')

@section('content')
    <div class="page-heading">
        <div>
            <p class="admin-kicker">SALES / ORDERS</p>
            <h1>Quản lý đơn hàng</h1>
            <p class="page-description">Theo dõi đơn đặt hàng và cập nhật trạng thái xử lý.</p>
        </div>
    </div>

    <section class="panel">
        <form class="toolbar order-toolbar" method="GET" action="{{ route('admin.orders.index') }}">
            <input name="search" value="{{ request('search') }}" placeholder="Mã đơn, người nhận, số điện thoại..." aria-label="Tìm đơn hàng">
            <select name="status" aria-label="Lọc trạng thái đơn hàng">
                <option value="">Tất cả trạng thái</option>
                @foreach ($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="secondary-button" type="submit">Lọc đơn hàng</button>
        </form>

        <div class="table-wrap">
            <table class="admin-table orders-table">
                <thead>
                    <tr><th>Mã đơn</th><th>Người nhận</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a class="order-id-link" href="{{ route('admin.orders.show', $order) }}">#{{ $order->order_number }}</a></td>
                            <td>
                                <strong>{{ $order->receiver_name }}</strong>
                                <small class="order-cell-secondary">{{ $order->receiver_phone }} · {{ $order->customer?->email ?? '—' }}</small>
                            </td>
                            <td>{{ $order->order_date?->format('d/m/Y H:i') ?? $order->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $order->details_count }}</td>
                            <td><strong>{{ number_format((float) $order->total_price, 0, ',', '.') }}đ</strong></td>
                            <td>
                                <span class="order-status-badge status-{{ strtolower($order->status) }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                                @if (! empty($transitions[$order->status] ?? []))
                                    <form class="order-status-form" method="POST" action="{{ route('admin.orders.update', $order) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="return_to_index" value="1">
                                        @if (request('search'))
                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                        @endif
                                        @if (request('status'))
                                            <input type="hidden" name="filter_status" value="{{ request('status') }}">
                                        @endif
                                        @if (request('page'))
                                            <input type="hidden" name="page" value="{{ request('page') }}">
                                        @endif
                                        <label class="sr-only" for="order-status-{{ $order->order_id }}">Trạng thái đơn #{{ $order->order_number }}</label>
                                        <select id="order-status-{{ $order->order_id }}" name="status" aria-label="Trạng thái đơn #{{ $order->order_number }}">
                                            @foreach (array_merge([$order->status], $transitions[$order->status] ?? []) as $value)
                                                <option value="{{ $value }}" @selected($order->status === $value)>{{ $statusLabels[$value] }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit">Lưu</button>
                                    </form>
                                @endif
                            </td>
                            <td><a class="order-detail-link" href="{{ route('admin.orders.show', $order) }}">Chi tiết</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Chưa có đơn hàng phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    </section>
@endsection
