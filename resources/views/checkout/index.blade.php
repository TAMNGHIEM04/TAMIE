@extends('layouts.store')

@section('title', 'Đặt hàng | TAMIE')

@section('content')
    <a href="{{ route('cart.index') }}">Quay lại giỏ hàng</a>
    <h1 class="mt-3">Đặt hàng</h1>

    <div class="commerce-layout checkout-layout">
        <aside class="panel summary-panel">
            <h2 class="h5 mb-2">Sản phẩm trong đơn</h2>

            <ul class="checkout-lines">
                @foreach ($items as $item)
                    <li>
                        {{ $item->name }} · Size {{ $item->size }} · {{ $item->color }}
                        · {{ $item->quantity }} chiếc
                        · {{ number_format($item->price * $item->quantity, 0, ',', '.') }} đ
                    </li>
                @endforeach
            </ul>

            <p class="summary-total"><strong>Tạm tính tiền hàng: {{ number_format($total, 0, ',', '.') }} đ</strong></p>
        </aside>

        <section class="panel">
            <h2 class="h5 mb-3">Thông tin nhận hàng</h2>

            @php($checkoutErrors = collect($errors->getMessages())->except('recipient_phone')->flatten())
            @if ($checkoutErrors->isNotEmpty())
                <ul class="alert alert-danger ps-5" role="alert">
                    @foreach ($checkoutErrors as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <form action="{{ route('checkout.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="recipient_name">Tên người nhận</label>
                    <input class="form-control" id="recipient_name" name="recipient_name"
                           value="{{ old('recipient_name', auth()->user()->name) }}"
                           autocomplete="shipping name" required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="recipient_phone">Số điện thoại</label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('recipient_phone')])
                           type="tel" id="recipient_phone" name="recipient_phone"
                           value="{{ is_string(old('recipient_phone')) ? old('recipient_phone') : '' }}"
                           placeholder="0987654321" autocomplete="shipping tel" maxlength="13" required
                           @error('recipient_phone') aria-invalid="true" aria-describedby="recipient-phone-error" @enderror>
                    @error('recipient_phone')
                        <p id="recipient-phone-error" class="invalid-feedback mb-0" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="shipping_address">Địa chỉ nhận hàng</label>
                    <textarea class="form-control" id="shipping_address" name="shipping_address"
                              rows="3" autocomplete="shipping street-address"
                              required>{{ old('shipping_address') }}</textarea>
                </div>

                <fieldset class="checkout-options">
                    <legend class="h5 mb-1">Phương thức thanh toán</legend>

                    <label class="checkout-choice">
                        <input class="form-check-input" type="radio" name="payment_method" value="cod" required
                            @checked(old('payment_method', 'cod') === 'cod')>
                        Thanh toán khi nhận hàng (COD)
                    </label>

                    @if (is_file(public_path('images/qr.jpg')))
                        <label class="checkout-choice">
                            <input class="form-check-input" type="radio" name="payment_method" value="bank_transfer"
                                @checked(old('payment_method') === 'bank_transfer')>
                            Chuyển khoản qua QR
                        </label>

                    @endif
                </fieldset>

                <button class="btn btn-tamie checkout-submit" type="submit">Xác nhận đặt hàng</button>
            </form>
        </section>
    </div>
@endsection
