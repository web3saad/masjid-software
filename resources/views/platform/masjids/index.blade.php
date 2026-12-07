<div>
    <x-ui.page-header :title="__('console.masjids.title')" :subtitle="__('console.masjids.subtitle')" />

    <x-ui.card :padded="false">
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3">
            <div class="relative min-w-[220px] flex-1">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-subtle" />
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('console.masjids.search') }}" class="control pl-9" aria-label="{{ __('common.actions.search') }}">
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach (\App\Modules\Platform\Livewire\Masjids\Index::FILTERS as $f)
                    <button type="button" wire:click="$set('filter', '{{ $f }}')"
                            @class(['rounded-full px-3 py-1.5 text-xs font-medium transition', 'bg-brand-700 text-white' => $filter === $f, 'bg-surface-warm text-ink-muted hover:text-ink' => $filter !== $f])>
                        {{ __('console.masjids.filters.'.$f) }}
                    </button>
                @endforeach
            </div>
        </div>

        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('console.masjids.columns.masjid') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('console.masjids.columns.contact') }}</x-ui.th>
                <x-ui.th class="hidden lg:table-cell">{{ __('console.masjids.columns.plan') }}</x-ui.th>
                <x-ui.th>{{ __('console.masjids.columns.status') }}</x-ui.th>
                <x-ui.th class="hidden sm:table-cell">{{ __('console.masjids.columns.ends') }}</x-ui.th>
                <x-ui.th class="hidden xl:table-cell">{{ __('console.masjids.columns.registered') }}</x-ui.th>
            </x-slot:head>

            @forelse ($masjids as $m)
                @php([$tone, $label] = $m->badge())
                <tr class="hover:bg-surface-warm">
                    <x-ui.td>
                        <a href="{{ route('platform.masjids.show', $m) }}" wire:navigate class="font-medium text-ink hover:text-brand-700">{{ $m->name }}</a>
                        <p class="text-xs text-ink-muted">{{ collect([$m->city, $m->district, $m->state])->filter()->implode(', ') }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden md:table-cell">
                        <p class="text-ink">{{ $m->contact_name }}</p>
                        <p class="text-xs text-ink-muted">{{ $m->contact_phone }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden lg:table-cell">{{ $m->plan?->name ?? '—' }}</x-ui.td>
                    <x-ui.td><x-ui.badge :tone="$tone">{{ $label }}</x-ui.badge></x-ui.td>
                    <x-ui.td class="hidden sm:table-cell tabular">{{ $m->endsOn()?->translatedFormat('d M Y') ?? __('console.no_end') }}</x-ui.td>
                    <x-ui.td class="hidden xl:table-cell text-ink-muted">{{ $m->created_at->translatedFormat('d M Y') }}</x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="landmark" :title="__('console.masjids.empty')" /></td></tr>
            @endforelse
        </x-ui.table>

        @if ($masjids->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $masjids->links() }}</div>
        @endif
    </x-ui.card>
</div>
