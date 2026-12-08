@extends('layouts.store')

@section('title', $title . ' | TAMIE')

@section('content')
    <a href="{{ $backUrl }}" class="d-inline-block mb-3">{{ $backLabel }}</a>

    <section class="card border-0 shadow-sm">
        <div class="card-body p-3 p-lg-4">
            <h1 class="admin-orders-title">{{ $title }}</h1>

            <div class="d-flex flex-column gap-3 mb-4">
                @forelse ($messages as $message)
                    <article class="rounded border p-3
                        {{ $message->sender_id === auth()->id()
                            ? 'align-self-end bg-body-tertiary'
                            : 'align-self-start bg-white' }}"
                             style="max-width: min(85%, 44rem); overflow-wrap: anywhere;">
                        <p class="small fw-semibold mb-1">
                            {{ $message->sender_role === 'admin' ? 'TAMIE' : $message->sender_name }}
                        </p>
                        <p class="mb-0" style="white-space: pre-wrap;">{{ $message->body }}</p>
                    </article>
                @empty
                    <p class="text-body-secondary mb-0">Chưa có tin nhắn.</p>
                @endforelse
            </div>

            <form action="{{ $sendUrl }}" method="POST">
                @csrf

                <label for="message-body" class="form-label">Nội dung tin nhắn</label>
                <textarea id="message-body" name="body" rows="3" required
                          class="form-control @error('body') is-invalid @enderror">{{ old('body') }}</textarea>

                @error('body')
                    <p class="invalid-feedback" role="alert">{{ $message }}</p>
                @enderror

                <button type="submit" class="btn btn-tamie mt-3">Gửi tin nhắn</button>
            </form>
        </div>
    </section>
@endsection