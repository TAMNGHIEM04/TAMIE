@extends('layouts.store')

@section('title', 'Thêm sản phẩm | TAMIE')

@section('content')
    <a href="{{ route('admin.products.index') }}">Quay lại danh sách sản phẩm</a>
    <h1 class="admin-orders-title mt-3">Thêm sản phẩm</h1>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($categories->isEmpty())
        <div class="alert alert-warning">
            <a href="{{ route('admin.categories.index') }}">Tạo danh mục</a>
            trước khi thêm sản phẩm.
        </div>
    @else
        <div class="panel">
            <form action="{{ route('admin.products.store') }}" method="POST"
                  enctype="multipart/form-data" class="row g-3">
                @csrf

                <div class="col-12 col-md-7">
                    <label for="name" class="form-label">Tên sản phẩm</label>
                    <input id="name" name="name" class="form-control"
                        value="{{ old('name') }}" maxlength="255" required>
                </div>

                <div class="col-12 col-md-5">
                    <label for="category_id" class="form-label">Danh mục</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">Chọn danh mục</option>

                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}"
                                    @selected((string) old('category_id') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6">
                    <label for="purchase_price" class="form-label">Giá nhập tham chiếu (VND)</label>
                    <input id="purchase_price" name="purchase_price" type="number"
                           min="1" max="4294967295" step="1" class="form-control"
                           value="{{ old('purchase_price') }}" aria-describedby="purchase-price-help" required>
                    <div id="purchase-price-help" class="form-text">Dùng để gợi ý đơn giá khi lập phiếu nhập. Mỗi phiếu có thể ghi đơn giá thực tế khác.</div>
                </div>

                <div class="col-12 col-sm-6">
                    <label for="price" class="form-label">Giá bán (VND)</label>
                    <input id="price" name="price" type="number" min="1" step="1"
                           class="form-control" value="{{ old('price') }}" required>
                </div>

                <div class="col-12">
                    <label for="images" class="form-label">Ảnh sản phẩm</label>
                    <input id="images" name="images[]" type="file"
                        class="form-control" accept="image/jpeg,image/png,image/webp"
                        aria-describedby="image-help" multiple required>

                    <div id="image-help" class="form-text">
                        Có thể chọn nhiều ảnh. Ảnh đầu dùng làm ảnh đại diện.
                        JPG, PNG hoặc WebP, tối đa 4 MB mỗi ảnh.
                    </div>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Mô tả sản phẩm</label>
                    <textarea id="description" name="description" class="form-control"
                              rows="5" maxlength="5000" required>{{ old('description') }}</textarea>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-tamie">Lưu sản phẩm</button>
                </div>
            </form>
        </div>
    @endif
@endsection
