<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SEASAR - Áo đấu, giày và phụ kiện bóng đá cho mọi trận đấu.">
    <title>@yield('title', 'SEASAR | Football Supply')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-authenticated="{{ auth()->check() ? 'true' : 'false' }}" data-login-url="{{ route('login') }}">
    @include('partials.header')

    <div class="cart-toast" data-cart-toast role="status" aria-live="polite" aria-atomic="true" hidden></div>

    @if (session('success') || session('error'))
        <div class="shell store-flash {{ session('success') ? 'store-flash-success' : 'store-flash-error' }}" role="{{ session('success') ? 'status' : 'alert' }}">
            {{ session('success') ?? session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="shell store-flash store-flash-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    @include('partials.footer')
</body>
</html>
