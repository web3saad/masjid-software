@props(['title' => null])

<header class="no-print sticky top-0 z-20 border-b border-line bg-surface/95 backdrop-blur supports-[backdrop-filter]:bg-surface/80">
    <div class="mx-auto flex h-16 max-w-[1440px] items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button type="button" @click="openDrawer()" class="-ml-2 rounded-md p-2 text-ink-muted hover:bg-surface-warm hover:text-ink lg:hidden" aria-label="{{ __('nav.open_menu') }}">
            <x-ui.icon name="menu" class="size-5" />
        </button>

        @unless (request()->routeIs('home', '*dashboard'))
            {{-- Back: returns to the previous page (or home when there is none). --}}
            <button type="button" x-data x-on:click="history.length > 1 ? history.back() : Livewire.navigate('{{ route('home') }}')"
                    class="grid size-9 shrink-0 place-items-center rounded-full border border-line bg-surface text-ink shadow-xs hover:bg-surface-warm" aria-label="{{ __('common.actions.back') }}">
                <x-ui.icon name="arrow-left" class="size-[18px]" />
            </button>
        @endunless

        <p class="min-w-0 flex-1 truncate text-sm font-medium text-ink-muted">{{ $title }}</p>

        <div class="flex items-center gap-1 sm:gap-2">
            <x-nav.notification-bell />
            <x-nav.language-switcher />
            <x-nav.user-menu />
        </div>
    </div>
</header>
