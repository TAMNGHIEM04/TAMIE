@props(['image'])

@php
    $path = $image ? 'images/' . $image : null;
@endphp

<div class="product-thumbnail rounded-2 border overflow-hidden flex-shrink-0">
    @if ($path && is_file(public_path($path)))
        <img src="{{ asset($path) }}" alt="" class="d-block w-100 h-100 object-fit-cover" width="56" height="70" loading="lazy">
    @else
        <span class="d-flex align-items-center justify-content-center text-center h-100 px-1">Chưa có ảnh</span>
    @endif
</div>
