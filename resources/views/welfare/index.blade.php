<div>
    <x-ui.page-header :title="__('welfare.title')" :subtitle="__('welfare.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('welfare.manage')
            <x-ui.button :href="route('jamaat.welfare.create')" wire:navigate icon="plus">{{ __('welfare.actions.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('welfare.search_placeholder')" />
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                <option value="open">{{ __('welfare.filters.open') }}</option>
                @foreach (\App\Modules\Welfare\Enums\WelfareStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="category" class="control w-auto" aria-label="{{ __('common.labels.category') }}">
                <option value="">{{ __('welfare.filters.all_categories') }}</option>
                @foreach (\App\Modules\Welfare\Enums\WelfareCategory::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @if ($search !== '' || $status !== '' || $category !== '')
                <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x">{{ __('common.actions.clear_filters') }}</x-ui.button>
            @endif
        </x-ui.filter-bar>

        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('welfare.fields.request_no') }}</x-ui.th>
                <x-ui.th>{{ __('welfare.fields.applicant') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('common.labels.category') }}</x-ui.th>
                <x-ui.th align="right">{{ __('welfare.fields.requested_amount') }}</x-ui.th>
                <x-ui.th align="right" class="hidden md:table-cell">{{ __('welfare.fields.paid_amount') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
            </x-slot:head>

            @forelse ($this->requests as $r)
                <tr wire:key="w-{{ $r->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td class="whitespace-nowrap">
                        <a href="{{ route('jamaat.welfare.show', $r) }}" wire:navigate class="font-mono font-medium text-brand-700 hover:underline">{{ $r->request_no }}</a>
                        @if ($r->is_confidential)<x-ui.icon name="lock" class="ml-1 inline size-3.5 text-warning-700" />@endif
                    </x-ui.td>
                    <x-ui.td>
                        <p class="font-medium text-ink">{{ $r->applicant?->full_name }}</p>
                        <p class="text-xs text-ink-muted">{{ $r->household?->code }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden md:table-cell">{{ $r->category->label() }}</x-ui.td>
                    <x-ui.td align="right" class="tabular">{{ money($r->requested_amount) }}</x-ui.td>
                    <x-ui.td align="right" class="tabular hidden md:table-cell">{{ money($r->paid_amount ?? 0) }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$r->status" /></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="hand-heart" :title="__('welfare.empty')" /></td></tr>
            @endforelse
        </x-ui.table>

        {{ $this->requests->links() }}
    </x-ui.card>
</div>
