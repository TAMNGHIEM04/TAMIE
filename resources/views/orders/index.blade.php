@extends('layouts.store')

@section('title', 'Đơn hàng của tôi | TAMIE')
@section('main-class', 'account-main')

@section('content')
    <div class="customer-orders-heading">
        <h1 class="admin-orders-title mb-0">Đơn hàng của tôi</h1>
        <a href="{{ route('products.index') }}" class="btn btn-outline-dark">Tiếp tục mua sắm</a>
    </div>

    <nav class="customer-orders-tabs" aria-label="Trạng thái đơn hàng">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('orders.index', $key === 'all' ? [] : ['status' => $key]) }}"
                @if ($status === $key) aria-current="page" @endif>
                {{ $label }} <span>{{ number_format($counts[$key] ?? 0, 0, ',', '.') }}</span>
            </a>
        @endforeach
    </nav>

    <div class="customer-orders-list">
        @forelse ($orders as $order)
            @php
                $preview = $orderPreviews->get($order->id);
                $firstProduct = $preview['items'][0] ?? null;
                $placedAt = $order->created_at
                    ? \Illuminate\Support\Carbon::parse($order->created_at)->setTimezone('Asia/Ho_Chi_Minh')
                    : null;
                $transferStatus = \App\Support\OrderTransfer::cancelledStatus($order);
            @endphp
            <article class="customer-order" aria-labelledby="customer-order-{{ $order->id }}">
                <header class="customer-order-header">
                    <div class="customer-order-reference">
                        <h2 id="customer-order-{{ $order->id }}">Đơn #{{ $order->id }}</h2>
                        @if ($placedAt)
                            <time class="text-body-secondary small" datetime="{{ $placedAt->toIso8601String() }}">{{ $placedAt->format('d/m/Y') }}</time>
                        @endif
                    </div>
                    <x-order-status :order="$order" :labels="$statusLabels" />
                </header>

                <div class="customer-order-body">
                    <div class="customer-order-product">
                        @if ($firstProduct)
                            <x-product-thumbnail :image="$firstProduct->image" />
                            <div>
                                <p class="customer-order-product-name">{{ $firstProduct->product_name }}</p>
                                @if ($preview['remaining'] > 0)
                                    <span class="small text-body-secondary">+{{ $preview['remaining'] }} sản phẩm khác</span>
                                @endif
                            </div>
                        @else
                            <span class="small text-body-secondary">Chưa có thông tin sản phẩm</span>
                        @endif
                    </div>

                    <div class="customer-order-total">
                        <span class="small text-body-secondary">Tổng tiền</span>
                        <strong>{{ number_format($order->total_amount, 0, ',', '.') }}&nbsp;đ</strong>
                        <span class="small text-body-secondary">{{ $order->payment_method === 'cod' ? 'Thanh toán khi nhận hàng' : 'Chuyển khoản QR' }}</span>
                        @if ($transferStatus && ! in_array($transferStatus, \App\Support\OrderTransfer::REFUND_STATUS_LABELS, true))
                            <span class="small customer-order-transfer">{{ $transferStatus === 'Cần đối soát' ? 'Đang đối soát chuyển khoản' : $transferStatus }}</span>
                        @elseif ($order->payment_method === 'bank_transfer' && $order->status !== 'cancelled'
                            && $order->transfer_reported_at && ! $order->transfer_verified_at)
                            <span class="small customer-order-transfer">Chờ xác nhận chuyển khoản</span>
                        @endif
                    </div>

                    <a class="btn btn-outline-dark btn-sm customer-order-action" href="{{ route('orders.show', $order->id) }}"
                        aria-label="Xem chi tiết đơn #{{ $order->id }}">Xem chi tiết</a>
                </div>
            </article>
        @empty
            <p class="panel customer-orders-empty">
                {{ $status === 'all' && $counts['all'] === 0 ? 'Bạn chưa có đơn hàng nào.' : 'Không có đơn hàng ở mục này.' }}
            </p>
        @endforelse
    </div>

    @if ($orders->hasPages() && $orders->isNotEmpty())
        <div class="customer-orders-pagination">
            <p class="small text-body-secondary mb-0">{{ $orders->firstItem() }}–{{ $orders->lastItem() }} / {{ $orders->total() }} đơn hàng</p>
            {{ $orders->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection
