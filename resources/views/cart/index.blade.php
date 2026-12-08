<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giỏ hàng | TAMIE</title>
    <link rel="stylesheet" href="{{ asset('css/tamie.css') }}">
</head>
<body>
    <main>
        <a href="/products">Tiếp tục mua sắm</a>
        <a href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
        <h1>Giỏ hàng của bạn</h1>
        @if (session('checkout_error'))
            <p role="alert">{{ session('checkout_error') }}</p>
        @endif
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @error('quantity')
            <p role="alert">{{ $message }}</p>
        @enderror
        @error('cart')
            <p role="alert">{{ $message }}</p>
        @enderror
        @forelse ($items as $item)
            <article>
                <h2>{{ $item->name }}</h2>
                <p>Size {{ $item->size }} · {{ $item->color }}</p>
                <form action="{{ route('cart.update', ['item' => $item->id]) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <label for="quantity-{{ $item->id }}">Số lượng</label>
                    <input type="number" id="quantity-{{ $item->id }}" name="quantity"
                        min="1" value="{{ $item->quantity }}" required>

                    <button type="submit">Cập nhật</button>
                </form>

                <form action="{{ route('cart.destroy', ['item' => $item->id]) }}" method="POST">
                    @csrf
                    @method('DELETE')

                    <button type="submit">Xóa khỏi giỏ</button>
                </form>
                <p>Thành tiền: {{ number_format($item->price * $item->quantity, 0, ',', '.') }} đ</p>
            </article>
        @empty
            <p>Giỏ hàng đang trống.</p>
        @endforelse
        @if ($items->isNotEmpty())
            <p><strong>Tổng tiền hàng: {{ number_format($total, 0, ',', '.') }} đ</strong></p>
            <a href="{{ route('checkout.index') }}">Tiến hành đặt hàng</a>
        @endif
    </main>
</body>
</html>
