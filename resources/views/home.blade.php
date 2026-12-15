@extends('layouts.store')

@section('title', 'TAMIE | Thời trang nam và nữ')
@section('main-class', 'home-main')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <p class="eyebrow">Bộ sưu tập TAMIE</p>
            <h1 class="hero-title">Phom dáng hiện&nbsp;đại, sắc&nbsp;màu tinh&nbsp;giản</h1>
            <p>Khám phá sơ mi, áo khoác và những thiết kế thể thao cho nam và nữ.</p>
            <a class="store-button" href="/products">Khám phá bộ sưu tập</a>
        </div>

        <picture class="hero-media">
            <img src="{{ asset('images/tamie-demo-outer-10-1.webp') }}" alt="Áo khoác trắng của TAMIE"
                 width="720" height="900" fetchpriority="high">
        </picture>
    </section>

    @if ($featuredProducts->isNotEmpty())
        <section class="home-featured" aria-labelledby="home-featured-title">
            <h2 id="home-featured-title">Sản phẩm nổi bật</h2>
            <div class="product-grid">
                @foreach ($featuredProducts as $product)
                    @include('products.card', ['headingLevel' => 3])
                @endforeach
            </div>
        </section>
    @endif
@endsection
