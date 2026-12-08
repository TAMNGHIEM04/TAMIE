@extends('layouts.store')

@section('title', 'Bộ sưu tập | TAMIE')

@section('content')
    <section class="catalog">
        <h1>Bộ sưu tập TAMIE</h1>

        <form class="row g-3 align-items-end mb-4"
            action="{{ route('products.index') }}" method="GET">
            <div class="col-12 col-md-5">
                <label class="form-label" for="q">Tìm sản phẩm</label>
                <input class="form-control" type="search" id="q" name="q"
                    value="{{ $keyword }}">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label" for="category_id">Danh mục</label>
                <select class="form-select" id="category_id" name="category_id">
                    <option value="">Tất cả</option>

                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                                @selected($selectedCategory === (int) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-auto">
                <button class="btn btn-tamie" type="submit">Tìm và lọc</button>
            </div>
        </form>
        <div class="product-grid">
            @forelse ($products as $product)
                <article class="product-card">
                    <a href="{{ route('products.show', ['product' => $product->id]) }}">
                        <div class="product-media">
                            @if ($product->image)
                                <img src="{{ asset('images/' . $product->image) }}"
                                     alt="{{ $product->name }}" loading="lazy">
                            @else
                                <span>Chưa có ảnh</span>
                            @endif
                        </div>

                        <h2>{{ $product->name }}</h2>
                    </a>

                    <p>{{ number_format($product->price, 0, ',', '.') }} đ</p>
                </article>
            @empty
                <p>Không tìm thấy sản phẩm phù hợp.</p>
            @endforelse
        </div>
    </section>
@endsection