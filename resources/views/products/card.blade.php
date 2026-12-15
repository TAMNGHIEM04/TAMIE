<article class="product-card">
    <a href="{{ route('products.show', ['product' => $product->id]) }}">
        <div class="product-media">
            @if ($product->image)
                <img src="{{ asset('images/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy">
            @else
                <span>Chưa có ảnh</span>
            @endif
        </div>

        <h{{ $headingLevel }}>{{ $product->name }}</h{{ $headingLevel }}>
    </a>
    <p>{{ number_format($product->price, 0, ',', '.') }} đ</p>
</article>
