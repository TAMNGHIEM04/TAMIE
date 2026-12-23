@extends('layouts.store')

@section('title', 'Quản trị sản phẩm | TAMIE')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 id="admin-products-title" class="admin-orders-title mb-0">Quản trị sản phẩm</h1>
        <a href="{{ route('admin.products.create') }}" class="btn btn-tamie">
            Thêm sản phẩm
        </a>
    </div>

    @if (session('success'))
        <p class="alert alert-success" role="status">
            {{ session('success') }}
        </p>
    @endif

    @if (session('warning'))
        <p class="alert alert-warning" role="alert">
            {{ session('warning') }}
        </p>
    @endif
    @error('product')
        <p class="alert alert-warning" role="alert">{{ $message }}</p>
    @enderror

    <div class="filter-panel mb-4">
        <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-lg-4">
                <label for="product-search" class="form-label">Tìm theo tên sản phẩm</label>
                <input id="product-search" name="q" type="search" class="form-control" value="{{ $keyword }}">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-dark">Tìm kiếm</button>
                @if ($keyword !== '')
                    <a href="{{ route('admin.products.index') }}" class="btn btn-link text-body-secondary">Xóa từ khóa</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="admin-products-title">
        <table class="table align-middle admin-products-table" role="table" aria-label="Danh sách sản phẩm">
            <thead class="table-light" role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Ảnh</th>
                    <th scope="col" role="columnheader">Tên sản phẩm</th>
                    <th scope="col" role="columnheader">Danh mục</th>
                    <th scope="col" role="columnheader" class="text-end">Giá nhập tham chiếu</th>
                    <th scope="col" role="columnheader" class="text-end">Giá bán</th>
                    <th scope="col" role="columnheader">Thao tác</th>
                </tr>
            </thead>

            <tbody role="rowgroup">
                @forelse ($products as $product)
                    <tr role="row">
                        <td role="cell" class="admin-products-image-cell">
                            @if ($product->image)
                                <img src="{{ asset('images/' . $product->image) }}"
                                     alt="" width="64" class="admin-product-image" loading="lazy">
                            @else
                                <span class="text-body-secondary">Chưa có ảnh</span>
                            @endif
                        </td>

                        <td role="cell" class="admin-products-name">
                            <a href="{{ route('products.show', ['product' => $product->id]) }}">
                                {{ $product->name }}
                            </a>
                        </td>

                        <td role="cell" class="admin-products-category">{{ $product->category?->name ?? 'Chưa có danh mục' }}</td>

                        <td role="cell" class="admin-products-price text-md-end text-nowrap">
                            <span class="admin-products-mobile-label" aria-hidden="true">Giá nhập tham chiếu</span>
                            @if ($product->purchase_price === null)
                                <span class="text-body-secondary">Chưa cập nhật</span>
                            @else
                                {{ number_format($product->purchase_price, 0, ',', '.') }} đ
                            @endif
                        </td>

                        <td role="cell" class="admin-products-price text-md-end text-nowrap">
                            <span class="admin-products-mobile-label" aria-hidden="true">Giá bán</span>
                            {{ number_format($product->price, 0, ',', '.') }} đ
                        </td>

                        <td role="cell" class="admin-products-actions">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="{{ route('admin.products.edit', ['product' => $product->id]) }}"
                                    class="btn btn-outline-dark btn-sm">Sửa</a>
                                <a href="{{ route('admin.products.variants.index', ['product' => $product->id]) }}"
                                    class="btn btn-outline-dark btn-sm">
                                    Biến thể và tồn kho
                                </a>
                                <a href="{{ route('admin.products.stock-receipts.create', $product) }}"
                                    class="btn btn-outline-dark btn-sm">Nhập hàng</a>
                                <form action="{{ route('admin.products.destroy', ['product' => $product->id]) }}"
                                      method="POST"
                                      onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này?');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr role="row">
                        <td role="cell" class="admin-products-empty" colspan="6">{{ $keyword === '' ? 'Chưa có sản phẩm.' : 'Không tìm thấy sản phẩm phù hợp.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
