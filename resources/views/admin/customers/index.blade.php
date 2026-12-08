@extends('layouts.store')

@section('title', 'Quản lý khách hàng | TAMIE')

@section('content')
    <a href="{{ route('admin.orders.index') }}">Quay lại quản trị đơn hàng</a>
    <h1 class="admin-orders-title mt-3">Quản lý khách hàng</h1>

    <form action="{{ route('admin.customers.index') }}" method="GET"
          class="row g-3 align-items-end mb-4">
        <div class="col-12 col-md-6">
            <label class="form-label" for="customer-search">Tên hoặc email</label>
            <input id="customer-search" name="q" type="search"
                   class="form-control" value="{{ $keyword }}">
        </div>

        <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-tamie">Tìm kiếm</button>

            @if ($keyword !== '')
                <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-dark">
                    Xóa bộ lọc
                </a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Mã khách</th>
                    <th scope="col">Họ tên</th>
                    <th scope="col">Email</th>
                    <th scope="col">Ngày đăng ký</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td>{{ $customer->id }}</td>
                        <td>{{ $customer->name }}</td>
                        <td>{{ $customer->email }}</td>
                        <td>{{ $customer->created_at?->format('d/m/Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">Không tìm thấy khách hàng phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $customers->links('pagination::bootstrap-5') }}
@endsection