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
                            <p class="alert alert-warning" role="alert">
                                Số lượng trong giỏ vượt tồn khả dụng. Hiện còn {{ $item->availableStock }} chiếc.
                                Bạn có thể cập nhật số lượng hoặc xóa sản phẩm khỏi giỏ.
                            </p>
                        @endif

                        <div class="cart-actions d-flex flex-wrap align-items-end gap-2">
                            <form class="d-flex flex-wrap align-items-end gap-2 m-0"
                                  action="{{ route('cart.update', ['item' => $item->id]) }}" method="POST">
                                @csrf
                                @method('PATCH')

                                <div class="cart-quantity">
                                    <label class="form-label mb-1" for="quantity-{{ $item->id }}">Số lượng</label>
                                    <input type="number"
                                        id="quantity-{{ $item->id }}"
                                        name="quantity"
                                        class="form-control"
                                        min="1"
                                        value="{{ $item->quantity }}"
                                        required
                                        @disabled($activeReservation !== null)>
                                </div>

                                <button class="btn btn-tamie"
                                        type="submit"
                                        @disabled($activeReservation !== null)>
                                    Cập nhật
                                </button>
                            </form>

                            <form class="m-0" action="{{ route('cart.destroy', ['item' => $item->id]) }}" method="POST">
                                @csrf
                                @method('DELETE')

                                <button class="btn btn-outline-dark"
                                        type="submit"
                                        @disabled($activeReservation !== null)>
                                    Xóa khỏi giỏ
                                </button>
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
@endsection
