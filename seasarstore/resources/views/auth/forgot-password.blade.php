<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu | SEASAR</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="login-body">
    <main class="login-card">
        <a class="login-brand" href="{{ route('seasarstore') }}"><span>S</span> SEASAR<span>.</span></a>
        <p class="admin-kicker">ACCOUNT RECOVERY</p>
        <h1>Quên mật khẩu</h1>
        <p class="login-intro">Nhập email đã đăng ký để nhận mã xác minh đặt lại mật khẩu.</p>

        @if (session('status'))
            <p class="flash-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="field-error" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="login-form">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required autofocus>
            <button class="primary-button" type="submit">Gửi mã xác minh</button>
        </form>

        <p class="login-intro login-register-prompt">Đã có mã? <a href="{{ route('password.reset') }}">Đặt lại mật khẩu</a></p>
        <a class="back-store" href="{{ route('login') }}">← Quay lại đăng nhập</a>
    </main>
</body>
</html>
