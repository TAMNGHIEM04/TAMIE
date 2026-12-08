@extends('layouts.store')

@section('title', 'Tin nhắn khách hàng | TAMIE')

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="d-inline-block mb-3">
        Quay lại quản trị đơn hàng
    </a>

    <h1 class="admin-orders-title">Tin nhắn khách hàng</h1>

    <div class="list-group mb-4">
        @forelse ($conversations as $conversation)
            <a href="{{ route('admin.chat.show', ['conversation' => $conversation->id]) }}"
               class="list-group-item list-group-item-action d-flex flex-wrap
                      justify-content-between align-items-center gap-2">
                <strong>{{ $conversation->customer_name }}</strong>
                <span class="text-body-secondary">Mở cuộc trò chuyện</span>
            </a>
        @empty
            <p class="alert alert-light border mb-0">Chưa có tin nhắn từ khách hàng.</p>
        @endforelse
    </div>

    {{ $conversations->links('pagination::bootstrap-5') }}
@endsection