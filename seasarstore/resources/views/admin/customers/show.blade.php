@extends('layouts.admin')

@section('title', 'Chi tiết khách hàng | SEASAR Admin')

@section('content')
    <div class="page-heading">
        <div>
            <p class="admin-kicker"><a class="back-link" href="{{ route('admin.customers.index') }}">CUSTOMERS</a> / CUSTOMER #{{ $customer->customer_id }}</p>
            <h1>Chi tiết khách hàng</h1>
            <p class="page-description">Thông tin tài khoản và lịch sử đơn hàng.</p>
        </div>
        <span class="role-badge">{{ $customer->status && ($customer->account?->status ?? true) ? 'Đang hoạt động' : 'Đã khóa' }}</span>
    </div>

    <section class="panel customer-detail-panel">
        <dl class="order-info-list">
            <div><dt>Họ và tên</dt><dd>{{ $customer->full_name }}</dd></div>
            <div><dt>Email</dt><dd>{{ $customer->email }}</dd></div>
            <div><dt>Điện thoại</dt><dd>{{ $customer->phone }}</dd></div>
            <div><dt>Địa chỉ</dt><dd>{{ $customer->address }}</dd></div>
            <div><dt>Ngày tham gia</dt><dd>{{ $customer->register_date?->format('d/m/Y H:i') ?? '—' }}</dd></div>
            <div><dt>Tài khoản đăng nhập</dt><dd>{{ $customer->account?->username ?? 'Chưa liên kết' }}</dd></div>
        </dl>

        @if ($customer->account && ! $customer->account->is_super_admin)
            <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="customer-status-form">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $customer->status && $customer->account->status ? '0' : '1' }}">
                <button class="{{ $customer->status && $customer->account->status ? 'danger-button' : 'primary-button' }}" type="submit">
                    {{ $customer->status && $customer->account->status ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}
                </button>
            </form>
        @endif
    </section>

    <section class="panel customer-orders-panel">
        <div class="panel-heading"><div><p class="admin-kicker">PURCHASES</p><h2>Đơn hàng của khách</h2></div></div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>#{{ $order->order_number }}</td>
                            <td>{{ $order->order_date?->format('d/m/Y H:i') ?? $order->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $order->details_count }}</td>
                            <td>{{ number_format((float) $order->total_price, 0, ',', '.') }}đ</td>
                            <td>{{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}</td>
                            <td class="actions"><a href="{{ route('admin.orders.show', $order) }}">Chi tiết đơn</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Khách hàng chưa có đơn hàng.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    </section>
@endsection
