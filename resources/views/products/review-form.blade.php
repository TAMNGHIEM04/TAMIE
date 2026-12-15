<section class="card admin-order-card product-reviews">
    <div class="card-body">
        <h2 class="h5 mb-3">Đánh giá sản phẩm</h2>

        @forelse ($reviews as $review)
            <article class="border-top py-3">
                <h3 class="h6">{{ $review->customer_name }}</h3>
                <p>{{ $review->comment }}</p>

                <div class="d-flex flex-wrap gap-3">
                    @foreach ($reviewMedia->get($review->id, []) as $file)
                        @if ($file->kind === 'photo')
                            <a href="{{ asset('storage/' . $file->path) }}">
                                <img src="{{ asset('storage/' . $file->path) }}"
                                     alt="Ảnh đánh giá của {{ $review->customer_name }}"
                                     width="150" class="img-fluid rounded" loading="lazy">
                            </a>
                        @else
                            <video controls preload="metadata" width="280" class="mw-100 rounded"
                                   src="{{ asset('storage/' . $file->path) }}">
                                <a href="{{ asset('storage/' . $file->path) }}">Mở video đánh giá</a>
                            </video>
                        @endif
                    @endforeach
                </div>
            </article>
        @empty
            <p class="mb-0">Chưa có đánh giá cho sản phẩm này.</p>
        @endforelse
    </div>
</section>
