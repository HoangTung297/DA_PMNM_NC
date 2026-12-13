<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký | SEASAR</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="login-body">
    <main class="login-card">
        <a class="login-brand" href="{{ route('seasarstore') }}"><span>S</span> SEASAR<span>.</span></a>
        <p class="admin-kicker">JOIN SEASAR</p>
        <h1>Tạo tài khoản</h1>
        <p class="login-intro">Đăng ký để mua sắm và theo dõi đơn hàng của bạn.</p>

        <form method="POST" action="{{ route('register.store') }}" class="login-form">
            @csrf
            <label for="full_name">Họ và tên</label>
            <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" maxlength="100" autocomplete="name" required autofocus>
            @error('full_name') <p class="field-error" role="alert">{{ $message }}</p> @enderror

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required>
            @error('email') <p class="field-error" role="alert">{{ $message }}</p> @enderror

            <label for="phone">Số điện thoại</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="20" autocomplete="tel" required>
            @error('phone') <p class="field-error" role="alert">{{ $message }}</p> @enderror

            <label for="password">Mật khẩu</label>
            <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            @error('password') <p class="field-error" role="alert">{{ $message }}</p> @enderror

            <label for="password_confirmation">Xác nhận mật khẩu</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

            <button class="primary-button" type="submit">Đăng ký <span>↗</span></button>
        </form>

        <p class="login-intro login-register-prompt">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
        <a class="back-store" href="{{ route('seasarstore') }}">← Quay lại cửa hàng</a>
    </main>
</body>
</html>
