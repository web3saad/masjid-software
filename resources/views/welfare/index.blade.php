<div>
    <x-ui.page-header :title="__('welfare.title')" :subtitle="__('welfare.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="max-sm:hidden">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('welfare.manage')
            <x-ui.button :href="route('jamaat.welfare.create')" wire:navigate icon="plus">{{ __('welfare.actions.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.filter-bar class="max-sm:grid max-sm:grid-cols-2">
            <x-ui.search :placeholder="__('welfare.search_placeholder')" class="min-w-0 max-sm:col-span-2" />
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                <option value="open">{{ __('welfare.filters.open') }}</option>
                @foreach (\App\Modules\Welfare\Enums\WelfareStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="category" class="control w-auto max-sm:hidden" aria-label="{{ __('common.labels.category') }}">
                <option value="">{{ __('welfare.filters.all_categories') }}</option>
                @foreach (\App\Modules\Welfare\Enums\WelfareCategory::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @if ($search !== '' || $status !== '' || $category !== '')
                <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x">{{ __('common.actions.clear_filters') }}</x-ui.button>
            @endif
        </x-ui.filter-bar>

        {{-- Phones: one simple row per request. Larger screens: the table below. --}}
        <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60">
            @forelse ($this->requests as $r)
                <li wire:key="wm-{{ $r->id }}">
                    <a href="{{ route('jamaat.welfare.show', $r) }}" wire:navigate class="flex items-start gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">@if ($r->is_confidential)<x-ui.icon name="lock" class="mr-1 inline size-3.5 text-warning-700" />@endif{{ $r->applicant?->full_name }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$r->category->label(), $r->household?->code])->filter()->implode(' · ') }}</p>
                            <x-ui.badge :enum="$r->status" class="mt-1" />
                        </div>
                        <p class="tabular shrink-0 text-base font-semibold text-ink">{{ money($r->requested_amount) }}</p>
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="hand-heart" :title="__('welfare.empty')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="max-md:hidden" wire:loading.class="opacity-60">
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
