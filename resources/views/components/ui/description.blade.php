@props(['label'])

<div {{ $attributes->merge(['class' => 'py-2.5 sm:grid sm:grid-cols-3 sm:gap-4']) }}>
    <dt class="text-xs font-medium text-ink-muted">{{ $label }}</dt>
    <dd class="mt-0.5 text-sm text-ink sm:col-span-2 sm:mt-0">{{ $slot }}</dd>
</div>
