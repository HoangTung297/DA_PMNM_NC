<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin | SEASAR')</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <span class="admin-brand-mark">S</span>
                <span>SEASAR<span class="admin-brand-dot">.</span></span>
            </a>

            <p class="admin-label">Quản trị</p>
            <nav class="admin-nav" aria-label="Menu quản trị">
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Tổng quan</a>
                <a class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">Sản phẩm</a>
                <a class="{{ request()->routeIs('admin.catalog.*') ? 'active' : '' }}" href="{{ route('admin.catalog.index', 'categories') }}">Dữ liệu danh mục</a>
                <a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">Cài đặt cửa hàng</a>
                <a class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">Đơn hàng</a>
                <a class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">Khách hàng</a>
            </nav>

            <div class="admin-sidebar-bottom">
                <a class="store-link" href="{{ route('seasarstore') }}">Xem trang cửa hàng <span>↗</span></a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-button" type="submit">Đăng xuất</button>
                </form>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div>
                    <p class="admin-kicker">SEASAR / ADMIN</p>
                    <p class="admin-user">Xin chào, {{ auth()->user()->full_name ?: auth()->user()->username }}</p>
                </div>
                <a class="view-store" href="{{ route('seasarstore') }}">Trang người dùng <span>↗</span></a>
            </header>

            @if (session('success'))
                <div class="flash-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="field-error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="field-error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>