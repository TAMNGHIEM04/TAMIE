@extends('layouts.store')

@section('title', 'Quản trị sản phẩm | TAMIE')

@section('content')
    <h1 class="admin-orders-title">Quản trị sản phẩm</h1>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.products.create') }}" class="btn btn-tamie">
            Thêm sản phẩm
        </a>

        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-dark">
            Quản trị danh mục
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

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Ảnh</th>
                    <th scope="col">Tên sản phẩm</th>
                    <th scope="col">Danh mục</th>
                    <th scope="col" class="text-end">Giá bán</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            @if ($product->image)
                                <img src="{{ asset('images/' . $product->image) }}"
                                     alt="" width="64" loading="lazy">
                            @else
                                <span class="text-body-secondary">Chưa có ảnh</span>
                            @endif
                        </td>

                        <td>
                            <a href="{{ route('products.show', ['product' => $product->id]) }}">
                                {{ $product->name }}
                            </a>
                        </td>

                        <td>{{ $product->category?->name ?? 'Chưa có danh mục' }}</td>

                        <td class="text-end text-nowrap">
                            {{ number_format($product->price, 0, ',', '.') }} đ
                        </td>

                        <td>
                            <form action="{{ route('admin.products.destroy', ['product' => $product->id]) }}"
                                  method="POST"
                                  onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này?');">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    Xóa
                                </button>
                                <a href="{{ route('admin.products.edit', ['product' => $product->id]) }}"
                                    class="btn btn-outline-dark btn-sm mb-2">Sửa</a>
                                <a href="{{ route('admin.products.variants.index', ['product' => $product->id]) }}"
                                    class="btn btn-outline-dark btn-sm mb-2">
                                    Biến thể và tồn kho
                                </a>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">Chưa có sản phẩm.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
