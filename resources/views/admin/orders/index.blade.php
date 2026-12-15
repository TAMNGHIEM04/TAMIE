@extends('layouts.store')

@section('title', 'Quản trị đơn hàng | TAMIE')

@section('content')
    <div class="admin-orders">
        <h1 class="admin-orders-title">Quản trị đơn hàng</h1>

        <section class="admin-orders-filters" aria-label="Phân loại và lọc đơn hàng">
            <nav class="admin-orders-tabs" aria-label="Trạng thái đơn hàng">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.orders.index', ($key === 'all' ? [] : ['status' => $key]) + $filters) }}"
                        @if ($status === $key) aria-current="page" @endif>
                        {{ $label }} <span>{{ number_format($counts[$key] ?? 0, 0, ',', '.') }}</span>
                    </a>
                @endforeach
            </nav>

            <form action="{{ route('admin.orders.index') }}" method="GET" class="admin-orders-form">
                @if ($status !== 'all')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <div class="admin-orders-search">
                    <label for="order-search" class="form-label">Tìm đơn hàng</label>
                    <input id="order-search" name="q" type="search" class="form-control" maxlength="255"
                        value="{{ $filters['q'] ?? '' }}" placeholder="Mã đơn, tên người nhận, số điện thoại">
                </div>
                <div class="admin-orders-payment">
                    <label for="order-payment" class="form-label">Thanh toán</label>
                    <select id="order-payment" name="payment" class="form-select">
                        <option value="">Tất cả</option>
                        <option value="cod" @selected(($filters['payment'] ?? '') === 'cod')>COD</option>
                        <option value="bank_transfer" @selected(($filters['payment'] ?? '') === 'bank_transfer')>QR</option>
                    </select>
                </div>
                <div class="admin-orders-dates">
                    <div>
                        <label for="order-from" class="form-label">Đặt từ ngày</label>
                        <input id="order-from" name="from" type="date" class="form-control"
                            value="{{ $filters['from'] ?? '' }}">
                    </div>
                    <div>
                        <label for="order-to" class="form-label">Đến ngày</label>
                        <input id="order-to" name="to" type="date" class="form-control"
                            value="{{ $filters['to'] ?? '' }}">
                    </div>
                </div>
                <div class="admin-orders-form-actions">
                    <button type="submit" class="btn btn-tamie">Lọc đơn</button>
                    <a href="{{ route('admin.orders.index', $statusQuery) }}" class="btn btn-outline-dark">Đặt lại</a>
                </div>
            </form>

            @if ($filterErrors->any())
                <ul class="admin-orders-errors" role="alert">
                    @foreach ($filterErrors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($orders->isEmpty())
            <p class="admin-orders-empty">Không tìm thấy đơn hàng phù hợp.</p>
        @else
            <div class="table-responsive admin-orders-results">
                <table class="table align-middle admin-orders-table" role="table" aria-label="Danh sách đơn hàng">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">Mã đơn</th>
                            <th scope="col" role="columnheader">Sản phẩm</th>
                            <th scope="col" role="columnheader">Người nhận</th>
                            <th scope="col" role="columnheader">Ngày đặt</th>
                            <th scope="col" role="columnheader">Tổng tiền</th>
                            <th scope="col" role="columnheader">Thanh toán</th>
                            <th scope="col" role="columnheader">Trạng thái</th>
                            <th scope="col" role="columnheader"><span class="visually-hidden">Chi tiết</span></th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($orders as $order)
                            @php($preview = $orderPreviews->get($order->id))
                            <tr role="row">
                                <td class="admin-orders-code" role="cell">
                                    <span class="admin-orders-cell-label" aria-hidden="true">Mã đơn</span>
                                    <strong>#{{ $order->id }}</strong>
                                </td>
                                <td role="cell">
                                    <span class="admin-orders-cell-label" aria-hidden="true">Sản phẩm</span>
                                    @if ($item = $preview['items'][0] ?? null)
                                        <div class="admin-orders-product">
                                            <x-product-thumbnail :image="$item->image" />
                                            <span class="visually-hidden">{{ $item->product_name }}</span>
                                            @if ($preview['remaining'] > 0)
                                                <span class="admin-orders-product-count">+{{ $preview['remaining'] }}<span class="visually-hidden"> sản phẩm khác</span></span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                                <td class="admin-orders-recipient" role="cell">
                                    <span class="admin-orders-cell-label" aria-hidden="true">Người nhận</span>
                                    <strong>{{ $order->recipient_name }}</strong>
                                    <span class="admin-orders-secondary">{{ $order->recipient_phone }}</span>
                                </td>
                                <td role="cell">
                                    <span class="admin-orders-cell-label" aria-hidden="true">Ngày đặt</span>
                                    @if ($order->placedAt)
                                        <time datetime="{{ $order->placedAt->toIso8601String() }}">
                                            {{ $order->placedAt->format('d/m/Y') }}
                                            <span class="admin-orders-secondary">{{ $order->placedAt->format('H:i') }}</span>
                                        </time>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                                <td class="admin-orders-amount" role="cell">
                                    <span class="admin-orders-cell-label" aria-hidden="true">Tổng tiền</span>
                                    <strong>{{ number_format($order->total_amount, 0, ',', '.') }}&nbsp;đ</strong>
                                </td>
                                <td role="cell">
                                    <span class="admin-orders-cell-label" aria-hidden="true">Thanh toán</span>
                                    <strong>{{ match ($order->payment_method) {
                                        'cod' => 'COD',
                                        'bank_transfer' => 'QR',
                                        default => $order->payment_method,
                                    } }}</strong>
                                    @if ($order->transferLabel)
                                        <span @class([
                                            'admin-orders-secondary',
                                            'admin-orders-transfer-attention' => $order->transferLabel === 'Cần đối soát',
                                        ])>{{ $order->transferLabel }}</span>
                                    @endif
                                </td>
                                <td role="cell">
                                    <span class="admin-orders-cell-label" aria-hidden="true">Trạng thái</span>
                                    <x-order-status :order="$order" :labels="$statusLabels" />
                                </td>
                                <td class="admin-orders-detail" role="cell">
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-outline-dark btn-sm"
                                        aria-label="Xem chi tiết đơn #{{ $order->id }}">Xem chi tiết</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-orders-pagination">
                <p class="small text-body-secondary mb-0">
                    {{ $orders->firstItem() }}–{{ $orders->lastItem() }} / {{ $orders->total() }} đơn hàng
                </p>
                {{ $orders->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
@endsection
