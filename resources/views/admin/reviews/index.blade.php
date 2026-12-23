@extends('layouts.store')

@section('title', 'Quản lý đánh giá | TAMIE')

@section('content')
    <a href="{{ route('admin.products.index') }}">Quay lại quản trị sản phẩm</a>
    <h1 id="admin-reviews-title" class="admin-orders-title mt-3">Quản lý đánh giá</h1>

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="admin-reviews-title">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Sản phẩm</th>
                    <th scope="col">Khách hàng</th>
                    <th scope="col">Nhận xét</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td>
                            <a href="{{ route('products.show', ['product' => $review->product_id]) }}">
                                {{ $review->product_name }}
                            </a>
                        </td>
                        <td>{{ $review->customer_name }}</td>
                        <td>{{ $review->comment }}</td>
                        <td>{{ $review->hidden_at === null ? 'Đang hiển thị' : 'Đã ẩn' }}</td>
                        <td>
                            <form method="POST"
                                  action="{{ route('admin.reviews.visibility', ['review' => $review->id]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="visibility" value="{{ $review->hidden_at === null ? 'hidden' : 'visible' }}">
                                <button type="submit" class="btn btn-outline-dark btn-sm">
                                    {{ $review->hidden_at === null ? 'Ẩn đánh giá' : 'Hiện lại' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Chưa có đánh giá.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reviews->onEachSide(1)->links('components.pagination') }}
@endsection
