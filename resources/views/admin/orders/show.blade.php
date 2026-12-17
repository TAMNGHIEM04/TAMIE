@extends('layouts.store')

@section('title', 'Quản trị đơn #' . $order->id . ' | TAMIE')

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="d-inline-block mb-3">
        Quay lại quản trị đơn hàng
    </a>

    <h1 class="admin-orders-title">Đơn #{{ $order->id }}</h1>

    @if (session('notice'))
        <p class="alert alert-light border" role="status">{{ session('notice') }}</p>
    @endif
    @error('received_amount')
        <p class="alert alert-warning" role="alert">{{ $message }}</p>
    @enderror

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
                        Trạng thái: <x-order-status :order="$order" :labels="$statusLabels" />
                    </p>
                    <p class="mb-1">
                        Phương thức: {{ $order->payment_method === 'cod'
                            ? 'Thanh toán khi nhận hàng (COD)'
                            : 'Chuyển khoản qua QR' }}
                    </p>
                    @if ($order->payment_method === 'bank_transfer')
                        <p class="mb-1">Nội dung chuyển khoản: TAMIE {{ $order->transfer_reservation_id ? 'G'.$order->transfer_reservation_id : 'KH'.$order->user_id }}</p>
                        <p class="mb-1">Khách báo chuyển lúc: {{ $order->transfer_reported_at
                            ? \Illuminate\Support\Carbon::parse($order->transfer_reported_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')
                            : 'Chưa báo' }}</p>
                        <p class="mb-1">
                            Đối soát: {{ $order->transfer_verified_at ? 'Đã nhận tiền' : ($transferStatus ?? 'Chưa xác nhận') }}
                        </p>
                        @if ($transferReceivedAmount !== null)
                            <p class="mb-1">Đã thu {{ number_format($transferReceivedAmount, 0, ',', '.') }} đ
                                lúc {{ \Illuminate\Support\Carbon::parse($order->transfer_verified_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
                            </p>
                        @endif
                        @if ($order->refunded_at)
                            <p class="mb-0">Đã hoàn {{ number_format($transferReceivedAmount, 0, ',', '.') }} đ
                                lúc {{ \Illuminate\Support\Carbon::parse($order->refunded_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
                            </p>
                        @endif
                    @elseif ($order->completed_at)
                        <p class="mb-0">Đã thu {{ number_format($order->total_amount, 0, ',', '.') }} đ
                            lúc {{ \Illuminate\Support\Carbon::parse($order->completed_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
                        </p>
                    @endif

                    @if ($transferStatus === 'Chờ hoàn tiền')
                        <form action="{{ route('admin.orders.confirm-refund', $order->id) }}" method="POST" class="mt-3"
                              onsubmit="return confirm('Bạn đã chuyển trả đủ số tiền thực nhận cho khách chưa?');">
                            @csrf
                            @method('PATCH')

                            <p class="small text-body-secondary">Chuyển trả số tiền đã thu cho khách trước khi xác nhận trên web.</p>
                            <button class="btn btn-tamie" type="submit">Xác nhận đã hoàn tiền</button>
                        </form>
                    @elseif (in_array($transferStatus, ['Cần đối soát', 'Chưa nhận tiền'], true))
                        <form action="{{ route('admin.orders.reconcile-cancelled-transfer', $order->id) }}" method="POST" class="mt-3">
                            @csrf
                            @method('PATCH')

                            <label for="received_amount" class="form-label">Số tiền thực nhận (VND)</label>
                            <input id="received_amount" name="received_amount" type="number" min="0" max="999999999999999"
                                   step="1" class="form-control" value="{{ old('received_amount') }}"
                                   aria-describedby="received-amount-help" required>
                            <p id="received-amount-help" class="form-text">Kiểm tra tài khoản nhận tiền và nhập 0 nếu chưa thấy khoản chuyển.</p>
                            <button class="btn btn-tamie" type="submit">Ghi nhận kết quả đối soát</button>
                        </form>
                    @elseif ($order->payment_method === 'bank_transfer'
                        && $order->status === 'pending'
                        && $order->transfer_reported_at
                        && ! $order->transfer_verified_at)
                        <form action="{{ route('admin.orders.verify-transfer', $order->id) }}" method="POST" class="mt-3">
                            @csrf
                            @method('PATCH')

                            <button class="btn btn-tamie" type="submit">Xác nhận đã nhận đủ tiền</button>
                        </form>
                    @elseif ($actionLabel && ($order->payment_method === 'cod' || $order->transfer_verified_at))
                        <form action="{{ route('admin.orders.advance', [
                            'order' => $order->id,
                            'expectedStatus' => $order->status,
                        ]) }}" method="POST" class="mt-3">
                            @csrf
                            @method('PATCH')

                            <button class="btn btn-tamie" type="submit">{{ $actionLabel }}</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <h2 class="h5">Sản phẩm đã đặt</h2>
    @include('orders.items', ['showCosts' => true])

    <p class="text-end fs-5">
        <strong>Tổng đơn: {{ number_format($order->total_amount, 0, ',', '.') }} đ</strong>
    </p>
@endsection
