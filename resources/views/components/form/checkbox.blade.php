@props(['name', 'label', 'description' => null, 'value' => null])

<label class="flex cursor-pointer items-start gap-3 rounded-md p-2 hover:bg-surface-warm has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60">
    <input type="checkbox" name="{{ $name }}" @if ($value !== null) value="{{ $value }}" @endif
        {{ $attributes->class(['mt-0.5 size-4 shrink-0 rounded border-line-strong text-brand-700 accent-brand-700 focus:ring-brand-100']) }}>
    <span class="min-w-0">
        <span class="block text-sm text-ink">{{ $label }}</span>
        @if ($description)<span class="block text-xs text-ink-muted">{{ $description }}</span>@endif
    </span>
</label>
