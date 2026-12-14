@extends('layouts.admin')

@section('title', 'Chi tiết đơn hàng | SEASAR Admin')

@section('content')
    <div class="page-heading">
        <div>
            <p class="admin-kicker"><a class="back-link" href="{{ route('admin.orders.index') }}">ORDERS</a> / ORDER #{{ $order->order_number }}</p>
            <h1>Chi tiết đơn hàng</h1>
            <p class="page-description">Đặt lúc {{ $order->order_date?->format('d/m/Y H:i') ?? $order->created_at?->format('d/m/Y H:i') }}</p>
        </div>
        <span class="order-status-badge status-{{ strtolower($order->status) }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
    </div>

    <div class="order-detail-layout">
        <section class="panel">
            <div class="panel-heading"><div><p class="admin-kicker">ITEMS</p><h2>Sản phẩm đã đặt</h2></div></div>
            <div class="table-wrap">
                <table class="admin-table order-items-table">
                    <thead><tr><th>Sản phẩm</th><th>Kích cỡ</th><th>Đơn giá</th><th>Giảm giá</th><th>Số lượng</th><th>Thành tiền</th></tr></thead>
                    <tbody>
                        @foreach ($order->details as $detail)
                            <tr>
                                <td><strong>{{ $detail->product?->product_name ?? 'Sản phẩm đã xóa' }}</strong></td>
                                <td>{{ $detail->size?->size_name ?? 'Free' }}</td>
                                <td>{{ number_format((float) $detail->unit_price, 0, ',', '.') }}đ</td>
                                <td>{{ number_format((float) $detail->discount, 0, ',', '.') }}%</td>
                                <td>{{ $detail->quantity }}</td>
                                <td><strong>{{ number_format((float) $detail->subtotal, 0, ',', '.') }}đ</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="order-totals">
                <div><span>Giảm giá</span><strong>{{ number_format((float) $order->discount_amount, 0, ',', '.') }}đ</strong></div>
                <div><span>Phí vận chuyển</span><strong>{{ number_format((float) $order->shipping_fee, 0, ',', '.') }}đ</strong></div>
                <div class="order-grand-total"><span>Tổng thanh toán</span><strong>{{ number_format((float) $order->total_price, 0, ',', '.') }}đ</strong></div>
            </div>
        </section>

        <aside class="order-detail-sidebar">
            <section class="panel">
                <p class="admin-kicker">DELIVERY</p>
                <h2>Thông tin giao hàng</h2>
                <dl class="order-info-list">
                    <div><dt>Người nhận</dt><dd>{{ $order->receiver_name }}</dd></div>
                    <div><dt>Điện thoại</dt><dd>{{ $order->receiver_phone }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $order->customer?->email ?? '—' }}</dd></div>
                    <div><dt>Địa chỉ</dt><dd>{{ $order->shipping_address }}</dd></div>
                    <div><dt>Thanh toán</dt><dd>{{ $order->payment_method === 'COD' ? 'Thanh toán khi nhận hàng (COD)' : $order->payment_method }}</dd></div>
                    @if ($order->note)
                        <div><dt>Ghi chú</dt><dd>{{ $order->note }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="panel order-status-panel">
                <p class="admin-kicker">FULFILLMENT</p>
                <h2>Cập nhật trạng thái</h2>
                @if (empty($transitions[$order->status] ?? []))
                    <p class="order-terminal-note">
                        {{ $order->status === 'Cancelled' ? 'Đơn hàng đã hủy, không thể chuyển sang trạng thái khác.' : 'Đơn hàng đã hoàn tất, không còn trạng thái xử lý tiếp theo.' }}
                    </p>
                @else
                    <form method="POST" action="{{ route('admin.orders.update', $order) }}">
                        @csrf
                        @method('PATCH')
                        <label for="order-status">Trạng thái đơn hàng</label>
                        <select id="order-status" name="status" required>
                            @foreach (array_merge([$order->status], $transitions[$order->status] ?? []) as $value)
                                <option value="{{ $value }}" @selected($order->status === $value)>{{ $statusLabels[$value] }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        <button class="primary-button" type="submit">Cập nhật trạng thái</button>
                    </form>
                    <p class="order-cancel-note">Hủy đơn ở giai đoạn cho phép sẽ hoàn lại số lượng sản phẩm vào tồn kho.</p>
                @endif
            </section>
        </aside>
    </div>
@endsection
