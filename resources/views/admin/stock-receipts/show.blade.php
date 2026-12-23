@extends('layouts.store')

@section('title', 'Chi tiết phiếu nhập | TAMIE')

@section('content')
    <a href="{{ route('admin.stock-receipts.index') }}">Quay lại lịch sử nhập hàng</a>
    <h1 class="admin-orders-title mt-3">Phiếu nhập #{{ $receipt->id }}</h1>

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    <dl class="row">
        <dt class="col-sm-3 col-lg-2">Sản phẩm</dt>
        <dd class="col-sm-9 col-lg-10">{{ $receipt->product_name }}</dd>
        <dt class="col-sm-3 col-lg-2">Người lập</dt>
        <dd class="col-sm-9 col-lg-10">{{ $receipt->receiver }}</dd>
        <dt class="col-sm-3 col-lg-2">Thời gian nhập</dt>
        <dd class="col-sm-9 col-lg-10">{{ \Illuminate\Support\Carbon::parse($receipt->received_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</dd>
    </dl>

    @include('admin.stock-receipts.items', ['showLotBalance' => true])

    <p class="mb-1">Tổng số lượng <strong>{{ number_format($receipt->total_quantity, 0, ',', '.') }}</strong></p>
    <p>Tổng tiền <strong>{{ number_format($receipt->total_amount, 0, ',', '.') }} đ</strong></p>

    <a href="{{ route('admin.products.variants.index', $receipt->product_id) }}" class="btn btn-outline-dark">
        Xem tồn kho sản phẩm
    </a>
@endsection
