<div>
    <x-ui.page-header :title="__('marriages.title')" :subtitle="__('marriages.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('marriage.manage')
            <x-ui.button :href="route('jamaat.marriages.create')" wire:navigate icon="plus">{{ __('marriages.actions.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat :label="__('marriages.stats.open')" :value="num($this->counts['open'])" icon="hourglass" tone="warning" />
        <x-ui.stat :label="__('marriages.stats.approved')" :value="num($this->counts['approved'])" icon="circle-check" />
        <x-ui.stat :label="__('marriages.stats.completed_year')" :value="num($this->counts['completed_year'])" icon="heart-handshake" />
    </div>

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('marriages.search_placeholder')" />
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                <option value="open">{{ __('marriages.filters.open') }}</option>
                @foreach (\App\Modules\Marriage\Enums\MarriageStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="number" wire:model.live.debounce.500ms="year" min="1950" max="2100" placeholder="{{ __('marriages.filters.year') }}" class="control w-28" aria-label="{{ __('marriages.filters.year') }}">
            @if ($search !== '' || $status !== '' || $year !== '')
                <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x">{{ __('common.actions.clear_filters') }}</x-ui.button>
            @endif
        </x-ui.filter-bar>

        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('marriages.fields.application_no') }}</x-ui.th>
                <x-ui.th>{{ __('marriages.groom') }}</x-ui.th>
                <x-ui.th>{{ __('marriages.bride') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('marriages.fields.nikah_date') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
            </x-slot:head>

            @forelse ($this->marriages as $m)
                <tr wire:key="m-{{ $m->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td class="whitespace-nowrap">
                        <a href="{{ route('jamaat.marriages.show', $m) }}" wire:navigate class="font-mono font-medium text-brand-700 hover:underline">{{ $m->application_no }}</a>
                        @if ($m->record_no)<p class="font-mono text-xs text-ink-muted">{{ $m->record_no }}</p>@endif
                    </x-ui.td>
                    <x-ui.td>{{ $m->groom?->full_name }}</x-ui.td>
                    <x-ui.td>{{ $m->bride?->full_name }}</x-ui.td>
                    <x-ui.td class="hidden whitespace-nowrap text-ink-muted md:table-cell">{{ $m->nikah_date?->translatedFormat('d M Y') ?? '—' }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$m->status" /></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="heart-handshake" :title="__('marriages.empty')" /></td></tr>
            @endforelse
        </x-ui.table>

        {{ $this->marriages->links() }}
    </x-ui.card>
</div>
