{{-- Collect / WhatsApp / more, for one pending row. $target is the id the component's actions expect. --}}
@props(['target', 'household', 'link', 'reminded' => null, 'open' => true, 'start' => false])
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1.5 '.($start ? 'justify-start' : 'justify-end')]) }}>
    @if ($open)
        @can('accounts.record')
            <x-ui.button size="sm" icon="hand-coins" wire:click="collect({{ $target }})">{{ __('accounting.collections.actions.collect') }}</x-ui.button>
            @if ($link)
                <a href="{{ $link }}" target="_blank" rel="noopener" wire:click="reminded({{ $target }})"
                   class="inline-flex h-8 items-center gap-1.5 rounded-md border border-[#25D366]/40 bg-[#25D366]/10 px-2.5 text-xs font-medium text-[#128C7E] transition hover:bg-[#25D366]/20"
                   title="{{ __('accounting.collections.actions.remind') }}">
                    <x-ui.icon name="message-circle" class="size-4" /><span class="hidden sm:inline">{{ __('accounting.collections.actions.remind') }}</span>
                </a>
            @else
                <span class="inline-flex h-8 cursor-not-allowed items-center gap-1.5 rounded-md border border-line px-2.5 text-xs text-ink-subtle" title="{{ __('accounting.collections.no_mobile') }}">
                    <x-ui.icon name="message-circle" class="size-4" /><span class="hidden sm:inline">{{ __('accounting.collections.actions.remind') }}</span>
                </span>
            @endif
        @endcan
    @endif
    {{ $slot }}
</div>
