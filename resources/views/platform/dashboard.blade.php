<div>
    <x-ui.page-header :title="__('console.dashboard.title')" :subtitle="__('console.dashboard.subtitle')">
        <x-ui.button :href="route('platform.masjids.index')" wire:navigate icon="landmark" variant="secondary">{{ __('console.masjids.title') }}</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.stat :label="__('console.dashboard.total')" :value="num($stats['total'])" icon="landmark" :href="route('platform.masjids.index')" />
        <x-ui.stat :label="__('console.dashboard.paying')" :value="num($stats['paying'])" icon="circle-check" :href="route('platform.masjids.index', ['filter' => 'active'])" />
        <x-ui.stat :label="__('console.dashboard.trial')" :value="num($stats['trial'])" icon="clock" tone="info" :href="route('platform.masjids.index', ['filter' => 'trial'])" />
        <x-ui.stat :label="__('console.dashboard.mrr')" :value="money($stats['mrr'])" icon="wallet" tone="gold" :hint="__('console.dashboard.mrr_hint')" />
        <x-ui.stat :label="__('console.dashboard.collected')" :value="money($stats['collected'])" icon="banknote" tone="gold" :hint="now()->translatedFormat('F Y')" />
        <x-ui.stat :label="__('console.dashboard.suspended')" :value="num($stats['suspended'])" icon="lock" tone="danger" :href="route('platform.masjids.index', ['filter' => 'suspended'])" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('console.dashboard.expiring')" :description="__('console.dashboard.expiring_hint', ['days' => config('platform.remind_days')])" :padded="false">
            @forelse ($expiring as $m)
                @php([$tone, $label] = $m->badge())
                <a href="{{ route('platform.masjids.show', $m) }}" wire:navigate class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 first:border-t-0 hover:bg-surface-warm">
                    <span class="min-w-0">
                        <span class="block truncate font-medium text-ink">{{ $m->name }}</span>
                        <span class="block text-xs text-ink-muted">{{ $m->city }} · {{ $m->contact_phone }}</span>
                    </span>
                    <span class="text-right">
                        <x-ui.badge :tone="$tone">{{ $label }}</x-ui.badge>
                        <span class="mt-1 block text-xs text-ink-muted">{{ $m->endsOn()?->translatedFormat('d M Y') }}</span>
                    </span>
                </a>
            @empty
                <x-ui.empty-state icon="circle-check" :title="__('console.dashboard.nothing_expiring')" compact />
            @endforelse
        </x-ui.card>

        <x-ui.card :title="__('console.dashboard.recent')" :padded="false">
            @forelse ($recent as $m)
                @php([$tone, $label] = $m->badge())
                <a href="{{ route('platform.masjids.show', $m) }}" wire:navigate class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 first:border-t-0 hover:bg-surface-warm">
                    <span class="min-w-0">
                        <span class="block truncate font-medium text-ink">{{ $m->name }}</span>
                        <span class="block text-xs text-ink-muted">{{ $m->city }} · {{ $m->created_at->diffForHumans() }}</span>
                    </span>
                    <x-ui.badge :tone="$tone">{{ $label }}</x-ui.badge>
                </a>
            @empty
                <x-ui.empty-state icon="landmark" :title="__('console.masjids.empty')" compact />
            @endforelse
        </x-ui.card>
    </div>
</div>
