@props(['placeholder' => null, 'model' => 'search'])

<div {{ $attributes->merge(['class' => 'relative min-w-[220px] flex-1']) }}>
    <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-subtle" />
    <input type="search" wire:model.live.debounce.400ms="{{ $model }}" placeholder="{{ $placeholder ?? __('common.actions.search') }}"
           class="control pl-9" aria-label="{{ __('common.actions.search') }}">
</div>
