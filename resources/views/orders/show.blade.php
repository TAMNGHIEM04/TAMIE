<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đơn #{{ $order->id }} | TAMIE</title>
    <link rel="stylesheet" href="{{ asset('css/tamie.css') }}">
</head>
<body>
    <main>
        <a href="{{ route('orders.index') }}">Quay lại danh sách đơn</a>
        <h1>Đơn #{{ $order->id }}</h1>

        <p>Trạng thái: {{ match ($order->status) {
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
            default => $order->status,
        } }}</p>
        <p>Thanh toán: {{ $order->payment_method === 'cod' ? 'Thanh toán khi nhận hàng (COD)' : $order->payment_method }}</p>
        @if ($order->status === 'cancelled'
            && $order->payment_method === 'bank_transfer'
            && $order->transfer_reported_at)
            <p>
                Nếu bạn đã chuyển khoản, hãy
                <a href="{{ route('chat.show') }}">liên hệ TAMIE</a>
                và cung cấp mã đơn #{{ $order->id }} để cửa hàng đối soát.
            </p>
        @endif
        <h2>Thông tin nhận hàng</h2>
        <p>Người nhận: {{ $order->recipient_name }}</p>
        <p>Số điện thoại: {{ $order->recipient_phone }}</p>
        <p>Địa chỉ: {{ $order->shipping_address }}</p>

        <h2>Sản phẩm đã đặt</h2>
        <ul>
            @foreach ($items as $item)
                <li>
                    {{ $item->product_name }} · Size {{ $item->size }} · {{ $item->color }}
                    · {{ $item->quantity }} chiếc
                    · {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} đ
                </li>
            @endforeach
        </ul>

        <p><strong>Tổng tiền: {{ number_format($order->total_amount, 0, ',', '.') }} đ</strong></p>
        @if (auth()->user()->role === 'customer' && $order->status === 'completed')
            @if ($alreadyReviewed)
                <p class="text-body-secondary mt-3">Đơn hàng này đã được đánh giá.</p>
            @else
                <a href="{{ route('orders.review.create', ['order' => $order->id]) }}"
                class="btn btn-tamie mt-3">
                    Viết đánh giá
                </a>
            @endif
        @endif
                @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif

        @error('cancel')
            <p role="alert">{{ $message }}</p>
        @enderror

        @if (in_array($order->status, ['pending', 'confirmed'], true))
            <form action="{{ route('orders.cancel', ['order' => $order->id]) }}"
                method="POST"
                onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?');">
                @csrf
                @method('PATCH')

                <button type="submit">Hủy đơn hàng</button>
            </form>
        @endif
    </main>
</body>
</html>