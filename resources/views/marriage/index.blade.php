<div>
    <x-ui.page-header :title="__('marriages.title')" :subtitle="__('marriages.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="max-sm:hidden">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('marriage.manage')
            <x-ui.button :href="route('jamaat.marriages.create')" wire:navigate icon="plus">{{ __('marriages.actions.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <p class="mb-3 text-sm text-ink-muted sm:hidden">{{ __('marriages.stats.open') }} <span class="font-semibold text-ink">{{ num($this->counts['open']) }}</span> · {{ __('marriages.stats.approved') }} <span class="font-semibold text-ink">{{ num($this->counts['approved']) }}</span></p>
    <div class="mb-6 hidden gap-4 sm:grid sm:grid-cols-3">
        <x-ui.stat :label="__('marriages.stats.open')" :value="num($this->counts['open'])" icon="hourglass" tone="warning" />
        <x-ui.stat :label="__('marriages.stats.approved')" :value="num($this->counts['approved'])" icon="circle-check" />
        <x-ui.stat :label="__('marriages.stats.completed_year')" :value="num($this->counts['completed_year'])" icon="heart-handshake" />
    </div>

    <x-ui.card :padded="false">
        <x-ui.filter-bar class="max-sm:grid max-sm:grid-cols-2">
            <x-ui.search :placeholder="__('marriages.search_placeholder')" class="min-w-0 max-sm:col-span-2" />
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                <option value="open">{{ __('marriages.filters.open') }}</option>
                @foreach (\App\Modules\Marriage\Enums\MarriageStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="number" wire:model.live.debounce.500ms="year" min="1950" max="2100" placeholder="{{ __('marriages.filters.year') }}" class="control w-28 max-sm:hidden" aria-label="{{ __('marriages.filters.year') }}">
            @if ($search !== '' || $status !== '' || $year !== '')
                <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x">{{ __('common.actions.clear_filters') }}</x-ui.button>
            @endif
        </x-ui.filter-bar>

        {{-- Phones: one simple row per application. Larger screens: the table below. --}}
        <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60">
            @forelse ($this->marriages as $m)
                <li wire:key="mm-{{ $m->id }}">
                    <a href="{{ route('jamaat.marriages.show', $m) }}" wire:navigate class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $m->groom?->full_name }} <span class="text-ink-subtle">&amp;</span> {{ $m->bride?->full_name }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$m->application_no, $m->nikah_date?->translatedFormat('d M Y')])->filter()->implode(' · ') }}</p>
                        </div>
                        <x-ui.badge :enum="$m->status" class="shrink-0" />
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="heart-handshake" :title="__('marriages.empty')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="max-md:hidden" wire:loading.class="opacity-60">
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
