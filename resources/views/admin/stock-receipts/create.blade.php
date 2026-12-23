@extends('layouts.store')

@section('title', 'Nhập hàng | TAMIE')

@section('content')
    <a href="{{ route('admin.products.index') }}">Quay lại quản trị sản phẩm</a>
    <h1 class="admin-orders-title mt-3">Nhập hàng</h1>
    <p><strong>{{ $product->name }}</strong></p>

    @if ($errors->any())
        <ul class="alert alert-danger list-unstyled" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($variants->isEmpty())
        <p class="alert alert-warning">
            Hãy <a href="{{ route('admin.products.variants.index', $product) }}">thêm biến thể</a> trước khi nhập hàng.
        </p>
    @else
        <form method="POST" action="{{ route('admin.products.stock-receipts.preview', $product) }}">
            @csrf
            <div class="mb-3">
                <label for="receipt-unit-price" class="form-label">Đơn giá nhập (đồng/chiếc)</label>
                <input id="receipt-unit-price" name="unit_price" class="form-control w-auto" type="number"
                       min="1" max="4294967295" step="1" required aria-describedby="receipt-unit-price-help"
                       value="{{ old('unit_price', $unitPrice ?? $product->purchase_price) }}">
                <div id="receipt-unit-price-help" class="form-text">Áp dụng cho các biến thể nhập trong phiếu này.</div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Size</th>
                            <th scope="col">Màu</th>
                            <th scope="col" class="text-end">Tồn kho</th>
                            <th scope="col">Số lượng nhập</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($variants as $variant)
                            <tr>
                                <td>{{ $variant->size }}</td>
                                <td>{{ $variant->color }}</td>
                                <td class="text-end">{{ number_format($variant->stock, 0, ',', '.') }}</td>
                                <td>
                                    <label for="quantity-{{ $variant->id }}" class="visually-hidden">
                                        Số lượng nhập cho {{ $variant->size }}, {{ $variant->color }}
                                    </label>
                                    <input id="quantity-{{ $variant->id }}" name="quantities[{{ $variant->id }}]"
                                           class="form-control" type="number" min="0" max="4294967295" step="1"
                                           value="{{ old('quantities.'.$variant->id, $quantities[$variant->id] ?? '') }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-tamie mt-2">Kiểm tra phiếu nhập</button>
        </form>
    @endif

    @isset($draft)
        <dialog id="receipt-confirmation" aria-labelledby="receipt-confirmation-title"
                class="rounded border p-3 p-md-4 shadow" style="width: min(42rem, calc(100% - 2rem)); max-height: 90vh; overflow: auto;" open>
            <h2 id="receipt-confirmation-title" class="h5">Xác nhận phiếu nhập</h2>
            <p>{{ $product->name }}</p>
            @include('admin.stock-receipts.items', ['items' => $draft['items']])

            <p class="mb-1">Tổng số lượng <strong>{{ number_format($draft['total_quantity'], 0, ',', '.') }}</strong></p>
            <p>Tổng tiền <strong>{{ number_format($draft['total_amount'], 0, ',', '.') }} đ</strong></p>

            <div class="d-flex flex-wrap justify-content-end gap-2">
                <form method="dialog">
                    <button type="submit" class="btn btn-outline-dark">Sửa phiếu</button>
                </form>
                <form method="POST" action="{{ route('admin.products.stock-receipts.store', $product) }}">
                    @csrf
                    <input type="hidden" name="confirmation" value="{{ $confirmation }}">
                    <button type="submit" class="btn btn-tamie">Xác nhận nhập hàng</button>
                </form>
            </div>
        </dialog>
        <script>
            const receiptConfirmation = document.getElementById('receipt-confirmation');
            if (typeof receiptConfirmation.showModal === 'function') {
                receiptConfirmation.close();
                receiptConfirmation.showModal();
            }
        </script>
    @endisset
@endsection
