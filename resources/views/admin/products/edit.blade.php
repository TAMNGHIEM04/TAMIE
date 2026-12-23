@extends('layouts.store')

@section('title', 'Sửa sản phẩm | TAMIE')

@section('content')
    <div class="product-editor">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="admin-orders-title mb-2">Sửa sản phẩm</h1>
                <p class="text-body-secondary mb-0">
                    {{ $product->name }} · Mã #{{ $product->id }}
                </p>
            </div>

            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-dark">
                Về danh sách sản phẩm
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-12 col-md-7">
                <section class="card product-editor-panel">
                    <div class="card-body p-3 p-lg-4">
                        <h2 class="h5 mb-4">Thông tin sản phẩm</h2>

                        <form action="{{ route('admin.products.update', ['product' => $product->id]) }}"
                              method="POST">
                            @csrf
                            @method('PATCH')

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="product-name" class="form-label">Tên sản phẩm</label>
                                    <input id="product-name" name="name" class="form-control"
                                           value="{{ old('name', $product->name) }}"
                                           maxlength="255" required>
                                </div>

                                <div class="col-12">
                                    <label for="product-category" class="form-label">Danh mục</label>
                                    <select id="product-category" name="category_id"
                                            class="form-select" required>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}"
                                                    @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label for="product-purchase-price" class="form-label">Giá nhập tham chiếu</label>
                                    <div class="input-group">
                                        <input id="product-purchase-price" name="purchase_price" type="number"
                                               class="form-control" min="1" max="4294967295" step="1"
                                               value="{{ $purchasePriceLocked ? $product->purchase_price : old('purchase_price', $product->purchase_price) }}"
                                               aria-describedby="purchase-price-help"
                                               @readonly($purchasePriceLocked)
                                               @required(! $purchasePriceLocked && $product->purchase_price !== null)>
                                        <span class="input-group-text">VND</span>
                                    </div>
                                    <div id="purchase-price-help" class="form-text">
                                        {{ $purchasePriceLocked
                                            ? 'Giá tham chiếu đã được lưu. Nhập đơn giá thực tế trên từng phiếu nhập.'
                                            : 'Dùng để gợi ý đơn giá trên phiếu nhập. Có thể nhập giá thực tế khác khi lập phiếu.' }}
                                    </div>
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label for="product-price" class="form-label">Giá bán</label>
                                    <div class="input-group">
                                        <input id="product-price" name="price" type="number"
                                               class="form-control" min="1" step="1"
                                               value="{{ old('price', $product->price) }}" required>
                                        <span class="input-group-text">VND</span>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="product-description" class="form-label">
                                        Mô tả sản phẩm
                                    </label>
                                    <textarea id="product-description" name="description"
                                              class="form-control" rows="8"
                                              maxlength="5000">{{ old('description', $product->description) }}</textarea>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end border-top mt-4 pt-3">
                                <button type="submit" class="btn btn-tamie">
                                    Lưu thay đổi
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>

            <div class="col-12 col-md-5 product-editor-gallery">
                @include('admin.products.images')
            </div>
        </div>
    </div>
@endsection
