@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'brand', 'href' => null])

@php
    $iconTones = [
        'brand' => 'bg-brand-50 text-brand-700',
        'gold' => 'bg-gold-50 text-gold-700',
        'danger' => 'bg-danger-50 text-danger-700',
        'warning' => 'bg-warning-50 text-warning-700',
        'info' => 'bg-info-50 text-info-700',
        'neutral' => 'bg-surface-warm text-ink-muted',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border border-line bg-surface p-4 shadow-xs'.($href ? ' transition-colors hover:border-line-strong' : '')]) }}>
    @if ($icon)
        <span class="grid size-9 shrink-0 place-items-center rounded-md {{ $iconTones[$tone] ?? $iconTones['brand'] }}">
            <x-ui.icon :name="$icon" class="size-[18px]" />
        </span>
    @endif
    <div class="min-w-0">
        <p class="truncate text-xs font-medium text-ink-muted">{{ $label }}</p>
        <p class="tabular mt-1 text-2xl font-semibold leading-tight text-ink">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 truncate text-xs text-ink-subtle">{{ $hint }}</p>
        @endif
    </div>
</{{ $tag }}>
