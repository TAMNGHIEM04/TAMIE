@extends('layouts.store')

@section('title', 'Tin nhắn khách hàng | TAMIE')

@section('content')
    <h1 class="chat-page-title">Tin nhắn khách hàng</h1>

    <div class="admin-chat-layout">
        @include('admin.chat.conversations')

        @if ($conversations->isNotEmpty())
            <div class="card chat-placeholder d-none d-lg-flex">
                <p class="mb-0">Chọn một cuộc trò chuyện để xem và trả lời.</p>
            </div>
        @endif
    </div>
@endsection
