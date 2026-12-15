@extends('layouts.store')

@section('title', 'Đánh giá đơn #' . $order->id . ' | TAMIE')
@section('main-class', 'form-page')

@section('content')
    <a href="{{ route('orders.show', ['order' => $order->id]) }}">
        Quay lại đơn #{{ $order->id }}
    </a>

    <section class="card admin-order-card mt-3">
        <div class="card-body p-3 p-md-4">
            <h1 class="admin-orders-title">Đánh giá đơn #{{ $order->id }}</h1>

            @if ($errors->any())
                <ul class="alert alert-danger ps-5" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" enctype="multipart/form-data"
                  action="{{ route('orders.review.store', ['order' => $order->id]) }}">
                @csrf

                <div class="mb-3">
                    <label for="review-product" class="form-label">Sản phẩm</label>
                    <select id="review-product" name="product_id" class="form-select" required>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}"
                                    @selected((string) old('product_id') === (string) $product->id)>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="review-comment" class="form-label">Nhận xét</label>
                    <textarea id="review-comment" name="comment" rows="4"
                              class="form-control" required>{{ old('comment') }}</textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="review-photos" class="form-label">Ảnh</label>
                        <input id="review-photos" name="photos[]" type="file"
                               class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="review-videos" class="form-label">Video</label>
                        <input id="review-videos" name="videos[]" type="file"
                               class="form-control" accept="video/mp4,video/webm" multiple>
                    </div>
                </div>

                <button type="submit" class="btn btn-tamie">Gửi đánh giá</button>
            </form>
        </div>
    </section>
@endsection
