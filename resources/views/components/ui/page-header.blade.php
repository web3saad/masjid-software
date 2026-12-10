@props(['title', 'subtitle' => null, 'compact' => false])

<div {{ $attributes->merge(['class' => ($compact ? 'mb-3 gap-3 sm:mb-6 sm:gap-4' : 'mb-6 gap-4').' flex flex-wrap items-end justify-between']) }}>
    <div class="min-w-0">
        @isset($breadcrumbs)
            <div class="mb-1 text-xs text-ink-muted">{{ $breadcrumbs }}</div>
        @endisset
        <h1 class="text-xl font-semibold tracking-tight text-ink">{{ $title }}</h1>
        @if ($subtitle)
            <p @class(['mt-1 text-sm text-ink-muted', 'max-sm:hidden' => $compact])>{{ $subtitle }}</p>
        @endif
    </div>
    @if (trim($slot) !== '')
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
