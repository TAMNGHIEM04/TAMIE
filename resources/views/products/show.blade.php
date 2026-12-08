@extends('layouts.store')

@section('title', $product->name . ' | TAMIE')

@section('content')
    <a href="{{ route('products.index') }}" class="d-inline-block mb-3">
        Quay lại bộ sưu tập
    </a>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-3 p-lg-4">
            <div class="row g-4 g-lg-5">
                <div class="col-12 col-lg-6">
                    <div class="product-media rounded overflow-hidden">
                        @if ($product->image)
                            <img src="{{ asset('images/' . $product->image) }}"
                                 alt="{{ $product->name }}">
                        @else
                            <span>Chưa có ảnh sản phẩm</span>
                        @endif
                    </div>

                    @if ($product->images->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @foreach ($product->images as $photo)
                                <a href="{{ asset('images/' . $photo->filename) }}">
                                    <img src="{{ asset('images/' . $photo->filename) }}"
                                         alt="{{ $product->name }} — ảnh {{ $loop->iteration + 1 }}"
                                         width="84" class="img-thumbnail" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="col-12 col-lg-6">
                    <h1 class="fs-2 mb-3">{{ $product->name }}</h1>

                    <p class="rounded bg-body-tertiary p-3 fs-3 fw-semibold mb-4">
                        {{ number_format($product->price, 0, ',', '.') }} đ
                    </p>

                    @error('variant_id')
                        <p class="alert alert-danger" role="alert">{{ $message }}</p>
                    @enderror

                    @error('quantity')
                        <p class="alert alert-danger" role="alert">{{ $message }}</p>
                    @enderror

                    <form action="{{ route('cart.store', ['product' => $product->id]) }}"
                          method="POST">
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
                                   class="form-control w-auto" min="1" step="1"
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
                </div>
            </div>
        </div>
    </div>

    @if ($product->description)
        <section class="card border-0 shadow-sm mt-4">
            <div class="card-body p-3 p-lg-4">
                <h2 class="h5 mb-3">Mô tả sản phẩm</h2>
                <p class="mb-0">{{ $product->description }}</p>
            </div>
        </section>
    @endif

    @include('products.review-form')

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
@endsection