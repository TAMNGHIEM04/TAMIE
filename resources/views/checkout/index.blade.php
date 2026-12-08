<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đặt hàng | TAMIE</title>
    <link rel="stylesheet" href="{{ asset('css/tamie.css') }}">
</head>
<body>
    <main>
        <a href="{{ route('cart.index') }}">Quay lại giỏ hàng</a>
        <h1>Đặt hàng</h1>

        <h2>Sản phẩm trong đơn</h2>

        <ul>
            @foreach ($items as $item)
                <li>
                    {{ $item->name }} · Size {{ $item->size }} · {{ $item->color }}
                    · {{ $item->quantity }} chiếc
                    · {{ number_format($item->price * $item->quantity, 0, ',', '.') }} đ
                </li>
            @endforeach
        </ul>

        <p><strong>Tạm tính tiền hàng: {{ number_format($total, 0, ',', '.') }} đ</strong></p>

        <h2>Thông tin nhận hàng</h2>

        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('checkout.store') }}" method="POST">
            @csrf

            <p>
                <label for="recipient_name">Tên người nhận</label>
                <input id="recipient_name" name="recipient_name"
                    value="{{ old('recipient_name', auth()->user()->name) }}"
                    autocomplete="shipping name" required>
            </p>

            <p>
                <label for="recipient_phone">Số điện thoại</label>
                <input type="tel" id="recipient_phone" name="recipient_phone"
                    value="{{ old('recipient_phone') }}"
                    autocomplete="shipping tel" required>
            </p>

            <p>
                <label for="shipping_address">Địa chỉ nhận hàng</label>
                <textarea id="shipping_address" name="shipping_address"
                        rows="3" autocomplete="shipping street-address"
                        required>{{ old('shipping_address') }}</textarea>
            </p>

            <fieldset>
                <legend>Phương thức thanh toán</legend>

                <label>
                    <input type="radio" name="payment_method" value="cod" required
                        @checked(old('payment_method', 'cod') === 'cod')>
                    Thanh toán khi nhận hàng (COD)
                </label>

                @if (is_file(public_path('images/qr.jpg')))
                    <label>
                        <input type="radio" name="payment_method" value="bank_transfer"
                            @checked(old('payment_method') === 'bank_transfer')>
                        Chuyển khoản qua QR
                    </label>

                @endif
            </fieldset>

            <button type="submit">Xác nhận đặt hàng</button>
        </form>
    </main>
</body>
</html>