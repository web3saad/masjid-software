@props(['icon' => 'inbox', 'title', 'description' => null, 'compact' => false])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center '.($compact ? 'py-6' : 'py-12')]) }}>
    <span class="grid size-10 place-items-center rounded-full bg-surface-warm text-ink-subtle">
        <x-ui.icon :name="$icon" class="size-5" />
    </span>
    <p class="mt-3 text-sm font-medium text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs text-ink-muted">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
