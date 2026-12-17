@extends('layouts.store')

@section('title', 'Đơn #' . $order->id . ' | TAMIE')

@section('content')
    <a href="{{ route('orders.index') }}">Quay lại danh sách đơn</a>
    <header class="customer-orders-heading mt-3">
        <div>
            <h1 class="admin-orders-title mb-1">Đơn #{{ $order->id }}</h1>
            @if ($order->created_at)
                @php($placedAt = \Illuminate\Support\Carbon::parse($order->created_at)->setTimezone('Asia/Ho_Chi_Minh'))
                <time class="text-body-secondary small" datetime="{{ $placedAt->toIso8601String() }}">Đặt ngày {{ $placedAt->format('d/m/Y H:i') }}</time>
            @endif
        </div>
        <div class="customer-order-detail-status">
            <x-order-status :order="$order" :labels="$statusLabels" />
            <span class="text-body-secondary small">{{ $order->payment_method === 'cod' ? 'Thanh toán khi nhận hàng (COD)' : 'Chuyển khoản qua QR' }}</span>
        </div>
    </header>

    @if ($transferStatus === 'Chờ hoàn tiền')
        <p class="alert alert-info">Cửa hàng đã xác nhận nhận tiền và đang xử lý hoàn tiền.</p>
    @elseif ($transferStatus === 'Đã hoàn tiền')
        <p class="alert alert-success">Cửa hàng đã xác nhận hoàn tiền.</p>
    @elseif (in_array($transferStatus, ['Cần đối soát', 'Chưa nhận tiền'], true))
        <p class="alert alert-warning">
            <strong>{{ $transferStatus }}.</strong>
            {{ $transferStatus === 'Chưa nhận tiền' ? 'Cửa hàng chưa ghi nhận khoản chuyển.' : 'Cửa hàng đang đối soát khoản chuyển.' }}
            Nếu bạn đã chuyển khoản, hãy
            <a href="{{ route('chat.show') }}">liên hệ TAMIE</a>
            và cung cấp mã đơn #{{ $order->id }} để cửa hàng đối soát.
        </p>
    @endif

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    @error('cancel')
        <p class="alert alert-warning" role="alert">{{ $message }}</p>
    @enderror

    <div class="order-detail">
        <section class="panel">
            <h2 class="h5">Sản phẩm đã đặt</h2>
            @include('orders.items')

            <p class="summary-total text-sm-end"><strong>Tổng tiền: {{ number_format($order->total_amount, 0, ',', '.') }} đ</strong></p>
            @if (auth()->user()->role === 'customer' && $order->status === 'completed')
                @if ($hasReviewableProducts)
                    <a href="{{ route('orders.review.create', ['order' => $order->id]) }}"
                       class="btn btn-tamie mt-3">
                        Viết đánh giá
                    </a>
                @else
                    <p class="text-body-secondary mt-3">Đã đánh giá tất cả sản phẩm trong đơn hàng này.</p>
                @endif
            @endif
            @if (in_array($order->status, ['pending', 'confirmed'], true))
                <form action="{{ route('orders.cancel', ['order' => $order->id]) }}"
                    method="POST" class="mt-3"
                    onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?');">
                    @csrf
                    @method('PATCH')

                    <button class="btn btn-outline-dark" type="submit">Hủy đơn hàng</button>
                </form>
            @endif
        </section>
        <aside class="panel summary-panel">
            <h2 class="h5 mt-0 mb-3">Thông tin nhận hàng</h2>
            <dl class="customer-order-address">
                <div>
                    <dt>Người nhận</dt>
                    <dd>{{ $order->recipient_name }}</dd>
                </div>
                <div>
                    <dt>Số điện thoại</dt>
                    <dd>{{ $order->recipient_phone }}</dd>
                </div>
                <div>
                    <dt>Địa chỉ</dt>
                    <dd>{{ $order->shipping_address }}</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
