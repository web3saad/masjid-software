{{-- Tabs bound to a Livewire property: <x-ui.tabs :tabs="['a' => 'Label']" model="tab" :active="$tab" /> --}}
@props(['tabs', 'model' => 'tab', 'active'])

<div {{ $attributes->merge(['class' => 'mb-5 flex gap-1 overflow-x-auto border-b border-line']) }} role="tablist">
    @foreach ($tabs as $key => $label)
        <button type="button" wire:click="$set('{{ $model }}', '{{ $key }}')" role="tab" aria-selected="{{ $active === $key ? 'true' : 'false' }}"
            @class(['-mb-px whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium', 'border-brand-700 text-brand-800' => $active === $key, 'border-transparent text-ink-muted hover:text-ink' => $active !== $key])>
            {{ $label }}
        </button>
    @endforeach
</div>
