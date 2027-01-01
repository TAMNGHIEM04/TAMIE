@extends('layouts.store')

@section('title', $product->name . ' | TAMIE')

@section('content')
    <a href="{{ route('products.index') }}" class="d-inline-block mb-3">
        Quay lại bộ sưu tập
    </a>

    <div class="product-detail">
        <div>
            <div class="product-media">
                @if ($product->image)
                    <img src="{{ asset('images/' . $product->image) }}"
                         alt="{{ $product->name }}">
                @else
                    <span>Chưa có ảnh sản phẩm</span>
                @endif
            </div>

            @if ($product->images->isNotEmpty())
                <div class="product-gallery">
                    @foreach ($product->images as $photo)
                        <a href="{{ asset('images/' . $photo->filename) }}">
                            <img src="{{ asset('images/' . $photo->filename) }}"
                                 alt="{{ $product->name }} — ảnh {{ $loop->iteration + 1 }}"
                                 width="84" loading="lazy">
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="product-information">
            <h1>{{ $product->name }}</h1>

            <p class="product-price">
                {{ number_format($product->price, 0, ',', '.') }} đ
            </p>

            @error('variant_id')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror

            @error('quantity')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror

            @error('cart')
                <div class="alert alert-warning" role="alert">
                    <p class="mb-2">{{ $message }}</p>
                    <a class="btn btn-outline-dark btn-sm" href="{{ route('cart.index') }}">Về giỏ hàng</a>
                </div>
            @enderror

            @if (! $hasStock)
                <p class="alert alert-light border" role="status">Tạm hết hàng</p>
            @else
                <form action="{{ route('cart.store', ['product' => $product->id]) }}"
                      method="POST" class="product-purchase">
                    @csrf

                    <input id="variant" name="variant_id" type="hidden" data-previous="{{ old('variant_id') }}">

                    <div class="mb-3">
                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label for="product-size" class="form-label">Chọn size</label>
                                <select id="product-size" class="form-select" aria-describedby="stock-message" required>
                                    <option value="">Chọn size</option>
                                    @foreach ($product->variants->unique('size') as $variant)
                                        <option value="{{ $variant->size }}">{{ $variant->size }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="product-color" class="form-label">Chọn màu</label>
                                <select id="product-color" class="form-select" aria-describedby="stock-message" required disabled>
                                    <option value="">Chọn màu</option>
                                </select>
                            </div>
                        </div>
                        <p id="stock-message" class="form-text mb-0" role="status">
                            Hãy chọn size trước.
                        </p>
                    </div>

                    <div class="mb-4">
                        <label for="quantity" class="form-label">Số lượng</label>
                        <input id="quantity" name="quantity" type="number"
                               class="form-control quantity-field" min="1" step="1"
                               value="{{ old('quantity', 1) }}" required disabled>
                    </div>

                    @can('shop-as-customer')
                        <button id="add-to-cart" type="submit"
                                class="btn btn-tamie btn-lg w-100" disabled>
                            Thêm vào giỏ hàng
                        </button>
                    @endcan

                    @guest
                        <a href="{{ route('login') }}" class="btn btn-tamie btn-lg w-100">
                            Đăng nhập để mua hàng
                        </a>
                    @endguest
                </form>
            @endif

            @if ($product->description)
                <section class="product-description">
                    <h2 class="h5 mb-2">Mô tả sản phẩm</h2>
                    <p>{{ $product->description }}</p>
                </section>
            @endif
        </div>
    </div>

    @include('products.review-form')

    @if ($hasStock)
        <script>
            const variants = {{ Illuminate\Support\Js::from($product->variants->map->only(['id', 'size', 'color', 'stock'])->values()) }};
            const variantInput = document.getElementById('variant');
            const sizeSelect = document.getElementById('product-size');
            const colorSelect = document.getElementById('product-color');
            const quantityInput = document.getElementById('quantity');
            const stockMessage = document.getElementById('stock-message');
            const addToCartButton = document.getElementById('add-to-cart');

            function updateColors(previousColor) {
                const matches = variants.filter(variant => variant.size === sizeSelect.value);
                colorSelect.replaceChildren(new Option('Chọn màu', ''));
                colorSelect.disabled = matches.length === 0;

                for (const variant of matches) {
                    const label = variant.stock > 0 ? variant.color : `${variant.color} (Hết hàng)`;
                    colorSelect.add(new Option(label, variant.color));
                }

                colorSelect.value = matches.some(variant => variant.color === previousColor) ? previousColor : '';
            }

            function updateStock(resetQuantity = false) {
                const variant = variants.find(item => item.size === sizeSelect.value && item.color === colorSelect.value);
                const stock = Number(variant?.stock ?? 0);
                const inStock = stock > 0;

                variantInput.value = inStock ? variant.id : '';
                quantityInput.disabled = !inStock;

                if (resetQuantity) {
                    quantityInput.value = 1;
                }

                if (inStock) {
                    quantityInput.max = stock;
                    stockMessage.textContent = `Còn ${stock} chiếc.`;
                } else {
                    quantityInput.removeAttribute('max');
                    stockMessage.textContent = variant
                        ? 'Size và màu đã chọn đã hết hàng.'
                        : (sizeSelect.value ? 'Hãy chọn màu.' : 'Hãy chọn size trước.');
                }

                if (addToCartButton) {
                    addToCartButton.disabled = !inStock;
                }
            }

            sizeSelect.addEventListener('change', () => {
                updateColors(colorSelect.value);
                updateStock(true);
            });
            colorSelect.addEventListener('change', () => updateStock(true));

            const previousVariant = variants.find(variant => String(variant.id) === variantInput.dataset.previous);
            if (previousVariant) {
                sizeSelect.value = previousVariant.size;
            }
            updateColors(previousVariant?.color);
            updateStock();
        </script>
    @endif
@endsection
