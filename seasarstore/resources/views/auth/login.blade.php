<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập | SEASAR</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="login-body">
    <main class="login-card">
        <a class="login-brand" href="{{ route('seasarstore') }}"><span>S</span> SEASAR<span>.</span></a>
        <p class="admin-kicker">WELCOME BACK</p>
        <h1>{{ ($adminLogin ?? false) ? 'Đăng nhập quản trị' : 'Đăng nhập' }}</h1>
        <p class="login-intro">{{ ($adminLogin ?? false) ? 'Đăng nhập bằng tài khoản quản trị để tiếp tục.' : 'Đăng nhập tài khoản để tiếp tục mua sắm.' }}</p>

        <form method="POST" action="{{ ($adminLogin ?? false) ? route('admin.login.store') : route('login.store') }}" class="login-form">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror

            <label for="password">Mật khẩu</label>
            <input id="password" name="password" type="password" required>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
            <a class="login-forgot-link" href="{{ route('password.request') }}">Quên mật khẩu?</a>

            <button class="primary-button" type="submit">Đăng nhập <span>↗</span></button>
        </form>

        @unless ($adminLogin ?? false)
            <p class="login-intro login-register-prompt">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a></p>
        @endunless
        <a class="back-store" href="{{ route('seasarstore') }}">← Quay lại cửa hàng</a>
    </main>
</body>
</html>