@extends('layouts.store')

@section('title', 'Thống kê doanh thu | TAMIE')

@section('content')
    <a href="{{ route('admin.orders.index') }}">Quay lại quản trị đơn hàng</a>
    <h1 class="admin-orders-title mt-3">Thống kê doanh thu</h1>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.revenue.index') }}" method="GET"
          class="row g-3 align-items-end mb-4">
        <div class="col-12 col-sm-5 col-lg-3">
            <label for="from" class="form-label">Từ ngày</label>
            <input id="from" name="from" type="date" class="form-control"
                   value="{{ old('from', $from) }}" required>
        </div>

        <div class="col-12 col-sm-5 col-lg-3">
            <label for="to" class="form-label">Đến ngày</label>
            <input id="to" name="to" type="date" class="form-control"
                   value="{{ old('to', $to) }}" required>
        </div>

        <div class="col-12 col-lg-auto">
            <button type="submit" class="btn btn-tamie">Xem thống kê</button>
        </div>
    </form>

    @if ($report !== null)
        @if ($report->order_count > 0)
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <article class="card admin-order-card h-100">
                        <div class="card-body">
                            <h2 class="h5">Số đơn hoàn thành</h2>
                            <p class="fs-3 fw-semibold mb-0">{{ $report->order_count }}</p>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-md-6">
                    <article class="card admin-order-card h-100">
                        <div class="card-body">
                            <h2 class="h5">Tổng doanh thu</h2>
                            <p class="fs-3 fw-semibold mb-0">
                                {{ number_format($report->revenue, 0, ',', '.') }} đ
                            </p>
                        </div>
                    </article>
                </div>
            </div>
        @else
            <p class="alert alert-light border" role="status">
                Không có đơn hoàn thành trong khoảng ngày đã chọn. Doanh thu: 0 đ.
            </p>
        @endif
    @endif
@endsection