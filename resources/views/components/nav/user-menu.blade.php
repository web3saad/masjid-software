@auth
    @php($user = auth()->user())
    <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape="open = false">
        <button type="button" @click="open = !open" :aria-expanded="open" class="flex items-center gap-2 rounded-md p-1 pr-2 hover:bg-surface-warm" aria-label="{{ __('nav.user_menu') }}">
            <x-ui.avatar :initials="$user->initials()" />
            <span class="hidden max-w-[10rem] truncate text-sm font-medium text-ink md:inline">{{ $user->name }}</span>
            <x-ui.icon name="chevron-down" class="hidden size-3.5 text-ink-muted md:inline" />
        </button>

        <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-50 mt-1 w-60 overflow-hidden rounded-lg border border-line bg-surface shadow-pop">
            <div class="border-b border-line px-4 py-3">
                <p class="truncate font-medium text-ink">{{ $user->name }}</p>
                <p class="truncate text-xs text-ink-muted">{{ $user->username }}</p>
                @if ($role = $user->primaryRole())
                    <x-ui.badge :tone="$role->tone()" class="mt-2">{{ $role->label() }}</x-ui.badge>
                @endif
            </div>
            <div class="py-1">
                <a href="{{ route('profile') }}" wire:navigate class="flex items-center gap-2.5 px-4 py-2 text-ink hover:bg-surface-warm">
                    <x-ui.icon name="user" class="size-4 text-ink-muted" /> {{ __('nav.profile') }}
                </a>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="border-t border-line py-1">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-danger-700 hover:bg-danger-50">
                    <x-ui.icon name="log-out" class="size-4" /> {{ __('nav.logout') }}
                </button>
            </form>
        </div>
    </div>
@endauth
