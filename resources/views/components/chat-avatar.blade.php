@props(['name'])

@php
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = mb_substr($parts[0] ?? '', 0, 1);
    if (count($parts) > 1) {
        $initials .= mb_substr($parts[array_key_last($parts)], 0, 1);
    }
@endphp

<span {{ $attributes->class('chat-avatar') }} aria-hidden="true">{{ $initials === '' ? '?' : mb_strtoupper($initials) }}</span>
