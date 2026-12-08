<section class="card admin-order-card">
    <div class="card-body p-3 p-md-4">
        <h2 class="h5 mb-3">Bộ ảnh sản phẩm</h2>

        @if (session('images_success'))
            <p class="alert alert-success" role="status">
                {{ session('images_success') }}
            </p>
        @endif

        @if ($product->image)
            <figure class="mb-4">
                <img src="{{ asset('images/' . $product->image) }}"
                     alt="Ảnh bìa của {{ $product->name }}"
                     class="img-fluid rounded">
                <figcaption class="small fw-semibold mt-2">Ảnh bìa</figcaption>
            </figure>
        @endif

        @if ($product->images->isNotEmpty())
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-1 row-cols-xl-2 g-3 mb-4">
                @foreach ($product->images as $photo)
                    <div class="col">
                        <article class="card h-100">
                            <a href="{{ asset('images/' . $photo->filename) }}">
                                <img src="{{ asset('images/' . $photo->filename) }}"
                                     alt="{{ $product->name }} — ảnh phụ {{ $loop->iteration }}"
                                     class="card-img-top" loading="lazy">
                            </a>

                            <div class="card-body d-flex flex-wrap gap-2 p-2">
                                <form method="POST"
                                      action="{{ route('admin.products.images.cover', ['product' => $product->id, 'photo' => $photo->id]) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="btn btn-outline-dark btn-sm">
                                        Chọn làm bìa
                                    </button>
                                </form>

                                <form method="POST"
                                      action="{{ route('admin.products.images.destroy', ['product' => $product->id, 'photo' => $photo->id]) }}"
                                      onsubmit="return confirm('Xóa ảnh này khỏi bộ ảnh sản phẩm?');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        Xóa
                                    </button>
                                </form>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @elseif (! $product->image)
            <p class="text-body-secondary">Chưa có ảnh sản phẩm.</p>
        @endif

        <form method="POST" enctype="multipart/form-data"
              action="{{ route('admin.products.images.store', ['product' => $product->id]) }}">
            @csrf

            <label for="product-extra-images" class="form-label">Thêm ảnh</label>
            <input id="product-extra-images" name="images[]" type="file"
                   class="form-control" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="extra-images-help" multiple required>

            <p id="extra-images-help" class="form-text">
                JPG, PNG hoặc WebP, tối đa 4 MB mỗi ảnh.
            </p>

            <button type="submit" class="btn btn-tamie">Tải ảnh lên</button>
        </form>
    </div>
</section>