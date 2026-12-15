@props(['order', 'labels'])

@php($status = \App\Support\OrderTransfer::displayStatus($order))

<span class="order-status" data-status="{{ $status }}">{{ \App\Support\OrderTransfer::REFUND_STATUS_LABELS[$status] ?? $labels[$status] ?? $status }}</span>
