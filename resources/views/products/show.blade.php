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

                    <div class="mb-3">
                        <label for="variant" class="form-label">Size và màu</label>
                        <select id="variant" name="variant_id" class="form-select"
                                aria-describedby="stock-message" required>
                            <option value="">Chọn size và màu</option>

                            @foreach ($product->variants as $variant)
                                <option value="{{ $variant->id }}"
                                        data-stock="{{ $variant->stock }}"
                                        @selected((string) old('variant_id') === (string) $variant->id)
                                        @disabled($variant->stock <= 0)>
                                    Size {{ $variant->size }} – {{ $variant->color }}
                                    {{ $variant->stock <= 0 ? ' (Hết hàng)' : '' }}
                                </option>
                            @endforeach
                        </select>

                        <p id="stock-message" class="form-text mb-0" role="status">
                            Hãy chọn size và màu trước.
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
            const variantSelect = document.getElementById('variant');
            const quantityInput = document.getElementById('quantity');
            const stockMessage = document.getElementById('stock-message');
            const addToCartButton = document.getElementById('add-to-cart');

            function updateStock(resetQuantity = false) {
                const option = variantSelect.selectedOptions[0];
                const stock = Number(option?.dataset.stock ?? 0);
                const inStock = stock > 0;

                quantityInput.disabled = !inStock;

                if (resetQuantity) {
                    quantityInput.value = 1;
                }

                if (inStock) {
                    quantityInput.max = stock;
                    stockMessage.textContent = `Còn ${stock} chiếc.`;
                } else {
                    quantityInput.removeAttribute('max');
                    stockMessage.textContent = 'Hãy chọn size và màu còn hàng.';
                }

                if (addToCartButton) {
                    addToCartButton.disabled = !inStock;
                }
            }

            variantSelect.addEventListener('change', () => updateStock(true));
            updateStock();
        </script>
    @endif
@endsection
