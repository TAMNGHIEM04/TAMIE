<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | TAMIE</title>
    <link rel="stylesheet" href="{{ asset('css/tamie.css') }}">
</head>
<body>
    <main>
        <a href="/">Về trang chủ TAMIE</a>
        <h1>Đăng nhập</h1>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('login') }}" method="POST">
            @csrf

            <p>
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="{{ old('email') }}" autocomplete="username" required>
            </p>

            <p>
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </p>

            <button type="submit">Đăng nhập</button>
            <p><a href="{{ route('password.request') }}">Quên mật khẩu?</a></p>
        </form>

        <p><a href="{{ route('register') }}">Tạo tài khoản mới</a></p>
    </main>
</body>
</html>