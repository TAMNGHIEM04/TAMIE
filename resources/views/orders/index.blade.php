<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đơn hàng của tôi | TAMIE</title>
    <link rel="stylesheet" href="{{ asset('css/tamie.css') }}">
</head>
<body>
    <main>
        <a href="/products">Tiếp tục mua sắm</a>
        <h1>Đơn hàng của tôi</h1>

        @forelse ($orders as $order)
            <article>
                <h2>
                    <a href="{{ route('orders.show', ['order' => $order->id]) }}">
                        Đơn #{{ $order->id }}
                    </a>
                </h2>
                <p>Trạng thái: {{ match ($order->status) {
                    'pending' => 'Chờ xác nhận',
                    'confirmed' => 'Đã xác nhận',
                    'shipping' => 'Đang giao',
                    'completed' => 'Hoàn thành',
                    'cancelled' => 'Đã hủy',
                    default => $order->status,
                } }}</p>
                <p>Tổng tiền: {{ number_format($order->total_amount, 0, ',', '.') }} đ</p>
            </article>
        @empty
            <p>Bạn chưa có đơn hàng nào.</p>
        @endforelse
    </main>
</body>
</html>