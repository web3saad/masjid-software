{{--
    Livewire-bound modal: <x-ui.modal wire:model="showReset" :title="…">…<x-slot:footer>…</x-slot:footer></x-ui.modal>
--}}
@props(['title' => null, 'maxWidth' => 'md'])

@php
    $widths = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-xl'];
    $model = $attributes->wire('model')->value();
@endphp

<div x-data="{ open: $wire.entangle('{{ $model }}') }" x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true"
     @keydown.escape.window="open = false">
    <div class="absolute inset-0 bg-ink/40" x-show="open" x-transition.opacity @click="open = false"></div>

    <div x-show="open" x-transition class="relative w-full {{ $widths[$maxWidth] ?? $widths['md'] }} overflow-hidden rounded-xl bg-surface shadow-pop">
        @if ($title)
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-[15px] font-semibold text-ink">{{ $title }}</h2>
                <button type="button" @click="open = false" class="rounded p-1 text-ink-subtle hover:text-ink" aria-label="{{ __('common.actions.close') }}">
                    <x-ui.icon name="x" class="size-4" />
                </button>
            </div>
        @endif
        <div class="px-5 py-4">{{ $slot }}</div>
        @isset($footer)
            <div class="flex flex-wrap justify-end gap-2 border-t border-line bg-surface-warm px-5 py-3">{{ $footer }}</div>
        @endisset
    </div>
</div>
