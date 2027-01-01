@extends('layouts.store')

@section('title', 'Bộ sưu tập | TAMIE')

@section('content')
    <section class="catalog">
        <h1>Bộ sưu tập TAMIE</h1>

        <div class="filter-panel mb-4">
            <form class="row g-3 align-items-end"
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
        </div>
        <div class="product-grid product-grid-catalog">
            @forelse ($products as $product)
                @include('products.card', ['headingLevel' => 2])
            @empty
                <p>Không tìm thấy sản phẩm phù hợp.</p>
            @endforelse
        </div>
    </section>
@endsection
