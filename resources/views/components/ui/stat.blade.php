@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'brand', 'href' => null, 'tinted' => false])

@php
    $iconTones = [
        'brand' => 'bg-brand-50 text-brand-700',
        'gold' => 'bg-gold-50 text-gold-700',
        'danger' => 'bg-danger-50 text-danger-700',
        'warning' => 'bg-warning-50 text-warning-700',
        'info' => 'bg-info-50 text-info-700',
        'neutral' => 'bg-surface-warm text-ink-muted',
    ];
    // Optional soft tint for the whole card (used on the dashboards).
    $cardTints = [
        'brand' => 'border-brand-200 bg-brand-50',
        'gold' => 'border-gold-200 bg-gold-50',
        'danger' => 'border-danger-100 bg-danger-50',
        'warning' => 'border-warning-100 bg-warning-50',
        'info' => 'border-info-100 bg-info-50',
        'neutral' => 'border-line bg-surface-warm',
    ];
    $cardClass = $tinted ? ($cardTints[$tone] ?? $cardTints['brand']) : 'border-line bg-surface';
    $iconBg = $tinted ? 'bg-surface' : ($iconTones[$tone] ?? $iconTones['brand']);
    $iconText = explode(' ', $iconTones[$tone] ?? $iconTones['brand'])[1] ?? 'text-brand-700';
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->merge(['class' => 'flex min-w-0 items-start gap-2 rounded-lg border '.$cardClass.' p-3 shadow-xs sm:gap-3 sm:p-4'.($href ? ' transition-colors hover:border-line-strong' : '')]) }}>
    @if ($icon)
        <span class="hidden size-9 shrink-0 place-items-center rounded-md sm:grid {{ $iconBg }} {{ $iconText }}">
            <x-ui.icon :name="$icon" class="size-[18px]" />
        </span>
    @endif
    <div class="min-w-0 flex-1">
        <p class="truncate text-xs font-medium text-ink-muted">{{ $label }}</p>
        <p class="tabular mt-1 break-words text-lg font-semibold leading-tight text-ink sm:text-2xl">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 truncate text-xs text-ink-subtle">{{ $hint }}</p>
        @endif
    </div>
</{{ $tag }}>
