<div>
    <x-ui.page-header :title="__('households.title')" :subtitle="__('households.subtitle')">
        <x-ui.button variant="secondary" icon="map-pin" :href="route('jamaat.areas.index')" wire:navigate class="max-sm:hidden">{{ __('areas.title') }}</x-ui.button>
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="max-sm:hidden">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('households.manage')
            <x-ui.button :href="route('jamaat.households.create')" wire:navigate icon="house-plus">{{ __('households.actions.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.filter-bar class="max-sm:grid max-sm:grid-cols-2">
            <x-ui.search :placeholder="__('households.search_placeholder')" class="min-w-0 max-sm:col-span-2" />
            <select wire:model.live="area" class="control w-auto" aria-label="{{ __('households.fields.area') }}">
                <option value="">{{ __('households.filters.all_areas') }}</option>
                @foreach ($this->areas as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                @foreach (\App\Modules\Community\Enums\HouseholdStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @if ($search !== '' || $area !== '' || $status !== 'active')
                <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x">{{ __('common.actions.clear_filters') }}</x-ui.button>
            @endif
        </x-ui.filter-bar>

        {{-- Phones: one simple row per household. Larger screens: the table below. --}}
        <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60">
            @forelse ($this->households as $household)
                <li wire:key="hhm-{{ $household->id }}">
                    <a href="{{ route('jamaat.households.show', $household) }}" wire:navigate class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $household->head?->displayName() ?? $household->house_name ?? '—' }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$household->code, $household->area?->name, $household->mobile ?: $household->head?->mobile])->filter()->implode(' · ') }}</p>
                            @if ($household->status->value !== 'active')<x-ui.badge :enum="$household->status" class="mt-1" />@endif
                        </div>
                        <span class="flex shrink-0 items-center gap-1 text-sm text-ink-muted"><x-ui.icon name="users" class="size-4" />{{ $household->members_count }}</span>
                        <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-ink-subtle" />
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="house" :title="__('households.empty.title')" :description="__('households.empty.description')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="max-md:hidden" wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th sortable="code" :sort-by="$sortBy" :sort-direction="$sortDirection">{{ __('households.fields.code') }}</x-ui.th>
                <x-ui.th>{{ __('households.fields.head') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('households.fields.address_line') }}</x-ui.th>
                <x-ui.th class="hidden lg:table-cell">{{ __('households.fields.area') }}</x-ui.th>
                <x-ui.th sortable="members_count" :sort-by="$sortBy" :sort-direction="$sortDirection" align="right">{{ __('households.fields.members') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
            </x-slot:head>

            @forelse ($this->households as $household)
                <tr wire:key="hh-{{ $household->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td class="whitespace-nowrap">
                        <a href="{{ route('jamaat.households.show', $household) }}" wire:navigate class="font-mono font-medium text-brand-700 hover:underline">{{ $household->code }}</a>
                    </x-ui.td>
                    <x-ui.td>
                        <p class="font-medium text-ink">{{ $household->head?->displayName() ?? '—' }}</p>
                        <p class="text-xs text-ink-muted">{{ $household->mobile ?: $household->head?->mobile }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden max-w-xs truncate text-ink-muted md:table-cell">{{ collect([$household->house_name, $household->house_number, $household->address_line])->filter()->implode(', ') }}</x-ui.td>
                    <x-ui.td class="hidden text-ink-muted lg:table-cell">{{ $household->area?->name }}</x-ui.td>
                    <x-ui.td align="right">{{ $household->members_count }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$household->status" /></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6">
                    <x-ui.empty-state icon="house" :title="__('households.empty.title')" :description="__('households.empty.description')" />
                </td></tr>
            @endforelse
        </x-ui.table>

        {{ $this->households->links() }}
    </x-ui.card>
</div>
