@inject('navigation', 'App\Core\Navigation\NavigationRegistry')
@inject('settings', 'App\Core\Settings\Settings')
@php($groups = $navigation->forUser(auth()->user()))
@php($platform = (bool) auth()->user()?->isPlatformAdmin())
@php($orgName = $platform ? config('landing.name') : $settings->localized('org.jamaat_name'))
@php($orgSub = $platform ? __('nav.platform_console') : $settings->localized('org.madrasa_name'))

{{-- Desktop sidebar (≥1024px): fixed, collapsible to an icon rail. --}}
<aside class="no-print fixed inset-y-0 left-0 z-30 hidden flex-col bg-brand-900 text-surface-warm transition-[width] duration-200 lg:flex"
       :class="collapsed ? 'w-[72px]' : 'w-64'" aria-label="{{ __('nav.main_navigation') }}">
    <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-white/10 px-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-950 text-gold-500">
            <x-ui.icon name="landmark" class="size-5" />
        </span>
        <div class="min-w-0" x-show="!collapsed">
            <p class="truncate text-sm font-semibold text-white">{{ $orgName }}</p>
            <p class="truncate text-xs text-white/60">{{ $orgSub }}</p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4">
        <x-nav.menu :groups="$groups" />
    </nav>

    <div class="border-t border-white/10 p-3">
        <button type="button" @click="toggleCollapsed()"
                class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-white/70 hover:bg-white/5 hover:text-white"
                :aria-label="collapsed ? @js(__('nav.expand_sidebar')) : @js(__('nav.collapse_sidebar'))">
            <x-ui.icon name="panel-left-close" class="size-5 shrink-0" x-show="!collapsed" />
            <x-ui.icon name="panel-left-open" class="size-5 shrink-0" x-show="collapsed" x-cloak />
            <span x-show="!collapsed" class="text-sm">{{ __('nav.collapse_sidebar') }}</span>
        </button>
    </div>
</aside>

{{-- Mobile / tablet drawer (<1024px). --}}
<div x-show="drawerOpen" x-cloak class="no-print fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" @keydown.escape.window="closeDrawer()">
    <div class="absolute inset-0 bg-ink/40" @click="closeDrawer()" x-show="drawerOpen" x-transition.opacity></div>
    <aside class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-brand-900 text-surface-warm shadow-pop"
           x-show="drawerOpen" x-transition:enter="transition duration-200" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="-translate-x-full">
        <div class="flex h-16 items-center justify-between border-b border-white/10 px-4">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-950 text-gold-500">
                    <x-ui.icon name="landmark" class="size-5" />
                </span>
                <p class="truncate text-sm font-semibold text-white">{{ $orgName }}</p>
            </div>
            <button type="button" @click="closeDrawer()" class="rounded-md p-2 text-white/70 hover:bg-white/5 hover:text-white" aria-label="{{ __('nav.close_menu') }}">
                <x-ui.icon name="x" class="size-5" />
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 py-4" @click="if ($event.target.closest('a')) closeDrawer()">
            <x-nav.menu :groups="$groups" :mobile="true" />
        </nav>
    </aside>
</div>
