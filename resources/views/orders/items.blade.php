<ul class="list-group order-items mb-3">
    @foreach ($items as $item)
        <li class="list-group-item">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-6 d-flex align-items-center gap-3">
                    <x-product-thumbnail :image="$item->image" />
                    <div class="text-break">
                        <span class="fw-semibold">{{ $item->product_name }}</span>
                        <p class="small text-body-secondary mb-0">Size {{ $item->size }} · {{ $item->color }}</p>
                        @if ($showCosts ?? false)
                            <p class="small text-body-secondary mb-0">
                                Giá vốn mỗi đơn vị
                                {{ $item->unit_cost === null ? 'chưa có dữ liệu' : rtrim(rtrim(number_format($item->unit_cost, 4, ',', '.'), '0'), ',').' đ' }}
                            </p>
                        @endif
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="small text-body-secondary">Số lượng</div>
                    {{ $item->quantity }}
                </div>
                <div class="col-4 col-md-2 text-md-end">
                    <div class="small text-body-secondary">Đơn giá</div>
                    {{ number_format($item->unit_price, 0, ',', '.') }} đ
                </div>
                <div class="col-4 col-md-2 text-end">
                    <div class="small text-body-secondary">Thành tiền</div>
                    <strong>{{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} đ</strong>
                </div>
            </div>
            @if ($showCosts ?? false)
                @include('admin.orders.lot-allocations', ['item' => $item])
            @endif
        </li>
    @endforeach
</ul>
