@extends('layouts.store')

@section('title', 'TAMIE | Thời trang nam và nữ')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <p class="eyebrow">Bộ sưu tập TAMIE</p>
            <h1>Phom dáng hiện đại, sắc màu tinh giản</h1>
            <p>Khám phá sơ mi, áo khoác và những thiết kế thể thao cho nam và nữ.</p>
            <a class="store-button" href="/products">Khám phá bộ sưu tập</a>
        </div>

        <div class="hero-media">
            <img src="{{ asset('images/somitrang.jpg') }}"
                 alt="Áo sơ mi trắng dáng cơ bản của TAMIE">
        </div>
    </section>
@endsection