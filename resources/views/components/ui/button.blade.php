@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'loading' => null, // Livewire action name: shows a spinner and disables while it runs
])

@php
    $sizes = [
        'sm' => 'px-2.5 py-1.5 text-xs gap-1.5',
        'md' => 'px-3.5 py-2 text-sm gap-2',
    ];
    $variants = [
        'primary' => 'bg-brand-700 text-white shadow-xs hover:bg-brand-600',
        'secondary' => 'border border-line-strong bg-surface text-ink shadow-xs hover:bg-surface-warm',
        'ghost' => 'text-ink-muted hover:bg-surface-warm hover:text-ink',
        'danger' => 'bg-danger-700 text-white shadow-xs hover:bg-danger-600',
        'danger-ghost' => 'text-danger-700 hover:bg-danger-50',
    ];
    $classes = 'inline-flex items-center justify-center whitespace-nowrap rounded-md font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-60 '
        .($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
    $iconSize = $size === 'sm' ? 'size-3.5' : 'size-4';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="{{ $iconSize }} shrink-0" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}
        @if ($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif>
        @if ($loading)
            <svg wire:loading wire:target="{{ $loading }}" class="{{ $iconSize }} shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
            </svg>
        @endif
        @if ($icon)
            <span @if ($loading) wire:loading.remove wire:target="{{ $loading }}" @endif class="inline-flex">
                <x-ui.icon :name="$icon" class="{{ $iconSize }} shrink-0" />
            </span>
        @endif
        {{ $slot }}
    </button>
@endif
