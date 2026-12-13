<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu | SEASAR</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="login-body">
    <main class="login-card">
        <a class="login-brand" href="{{ route('seasarstore') }}"><span>S</span> SEASAR<span>.</span></a>
        <p class="admin-kicker">ACCOUNT RECOVERY</p>
        <h1>Đặt lại mật khẩu</h1>
        <p class="login-intro">Nhập email, mã 6 chữ số trong email và mật khẩu mới.</p>

        @if (session('status'))
            <p class="flash-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="field-error" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="login-form">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required autofocus>

            <label for="code">Mã xác minh</label>
            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
            @error('code') <p class="field-error">{{ $message }}</p> @enderror

            <label for="password">Mật khẩu mới</label>
            <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror

            <label for="password_confirmation">Xác nhận mật khẩu</label>
            <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>

            <button class="primary-button" type="submit">Đặt lại mật khẩu</button>
        </form>
        <p class="login-intro login-register-prompt">Chưa nhận mã? <a href="{{ route('password.request') }}">Yêu cầu mã mới</a></p>
        <a class="back-store" href="{{ route('login') }}">← Quay lại đăng nhập</a>
    </main>
</body>
</html>
