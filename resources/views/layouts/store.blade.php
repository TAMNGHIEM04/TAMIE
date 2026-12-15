<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'TAMIE')</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tamie.css') }}">
</head>
<body>
    <header class="store-header">
        <div class="header-inner">
            <a class="wordmark" href="/" aria-label="TAMIE, trang chủ">TAMIE</a>

            <nav class="store-nav" aria-label="Điều hướng chính">
                @auth
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('products.index') }}">Xem cửa hàng</a>
                        @unless (request()->routeIs('admin.*'))
                            @include('layouts.admin-menu')
                        @endunless
                    @else
                        <a href="{{ route('products.index') }}" @if (request()->routeIs('products.*')) aria-current="true" @endif>Sản phẩm</a>
                        <a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="true" @endif>Đơn hàng của tôi</a>
                        <a href="{{ route('cart.index') }}" @if (request()->routeIs('cart.*', 'checkout.*')) aria-current="true" @endif>Giỏ hàng</a>
                        <a href="{{ route('chat.show') }}" @if (request()->routeIs('chat.*')) aria-current="true" @endif>Chat với TAMIE</a>
                    @endif

                    <a href="{{ route('account.show') }}" @if (request()->routeIs('account.*')) aria-current="page" @endif>Tài khoản</a>

                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button class="nav-button" type="submit">Đăng xuất</button>
                    </form>
                @else
                    <a href="{{ route('products.index') }}" @if (request()->routeIs('products.*')) aria-current="true" @endif>Sản phẩm</a>
                    <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Đăng nhập</a>
                    <a class="nav-register" href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>Đăng ký</a>
                @endauth
            </nav>
        </div>
    </header>

    @if (request()->routeIs('admin.*'))
        <div class="admin-shell">
            <aside class="admin-sidebar">
                @include('layouts.admin-menu', ['sidebar' => true])
            </aside>
            <main class="admin-main">
                @yield('content')
            </main>
        </div>
    @else
        <main class="store-main @yield('main-class')">
            @yield('content')
        </main>
    @endif

    <footer class="store-footer">
        <div class="footer-inner">
            <a class="wordmark" href="/">TAMIE</a>
            <a href="{{ route('products.index') }}">Xem sản phẩm</a>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
