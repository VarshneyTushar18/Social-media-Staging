@props([
    'href' => null,
    'icon',
    'tone' => 'blue',
    'title' => '',
    'type' => 'link',
])

@php
    $toneClasses = match ($tone) {
        'orange' => 'agency-icon-action--orange',
        'red' => 'agency-icon-action--red',
        default => 'agency-icon-action--blue',
    };
@endphp

@if ($type === 'button')
    <button
        type="button"
        {{ $attributes->class("agency-icon-action {$toneClasses}") }}
        title="{{ $title }}"
        aria-label="{{ $title }}"
    >
        <i class="{{ $icon }}"></i>
    </button>
@else
    <a
        @if ($href) href="{{ $href }}" @endif
        {{ $attributes->class("agency-icon-action {$toneClasses}") }}
        title="{{ $title }}"
        aria-label="{{ $title }}"
    >
        <i class="{{ $icon }}"></i>
    </a>
@endif