@extends('layouts.store')

@section('title', $title . ' | TAMIE')

@section('content')
    <div class="{{ isset($conversations) ? 'admin-chat-layout' : 'chat-shell' }}">
        @isset($conversations)
            <div class="d-none d-lg-block">
                @include('admin.chat.conversations')
            </div>
        @endisset

        <section class="card chat-card" aria-labelledby="chat-heading">
            <header class="chat-header">
                <a href="{{ $backUrl }}" class="back-link chat-back">{{ $backLabel }}</a>
                <div class="chat-participant">
                    <x-chat-avatar :name="$participantName" />
                    <h1 id="chat-heading" class="chat-heading">{{ $title }}</h1>
                </div>
            </header>

            <div id="chat-history" class="chat-messages" tabindex="0" role="region" aria-label="Lịch sử tin nhắn">
                @php
                    $lastDay = null;
                @endphp
                @forelse ($messages as $message)
                    @php
                        $isMine = (string) $message->sender_id === (string) auth()->id();
                        $sentAt = $message->created_at === null ? null
                            : \Illuminate\Support\Carbon::parse($message->created_at)->setTimezone('Asia/Ho_Chi_Minh');
                        $sentDay = $sentAt?->toDateString();
                        $startsNewDay = $sentDay !== null && $sentDay !== $lastDay;
                        $lastDay = $sentDay ?? $lastDay;
                    @endphp

                    @if ($startsNewDay)
                        <p class="chat-day">
                            <time datetime="{{ $sentDay }}">{{ $sentAt->isToday() ? 'Hôm nay' : $sentAt->format('d/m/Y') }}</time>
                        </p>
                    @endif

                    <article @class(['chat-message', 'chat-message-mine' => $isMine])>
                        <span class="visually-hidden">{{ $isMine ? 'Bạn' : $participantName }}</span>
                        <p class="chat-bubble">{{ $message->body }}</p>
                        @if ($sentAt)
                            <time class="chat-message-time" datetime="{{ $sentAt->toIso8601String() }}"
                                title="{{ $sentAt->format('H:i d/m/Y') }}">{{ $sentAt->format('H:i') }}</time>
                        @endif
                    </article>
                @empty
                    <p class="chat-empty">Chưa có tin nhắn.</p>
                @endforelse
            </div>

            <form action="{{ $sendUrl }}" method="POST" class="chat-composer">
                @csrf
                <label for="message-body" class="visually-hidden">Nội dung tin nhắn</label>
                <textarea id="message-body" name="body" rows="2" required placeholder="Nhập tin nhắn…"
                    class="form-control @error('body') is-invalid @enderror"
                    @error('body') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('body') }}</textarea>
                <button type="submit" class="btn btn-tamie" aria-label="Gửi tin nhắn">Gửi</button>

                @error('body')
                    <p id="message-error" class="invalid-feedback d-block mb-0" role="alert">{{ $message }}</p>
                @enderror
            </form>
        </section>
    </div>

    <script>
        requestAnimationFrame(() => {
            const history = document.getElementById('chat-history');
            history.scrollTop = history.scrollHeight;
            const initialTop = history.scrollTop;

            document.fonts?.ready.then(() => {
                if (history.scrollTop >= initialTop - 2) {
                    history.scrollTop = history.scrollHeight;
                }
            });
        });
    </script>
@endsection
