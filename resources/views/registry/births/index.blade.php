<div>
    <x-ui.page-header :title="__('registry.title')" :subtitle="__('registry.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="max-sm:hidden">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('registry.manage')
            <x-ui.button :href="route('jamaat.births.create')" wire:navigate icon="baby">{{ __('registry.births.create') }}</x-ui.button>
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
            @forelse ($this->records as $b)
                <li wire:key="bm-{{ $b->id }}">
                    <a href="{{ route('jamaat.births.show', $b) }}" wire:navigate class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $b->child?->full_name }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$b->child?->date_of_birth?->translatedFormat('d M Y'), $b->household?->code, $b->registration_no])->filter()->implode(' · ') }}</p>
                        </div>
                        <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-ink-subtle" />
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="baby" :title="__('registry.births.empty')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="max-md:hidden" wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('registry.fields.registration_no') }}</x-ui.th>
                <x-ui.th>{{ __('registry.births.child') }}</x-ui.th>
                <x-ui.th>{{ __('residents.fields.date_of_birth') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('registry.fields.parents') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('residents.fields.household') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->records as $b)
                <tr wire:key="b-{{ $b->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td><a href="{{ route('jamaat.births.show', $b) }}" wire:navigate class="font-mono font-medium text-brand-700 hover:underline">{{ $b->registration_no }}</a></x-ui.td>
                    <x-ui.td>{{ $b->child?->full_name }} <span class="text-xs text-ink-muted">· {{ $b->child?->gender?->label() }}</span></x-ui.td>
                    <x-ui.td class="whitespace-nowrap">{{ $b->child?->date_of_birth?->translatedFormat('d M Y') }}</x-ui.td>
                    <x-ui.td class="hidden text-ink-muted md:table-cell">{{ collect([$b->father?->full_name, $b->mother?->full_name])->filter()->implode(' & ') ?: '—' }}</x-ui.td>
                    <x-ui.td class="hidden md:table-cell">{{ $b->household?->code }}</x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="baby" :title="__('registry.births.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->records->links() }}
    </x-ui.card>
</div>
