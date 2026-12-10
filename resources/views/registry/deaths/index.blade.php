<div>
    <x-ui.page-header :title="__('registry.title')" :subtitle="__('registry.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="max-sm:hidden">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('registry.manage')
            <x-ui.button :href="route('jamaat.deaths.create')" wire:navigate icon="plus">{{ __('registry.deaths.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    @include('registry.tabs')

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('registry.search_placeholder')" class="min-w-0 flex-1" />
            <input type="number" wire:model.live.debounce.500ms="year" min="1900" max="2100" placeholder="{{ __('marriages.filters.year') }}" class="control w-28 max-sm:hidden" aria-label="{{ __('marriages.filters.year') }}">
        </x-ui.filter-bar>

        {{-- Phones: one simple row per record. Larger screens: the table below. --}}
        <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60">
            @forelse ($this->records as $d)
                <li wire:key="dm-{{ $d->id }}">
                    <a href="{{ route('jamaat.deaths.show', $d) }}" wire:navigate class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $d->resident?->full_name }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$d->date_of_death->translatedFormat('d M Y'), $d->resident?->household?->code, $d->registration_no])->filter()->implode(' · ') }}</p>
                        </div>
                        <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-ink-subtle" />
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="flower" :title="__('registry.deaths.empty')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="max-md:hidden" wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('registry.fields.registration_no') }}</x-ui.th>
                <x-ui.th>{{ __('registry.deaths.deceased') }}</x-ui.th>
                <x-ui.th>{{ __('registry.fields.date_of_death') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('registry.fields.burial_place') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('residents.fields.household') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->records as $d)
                <tr wire:key="d-{{ $d->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td><a href="{{ route('jamaat.deaths.show', $d) }}" wire:navigate class="font-mono font-medium text-brand-700 hover:underline">{{ $d->registration_no }}</a></x-ui.td>
                    <x-ui.td>{{ $d->resident?->full_name }} <span class="font-mono text-xs text-ink-muted">{{ $d->resident?->code }}</span></x-ui.td>
                    <x-ui.td class="whitespace-nowrap">{{ $d->date_of_death->translatedFormat('d M Y') }}</x-ui.td>
                    <x-ui.td class="hidden text-ink-muted md:table-cell">{{ $d->burial_place ?? '—' }}</x-ui.td>
                    <x-ui.td class="hidden md:table-cell">{{ $d->resident?->household?->code }}</x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="flower" :title="__('registry.deaths.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->records->links() }}
    </x-ui.card>
</div>
