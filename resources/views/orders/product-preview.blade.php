@if ($preview)
    <ul class="list-unstyled d-grid gap-2 mb-3">
        @foreach ($preview['items'] as $item)
            <li class="d-flex align-items-center gap-3">
                <x-product-thumbnail :image="$item->image" />
                <span class="text-break">{{ $item->product_name }}</span>
            </li>
        @endforeach
    </ul>
    @if ($preview['remaining'] > 0)
        <p class="small text-body-secondary mb-3">+{{ $preview['remaining'] }} sản phẩm khác</p>
    @endif
@endif
