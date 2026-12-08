@extends('layouts.store')

@section('title', 'Quản trị đơn #' . $order->id . ' | TAMIE')

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="d-inline-block mb-3">
        Quay lại quản trị đơn hàng
    </a>

    <h1 class="admin-orders-title">Đơn #{{ $order->id }}</h1>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Thông tin nhận hàng</h2>
                    <p class="mb-1">Người nhận: {{ $order->recipient_name }}</p>
                    <p class="mb-1">Điện thoại: {{ $order->recipient_phone }}</p>
                    <p class="mb-0">Địa chỉ: {{ $order->shipping_address }}</p>
                </div>
            </section>
        </div>

        <div class="col-12 col-md-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Trạng thái và thanh toán</h2>
                    <p class="mb-1">
                        Trạng thái: {{ $statusLabels[$order->status] ?? $order->status }}
                    </p>
                    <p class="mb-1">
                        Phương thức: {{ $order->payment_method === 'cod'
                            ? 'Thanh toán khi nhận hàng (COD)'
                            : 'Chuyển khoản qua QR' }}
                    </p>
                    @if ($order->payment_method === 'bank_transfer')
                        @if ($order->transfer_reservation_id)
                            <p>Nội dung chuyển khoản: TAMIE G{{ $order->transfer_reservation_id }}</p>
                        @endif
                        <p class="mb-0">
                            Đối soát: {{ $order->transfer_verified_at
                                ? 'Đã nhận đủ tiền'
                                : 'Chưa xác nhận' }}
                        </p>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <h2 class="h5">Sản phẩm đã đặt</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Sản phẩm</th>
                    <th scope="col">Size và màu</th>
                    <th scope="col">Số lượng</th>
                    <th scope="col" class="text-end">Đơn giá</th>
                    <th scope="col" class="text-end">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->size }} · {{ $item->color }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-end text-nowrap">
                            {{ number_format($item->unit_price, 0, ',', '.') }} đ
                        </td>
                        <td class="text-end text-nowrap">
                            {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} đ
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="text-end fs-5">
        <strong>Tổng đơn: {{ number_format($order->total_amount, 0, ',', '.') }} đ</strong>
    </p>
@endsection
