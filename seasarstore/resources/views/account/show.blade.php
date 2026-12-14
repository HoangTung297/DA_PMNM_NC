@extends('layouts.store')

@section('title', 'Tài khoản của tôi | SEASAR')

@section('content')
    @php($showEditForm = $errors->any() || old('_account_edit'))

    <section class="account-page shell">
        <div class="account-page-heading">
            <div>
                <p class="eyebrow eyebrow-blue"><span></span> ACCOUNT</p>
                <h1>Tài khoản của tôi</h1>
            </div>
            <button
                class="account-edit-button"
                type="button"
                aria-expanded="{{ $showEditForm ? 'true' : 'false' }}"
                aria-controls="account-edit-form"
                data-account-edit-toggle
            >
                {{ $showEditForm ? 'Đóng chỉnh sửa' : 'Thay đổi thông tin' }}
            </button>
        </div>

        <section class="account-details" aria-labelledby="account-details-title">
            <h2 id="account-details-title">Thông tin cá nhân</h2>
            <dl>
                <div><dt>Họ và tên</dt><dd>{{ $account->full_name ?: 'Chưa cập nhật' }}</dd></div>
                <div><dt>Tên đăng nhập</dt><dd>{{ $account->username }}</dd></div>
                <div><dt>Email</dt><dd>{{ $account->email ?: 'Chưa cập nhật' }}</dd></div>
                <div><dt>Số điện thoại</dt><dd>{{ $account->phone ?: 'Chưa cập nhật' }}</dd></div>
            </dl>
        </section>

        <section class="account-orders" aria-labelledby="account-orders-title">
            <div class="account-orders-heading">
                <div>
                    <p class="eyebrow eyebrow-blue"><span></span> ORDER HISTORY</p>
                    <h2 id="account-orders-title">Đơn hàng gần đây</h2>
                </div>
                <a href="{{ route('account.orders.index') }}">Xem tất cả đơn hàng <span aria-hidden="true">→</span></a>
            </div>
            @if ($orders->isEmpty())
                <div class="account-orders-empty">
                    <p>Bạn chưa có đơn hàng nào.</p>
                    <a href="{{ route('seasarstore') }}#shop">Khám phá sản phẩm</a>
                </div>
            @else
                <div class="account-orders-list">
                    @foreach ($orders as $order)
                        <a class="account-order-card" href="{{ route('orders.show', $order) }}">
                            <span class="account-order-number">Đơn #{{ $order->order_number }}</span>
                            <span class="account-order-date">{{ $order->order_date?->format('d/m/Y H:i') ?? $order->created_at?->format('d/m/Y H:i') }}</span>
                            <span class="account-order-items">{{ $order->details_count }} sản phẩm</span>
                            <span class="account-order-status status-{{ strtolower($order->status) }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                            <strong>{{ number_format((float) $order->total_price, 0, ',', '.') }}đ</strong>
                            <span class="account-order-track">Theo dõi đơn <span aria-hidden="true">→</span></span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <form
            class="account-edit-form"
            id="account-edit-form"
            method="POST"
            action="{{ route('account.update') }}"
            @if (! $showEditForm) hidden @endif
        >
            @csrf
            @method('PATCH')
            <input type="hidden" name="_account_edit" value="1">

            <div class="account-form-heading">
                <h2>Chỉnh sửa thông tin</h2>
                <p>Các trường có dấu * là bắt buộc. Để trống phần mật khẩu nếu không muốn đổi mật khẩu.</p>
            </div>

            <div class="account-form-grid">
                <div class="account-form-field">
                    <label for="full_name">Họ và tên *</label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $account->full_name) }}" maxlength="100" required autocomplete="name">
                    @error('full_name') <small role="alert">{{ $message }}</small> @enderror
                </div>
                <div class="account-form-field">
                    <label for="username">Tên đăng nhập *</label>
                    <input id="username" name="username" type="text" value="{{ old('username', $account->username) }}" maxlength="50" required autocomplete="username">
                    @error('username') <small role="alert">{{ $message }}</small> @enderror
                </div>
                <div class="account-form-field">
                    <label for="email">Email *</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" maxlength="100" required autocomplete="email">
                    @error('email') <small role="alert">{{ $message }}</small> @enderror
                </div>
                <div class="account-form-field">
                    <label for="phone">Số điện thoại</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $account->phone) }}" maxlength="20" autocomplete="tel" placeholder="Ví dụ: 0901234567">
                    @error('phone') <small role="alert">{{ $message }}</small> @enderror
                </div>
            </div>

            <div class="account-password-section">
                <h3>Đổi mật khẩu (không bắt buộc)</h3>
                <div class="account-form-grid">
                    <div class="account-form-field">
                        <label for="current_password">Mật khẩu hiện tại</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                        @error('current_password') <small role="alert">{{ $message }}</small> @enderror
                    </div>
                    <div class="account-form-field">
                        <label for="password">Mật khẩu mới</label>
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password">
                        @error('password') <small role="alert">{{ $message }}</small> @enderror
                    </div>
                    <div class="account-form-field">
                        <label for="password_confirmation">Xác nhận mật khẩu mới</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password">
                    </div>
                </div>
            </div>

            <div class="account-form-actions">
                <button class="account-save-button" type="submit">Lưu thay đổi</button>
                <button class="account-cancel-button" type="button" data-account-edit-close>Hủy</button>
            </div>
        </form>
    </section>
@endsection
