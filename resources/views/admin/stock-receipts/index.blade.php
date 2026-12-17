@extends('layouts.store')

@section('title', 'Lịch sử nhập hàng | TAMIE')

@section('content')
    <a href="{{ route('admin.products.index') }}">Quay lại quản trị sản phẩm</a>
    <h1 class="admin-orders-title mt-3">Lịch sử nhập hàng</h1>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Mã phiếu</th>
                    <th scope="col">Thời gian nhập</th>
                    <th scope="col">Sản phẩm</th>
                    <th scope="col">Người lập</th>
                    <th scope="col" class="text-end">Số lượng</th>
                    <th scope="col" class="text-end">Tổng tiền</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($receipts as $receipt)
                    <tr>
                        <td>
                            <a href="{{ route('admin.stock-receipts.show', $receipt->id) }}">#{{ $receipt->id }}</a>
                        </td>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($receipt->received_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                        <td>{{ $receipt->product_name }}</td>
                        <td>{{ $receipt->receiver }}</td>
                        <td class="text-end">{{ number_format($receipt->total_quantity, 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">{{ number_format($receipt->total_amount, 0, ',', '.') }} đ</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Chưa có phiếu nhập hàng.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($receipts->hasPages() && $receipts->isNotEmpty())
        <div class="admin-orders-pagination">
            <p class="small text-body-secondary mb-0">
                {{ $receipts->firstItem() }}–{{ $receipts->lastItem() }} / {{ $receipts->total() }} phiếu nhập
            </p>
            {{ $receipts->onEachSide(1)->links('components.pagination') }}
        </div>
    @endif
@endsection
