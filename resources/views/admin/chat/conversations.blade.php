<nav class="card chat-inbox" aria-label="Danh sách cuộc trò chuyện">
    <div class="list-group list-group-flush inbox-list">
        @forelse ($conversations as $conversation)
            @php
                $isActive = (string) $conversation->id === (string) ($activeConversationId ?? '');
                $lastMessageAt = $conversation->last_message_at === null ? null
                    : \Illuminate\Support\Carbon::parse($conversation->last_message_at)->setTimezone('Asia/Ho_Chi_Minh');
            @endphp
            <a href="{{ route('admin.chat.show', ['conversation' => $conversation->id]
                    + ($conversations->currentPage() > 1 ? ['page' => $conversations->currentPage()] : [])) }}"
                class="list-group-item list-group-item-action inbox-entry"
                @if ($isActive) aria-current="page" @endif>
                <x-chat-avatar :name="$conversation->customer_name" />
                <div class="inbox-entry-copy">
                    <div class="inbox-entry-header">
                        <strong>{{ $conversation->customer_name }}</strong>
                        @if ($lastMessageAt)
                            <time datetime="{{ $lastMessageAt->toIso8601String() }}"
                                title="{{ $lastMessageAt->format('H:i d/m/Y') }}">{{ $lastMessageAt->isToday() ? $lastMessageAt->format('H:i') : $lastMessageAt->format('d/m') }}</time>
                        @endif
                    </div>
                    <span class="inbox-preview">{{ $conversation->last_message_body === null
                        ? 'Chưa có tin nhắn'
                        : \Illuminate\Support\Str::of($conversation->last_message_body)->squish()->limit(100) }}</span>
                </div>
            </a>
        @empty
            <p class="inbox-empty">Chưa có tin nhắn từ khách hàng.</p>
        @endforelse
    </div>

    @if ($conversations->hasPages())
        <div class="inbox-pagination">
            @if ($conversations->onFirstPage())
                <span class="btn btn-outline-dark btn-sm disabled" aria-disabled="true">Trước</span>
            @else
                <a class="btn btn-outline-dark btn-sm" href="{{ $conversations->previousPageUrl() }}">Trước</a>
            @endif

            <span>Trang {{ $conversations->currentPage() }}/{{ $conversations->lastPage() }}</span>

            @if ($conversations->hasMorePages())
                <a class="btn btn-outline-dark btn-sm" href="{{ $conversations->nextPageUrl() }}">Sau</a>
            @else
                <span class="btn btn-outline-dark btn-sm disabled" aria-disabled="true">Sau</span>
            @endif
        </div>
    @endif
</nav>
