@extends('layouts.store')

@section('title', 'Quản trị đơn hàng | TAMIE')

@section('content')
    <h1 class="admin-orders-title">Quản trị đơn hàng</h1>
    
    @if (session('notice'))
        <p class="alert alert-light border" role="status">
            {{ session('notice') }}
        </p>
    @endif

    <div class="row g-4">
        <form action="{{ route('admin.orders.index') }}" method="GET"
            class="row g-3 align-items-end mb-4">
            <div class="col-12 col-md-6">
                <label for="order-search" class="form-label">Tìm theo mã đơn hoặc tên người nhận</label>
                <input id="order-search" name="q" type="search" class="form-control"
                    value="{{ $keyword }}" placeholder="Ví dụ #2 hoặc Nguyễn Văn An">
            </div>

            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-tamie">Tìm đơn</button>
                @if ($keyword !== '')
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-dark">
                        Xóa tìm kiếm
                    </a>
                @endif
            </div>
        </form>
        @forelse ($orders as $order)
            <div class="col-12 col-xl-6">
                <article class="card admin-order-card h-100">
                    <div class="card-body">
                        <h2 class="card-title">Đơn #{{ $order->id }}</h2>
                        <a href="{{ route('admin.orders.show', ['order' => $order->id]) }}"
                            class="btn btn-outline-dark btn-sm mb-3">
                                Xem chi tiết
                            </a>
                        <p>Người nhận: {{ $order->recipient_name }}</p>
                        <p>Điện thoại: {{ $order->recipient_phone }}</p>
                        <p>Địa chỉ: {{ $order->shipping_address }}</p>
                        <p>
                            Tổng tiền:
                            <strong>{{ number_format($order->total_amount, 0, ',', '.') }} đ</strong>
                        </p>
                        <p>Trạng thái: {{ $statusLabels[$order->status] ?? $order->status }}</p>

                        @if ($order->payment_method === 'bank_transfer')
                            @if ($order->transfer_reservation_id)
                                <p>Nội dung chuyển khoản: TAMIE G{{ $order->transfer_reservation_id }}</p>
                            @endif
                            <hr>

                            <p>Nội dung chuyển khoản: TAMIE KH{{ $order->user_id }}</p>
                            <p>Khách báo chuyển lúc: {{ $order->transfer_reported_at ?? 'Chưa báo' }}</p>
                            <p>Đối soát: {{ $order->transfer_verified_at ? 'Đã nhận đủ tiền' : 'Chưa xác nhận' }}</p>

                            @if ($order->status === 'pending' && $order->transfer_reported_at && ! $order->transfer_verified_at)
                                <form action="{{ route('admin.orders.verify-transfer', ['order' => $order->id]) }}"
                                      method="POST">
                                    @csrf
                                    @method('PATCH')

                                    <button class="btn btn-tamie" type="submit">
                                        Xác nhận đã nhận đủ tiền
                                    </button>
                                </form>
                            @endif
                        @endif

                        @if (isset($actionLabels[$order->status])
                            && ($order->payment_method === 'cod' || $order->transfer_verified_at))
                            <form action="{{ route('admin.orders.advance', [
                                      'order' => $order->id,
                                      'expectedStatus' => $order->status,
                                  ]) }}" method="POST">
                                @csrf
                                @method('PATCH')

                                <button class="btn btn-tamie" type="submit">
                                    {{ $actionLabels[$order->status] }}
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <p class="alert alert-light border mb-0">Chưa có đơn hàng.</p>
            </div>
        @endforelse
    </div>
    <div class="mt-4">
        {{ $orders->links('pagination::bootstrap-5') }}
    </div>
@endsection
