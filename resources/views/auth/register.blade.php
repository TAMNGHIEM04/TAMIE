<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký | TAMIE</title>
    <link rel="stylesheet" href="{{ asset('css/tamie.css') }}">
</head>
<body>
    <main>
        <a href="/">Về trang chủ TAMIE</a>
        <h1>Đăng ký tài khoản</h1>

        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('register') }}" method="POST">
            @csrf

            <p>
                <label for="name">Họ tên</label>
                <input id="name" name="name" value="{{ old('name') }}" required>
            </p>

            <p>
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="{{ old('email') }}" required>
            </p>

            <p>
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password"
                       minlength="8" autocomplete="new-password" required>
            </p>

            <p>
                <label for="password_confirmation">Nhập lại mật khẩu</label>
                <input type="password" id="password_confirmation"
                       name="password_confirmation"
                       autocomplete="new-password" required>
            </p>

            <button type="submit">Đăng ký</button>
        </form>
    </main>
</body>
</html>