<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'TAMIE')</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}">
</head>
<body>
    <header class="store-header">
        <div class="header-inner">
            <a class="wordmark" href="/" aria-label="TAMIE, trang chủ">TAMIE</a>

            <nav class="store-nav" aria-label="Điều hướng chính">
                @auth
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('products.index') }}">Xem cửa hàng</a>
                        @include('layouts.admin-menu')
                    @else
                        <a href="{{ route('products.index') }}">Sản phẩm</a>
                        <a href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
                        <a href="{{ route('cart.index') }}">Giỏ hàng</a>
                        <a href="{{ route('chat.show') }}">Chat với TAMIE</a>
                    @endif

                    <a href="{{ route('account.show') }}">Tài khoản</a>

                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button class="nav-button" type="submit">Đăng xuất</button>
                    </form>
                @else
                    <a href="{{ route('products.index') }}">Sản phẩm</a>
                    <a href="{{ route('login') }}">Đăng nhập</a>
                    <a href="{{ route('register') }}">Đăng ký</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="store-main">
        @yield('content')
    </main>

    <footer class="store-footer">
        <a class="wordmark" href="/">TAMIE</a>
        <a href="{{ route('products.index') }}">Xem sản phẩm</a>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>