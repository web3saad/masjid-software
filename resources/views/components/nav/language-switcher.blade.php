@props(['compact' => false])
@php($current = app()->getLocale())
@php($locales = config('app.supported_locales'))

{{-- A plain POST form: works without JavaScript and returns to the same page. `compact` shows a globe and the language code ("EN"). --}}
<div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open"
            @class(['flex items-center rounded-md hover:bg-surface-warm hover:text-ink', 'gap-1.5 px-2.5 py-2 text-sm text-ink-muted' => ! $compact, 'gap-2 px-2 py-2 text-[15px] font-medium text-ink' => $compact])
            aria-label="{{ __('nav.language') }}">
        @if ($compact)
            <x-ui.icon name="globe" class="size-6 stroke-[1.5]" />
            <span class="uppercase">{{ $current }}</span>
            <x-ui.icon name="chevron-down" class="size-4" />
        @else
            <x-ui.icon name="languages" class="size-4" />
            <span class="hidden sm:inline">{{ $locales[$current] }}</span>
            <x-ui.icon name="chevron-down" class="size-3.5" />
        @endif
    </button>

    <form method="POST" action="{{ route('locale.update') }}" x-show="open" x-cloak x-transition.origin.top.right
          class="absolute right-0 z-50 mt-1 w-44 overflow-hidden rounded-lg border border-line bg-surface py-1 shadow-pop"
          @submit="if ($store.unsaved.dirty && ! confirm(@js(__('common.messages.unsaved_changes')))) $event.preventDefault(); else $store.unsaved.dirty = false">
        @csrf
        @foreach ($locales as $code => $name)
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                    @class([
                        'flex w-full items-center justify-between px-3 py-2 text-left text-sm',
                        'bg-brand-50 font-medium text-brand-700' => $code === $current,
                        'text-ink hover:bg-surface-warm' => $code !== $current,
                    ])>
                {{ $name }}
                @if ($code === $current)
                    <x-ui.icon name="check" class="size-4" />
                @endif
            </button>
        @endforeach
    </form>
</div>
