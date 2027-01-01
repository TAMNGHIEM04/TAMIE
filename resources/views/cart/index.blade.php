@extends('layouts.store')

@section('title', 'Giỏ hàng | TAMIE')

@section('content')
    <a href="{{ route('products.index') }}">Tiếp tục mua sắm</a>
    <h1 class="admin-orders-title mt-3">Giỏ hàng của bạn</h1>
    @if ($activeReservation)
        <div class="alert alert-warning" role="alert">
            <strong>Bạn đang giữ hàng để chuyển khoản.</strong>

            <p class="mt-2 mb-3">
                Vui lòng tiếp tục thanh toán hoặc hủy giữ hàng
                trước khi chỉnh sửa giỏ hàng.
            </p>

            <div class="d-flex flex-wrap gap-2">

                <a class="btn btn-tamie"
                href="{{ route('checkout.transfer.show', $activeReservation->id) }}">
                    Tiếp tục thanh toán
                </a>

                <form method="POST"
                    action="{{ route('checkout.transfer.cancel', $activeReservation->id) }}"
                    onsubmit="return confirm('Chỉ hủy giữ hàng nếu bạn chưa chuyển khoản. Bạn có muốn hủy không?');">

                    @csrf
                    @method('DELETE')

                    <button class="btn btn-outline-dark" type="submit">
                        Hủy giữ hàng
                    </button>
                </form>

            </div>
        </div>
    @endif

    @if (session('checkout_error'))
        <p class="alert alert-warning" role="alert">{{ session('checkout_error') }}</p>
    @endif
    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    @error('quantity')
        <p class="alert alert-warning" role="alert">{{ $message }}</p>
    @enderror
    @error('variant_id')
        <p class="alert alert-warning" role="alert">{{ $message }}</p>
    @enderror
    @error('cart')
        @if (!$activeReservation)
            <p class="alert alert-warning" role="alert">
                {{ $message }}
            </p>
        @endif
    @enderror

    <div class="commerce-layout">
        <div class="d-grid gap-3">
            @forelse ($items as $item)
                @php
                    $variants = $variantsByProduct->get($item->product_id, collect());
                    $retrying = $activeReservation === null && old('editing_item') === (string) $item->id;
                @endphp
                <article class="card admin-order-card cart-product">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <x-product-thumbnail :image="$item->image" />
                            <div class="cart-line">
                                <h2 class="h5 mb-1">{{ $item->name }}</h2>
                                <p class="text-body-secondary mb-0">Size {{ $item->size }} · {{ $item->color }}</p>
                                <p class="mb-0">Đơn giá: {{ number_format($item->price, 0, ',', '.') }} đ</p>
                            </div>
                        </div>

                        @if ($activeReservation === null && $item->quantity > $item->availableStock)
                            <p class="alert alert-warning mb-0" role="alert">
                                Số lượng trong giỏ vượt tồn khả dụng. Hiện còn {{ $item->availableStock }} chiếc.
                                Bạn có thể đổi size, màu, giảm số lượng hoặc xóa sản phẩm khỏi giỏ.
                            </p>
                        @endif

                        <div class="cart-actions d-grid gap-2">
                            <form class="d-grid gap-2 m-0"
                                  @if (!$activeReservation)
                                      data-cart-variants="{{ $variants->values()->toJson(JSON_UNESCAPED_UNICODE) }}"
                                      data-retry-variant="{{ $retrying && is_scalar(old('variant_id')) ? old('variant_id') : '' }}"
                                  @endif
                                  action="{{ route('cart.update', ['item' => $item->id]) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="editing_item" value="{{ $item->id }}">
                                <input type="hidden" name="variant_id" value="{{ $item->product_variant_id }}">

                                <div class="d-flex flex-wrap gap-2">
                                    <div class="cart-variant-option">
                                        <label class="form-label mb-1" for="size-{{ $item->id }}">Size</label>
                                        <select class="form-select" id="size-{{ $item->id }}" data-cart-size disabled required>
                                            @foreach ($variants->pluck('size')->unique() as $size)
                                                <option value="{{ $size }}" @selected($size === $item->size)>{{ $size }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="cart-variant-option">
                                        <label class="form-label mb-1" for="color-{{ $item->id }}">Màu sắc</label>
                                        <select class="form-select" id="color-{{ $item->id }}" data-cart-color disabled required>
                                            @foreach ($variants->whereStrict('size', $item->size) as $variant)
                                                <option value="{{ $variant->color }}" @selected($variant->color === $item->color)>{{ $variant->color }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="cart-quantity">
                                        <label class="form-label mb-1" for="quantity-{{ $item->id }}">Số lượng</label>
                                        <input type="number"
                                            id="quantity-{{ $item->id }}"
                                            name="quantity"
                                            class="form-control"
                                            min="1"
                                            value="{{ $retrying && is_scalar(old('quantity')) ? old('quantity') : $item->quantity }}"
                                            required
                                            @disabled($activeReservation !== null)>
                                    </div>
                                </div>
                                @if (!$activeReservation)
                                    <p class="small text-body-secondary mb-0" data-cart-hint aria-live="polite"></p>
                                @endif

                                <div class="d-flex flex-wrap gap-2">
                                    <button class="btn btn-tamie"
                                            type="submit"
                                            data-cart-update
                                            @disabled($activeReservation !== null)>
                                        Cập nhật
                                    </button>
                                    <button class="btn btn-outline-dark"
                                            type="submit"
                                            form="remove-cart-{{ $item->id }}"
                                            @disabled($activeReservation !== null)>
                                        Xóa khỏi giỏ
                                    </button>
                                </div>
                            </form>

                            <form hidden id="remove-cart-{{ $item->id }}"
                                  action="{{ route('cart.destroy', ['item' => $item->id]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                            </form>
                        </div>
                        <p class="mb-0">
                            Thành tiền: <strong>{{ number_format($item->price * $item->quantity, 0, ',', '.') }} đ</strong>
                        </p>
                    </div>
                </article>
            @empty
                <p>Giỏ hàng đang trống.</p>
            @endforelse
        </div>

        @if ($items->isNotEmpty())
            <aside class="panel summary-panel">
                <p class="summary-total"><strong>Tổng tiền hàng: {{ number_format($total, 0, ',', '.') }} đ</strong></p>
                @if (!$activeReservation)
                    <a class="btn btn-tamie w-100"
                       href="{{ route('checkout.index') }}">
                        Tiến hành đặt hàng
                    </a>
                @endif
            </aside>
        @endif
    </div>
    <script src="{{ asset('js/cart-variants.js') }}" defer></script>
@endsection
