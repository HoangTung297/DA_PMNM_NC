<header class="site-header">
    <div class="shell nav-wrap">
        <button class="menu-toggle" type="button" aria-label="Mở menu" aria-expanded="false" data-menu-toggle>
            <span></span><span></span><span></span>
        </button>
        <a class="brand" href="{{ url('/') }}" aria-label="{{ $storeSettings?->store_name ?: 'SEASAR' }} trang chủ">
            <span class="brand-mark">{{ mb_strtoupper(mb_substr($storeSettings?->store_name ?: 'SEASAR', 0, 1)) }}</span>
            <span>{{ $storeSettings?->store_name ?: 'SEASAR' }}</span>
        </a>
        <nav class="main-nav" data-mobile-menu>
            <a data-nav-section="home" class="{{ request()->routeIs('home', 'seasarstore') ? 'active' : '' }}" href="{{ route('home') }}">Trang chủ</a>
            <a data-nav-section="products" class="{{ request()->routeIs('products.index', 'products.show') ? 'active' : '' }}" href="{{ route('products.index') }}">Sản phẩm</a>
            <a data-nav-section="categories" href="{{ route('home') }}#categories">Danh mục</a>
            <a data-nav-section="story" href="{{ route('home') }}#story">Về {{ $storeSettings?->store_name ?: 'SEASAR' }}</a>
        </nav>
        <div class="nav-actions">
            @auth
                <a class="login-link" href="{{ route('account.show') }}">Tài khoản</a>
                <a class="login-link" href="{{ route('account.orders.index') }}">Đơn hàng</a>
                @if (auth()->user()->isAdmin())
                    <a class="login-link" href="{{ route('admin.dashboard') }}">Quay lại Admin</a>
                @endif
            @endauth

            @guest
                <a class="login-link" href="{{ route('login') }}">Đăng nhập</a>
            @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="login-link" type="submit">Đăng xuất</button>
                </form>
            @endguest
            <button class="icon-button" type="button" aria-label="Mở tìm kiếm" title="Tìm kiếm" aria-expanded="{{ request()->filled('search') ? 'true' : 'false' }}" aria-controls="header-search-panel" data-search-toggle>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 5 5"></path></svg>
            </button>
            <a class="icon-button cart-button" href="{{ route('cart.index') }}" aria-label="Giỏ hàng ({{ collect(session('cart', []))->count() }} mặt hàng)" title="Giỏ hàng">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h2l1.6 10.2a2 2 0 0 0 2 1.8h7.8a2 2 0 0 0 1.9-1.4L21 9H7"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                <span class="cart-count">{{ collect(session('cart', []))->count() }}</span>
            </a>
        </div>
    </div>
    <div class="header-search-panel {{ request()->filled('search') ? 'is-open' : '' }}" id="header-search-panel" @if (! request()->filled('search')) hidden @endif>
        <form class="shell header-search-form" method="GET" action="{{ route('products.index') }}#shop">
            <label class="sr-only" for="header-product-search">Tìm kiếm sản phẩm</label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 5 5"></path></svg>
            <input id="header-product-search" type="search" name="search" value="{{ request('search') }}" placeholder="Bạn muốn tìm sản phẩm nào?" autocomplete="off">
            <button type="submit">Tìm kiếm</button>
            @error('search') <small class="filter-error" role="alert">{{ $message }}</small> @enderror
        </form>
    </div>
</header>
