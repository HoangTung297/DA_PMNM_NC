@extends('layouts.admin')

@section('title', 'Khách hàng | SEASAR Admin')

@section('content')
    <div class="page-heading"><div><p class="admin-kicker">PEOPLE / CUSTOMERS</p><h1>Khách hàng</h1><p class="page-description">Danh sách tài khoản khách hàng trên hệ thống.</p></div></div>
    <section class="panel">
        <form class="toolbar order-toolbar" method="GET" action="{{ route('admin.customers.index') }}">
            <input name="search" value="{{ request('search') }}" placeholder="Tìm theo tên hoặc email..." aria-label="Tìm khách hàng">
            <select name="status" aria-label="Lọc trạng thái khách hàng">
                <option value="">Tất cả trạng thái</option>
                <option value="active" @selected(request('status') === 'active')>Đang hoạt động</option>
                <option value="locked" @selected(request('status') === 'locked')>Đã khóa</option>
            </select>
            <button class="secondary-button" type="submit">Tìm kiếm</button>
        </form>
        <div class="table-wrap"><table class="admin-table"><thead><tr><th>Khách hàng</th><th>Email</th><th>Ngày tham gia</th><th>Đơn hàng</th><th>Trạng thái</th><th></th></tr></thead><tbody>
            @forelse ($customers as $customer)
                <tr>
                    <td><strong>{{ $customer->full_name }}</strong></td>
                    <td>{{ $customer->email }}</td>
                    <td>{{ optional($customer->register_date)->format('d/m/Y') ?: '—' }}</td>
                    <td>{{ $customer->orders_count }}</td>
                    <td><span class="role-badge">{{ $customer->status && ($customer->account?->status ?? true) ? 'Đang hoạt động' : 'Đã khóa' }}</span></td>
                    <td class="actions"><a href="{{ route('admin.customers.show', $customer) }}">Chi tiết</a></td>
                </tr>
            @empty<tr><td colspan="6" class="empty-state">Chưa có khách hàng.</td></tr>@endforelse
        </tbody></table></div><div class="pagination-wrap">{{ $customers->links() }}</div>
    </section>
@endsection