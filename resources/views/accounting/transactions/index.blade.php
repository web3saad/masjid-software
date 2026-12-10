<div>
    <x-ui.page-header :title="__('accounting.transactions.title')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.dashboard') }}" wire:navigate class="hover:text-ink">{{ __('accounting.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="hidden sm:inline-flex">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('accounts.record')
            <x-ui.button variant="secondary" icon="trending-down" :href="route('jamaat.accounts.expenses.create')" wire:navigate>{{ __('accounting.forms.expense') }}</x-ui.button>
            <x-ui.button icon="trending-up" :href="route('jamaat.accounts.income.create')" wire:navigate>{{ __('accounting.forms.income') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <div class="mb-4 grid grid-cols-3 gap-2 sm:gap-3">
        <x-ui.stat :label="__('accounting.totals.income')" :value="money($this->totals['income'])" icon="trending-up" />
        <x-ui.stat :label="__('accounting.totals.expense')" :value="money($this->totals['expense'])" icon="trending-down" tone="gold" />
        <x-ui.stat :label="__('accounting.totals.net')" :value="money(bcsub($this->totals['income'], $this->totals['expense'], 2))" icon="scale" tone="neutral" />
    </div>

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('accounting.transactions.search_placeholder')" class="min-w-0 flex-1 sm:min-w-[220px]" />
            <select wire:model.live="period" class="control w-auto shrink-0" aria-label="{{ __('common.labels.period') }}">
                @foreach (\App\Core\Support\Period::OPTIONS as $option)<option value="{{ $option }}">{{ __('common.periods.'.$option) }}</option>@endforeach
            </select>
            @if ($period === 'custom')
                <input type="date" wire:model.live="from" class="control w-auto" aria-label="{{ __('common.labels.from') }}">
                <input type="date" wire:model.live="to" class="control w-auto" aria-label="{{ __('common.labels.to') }}">
            @endif
            <div x-data="{ more: false }" class="contents">
            <button type="button" class="control flex w-auto shrink-0 items-center gap-1.5 sm:hidden" x-on:click="more = ! more"><x-ui.icon name="sliders-horizontal" class="size-4" />{{ __('common.actions.filters') }}</button>
            <div :class="more ? 'grid' : 'hidden'" class="w-full grid-cols-2 gap-2 sm:contents">
            <select wire:model.live="type" class="control w-auto" aria-label="{{ __('common.labels.type') }}">
                <option value="">{{ __('accounting.filters.all_types') }}</option>
                @foreach (\App\Modules\Accounting\Enums\TransactionType::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select>
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                @foreach (\App\Modules\Accounting\Enums\TransactionStatus::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select>
            <select wire:model.live="fund" class="control w-auto" aria-label="{{ __('accounting.fields.fund') }}">
                <option value="">{{ __('accounting.filters.all_funds') }}</option>
                @foreach ($this->filterOptions['funds'] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
            <select wire:model.live="account" class="control w-auto" aria-label="{{ __('accounting.fields.account') }}">
                <option value="">{{ __('accounting.filters.all_accounts') }}</option>
                @foreach ($this->filterOptions['accounts'] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
            </div>
            </div>
            <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x">{{ __('common.actions.clear_filters') }}</x-ui.button>
        </x-ui.filter-bar>

        {{-- Phones: one simple row per transaction. Larger screens: the table below. --}}
        <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60">
            @forelse ($this->transactions as $t)
                <li wire:key="tc-{{ $t->id }}">
                    <a href="{{ route('jamaat.accounts.transactions.show', $t) }}" wire:navigate class="flex items-start gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $t->categoryName() ?? $t->type->label() }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$t->transaction_date->translatedFormat('d M Y'), $t->voucher_no, $t->household?->code, $t->party_name])->filter()->implode(' · ') }}</p>
                            @if ($t->status->value !== 'posted')<x-ui.badge :enum="$t->status" class="mt-1" />@endif
                        </div>
                        <p @class(['tabular shrink-0 text-base font-semibold', 'text-brand-700' => $t->type->value === 'income', 'text-danger-700' => $t->type->value === 'expense'])>{{ $t->type->value === 'expense' ? '−' : '' }}{{ money($t->amount) }}</p>
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="wallet" :title="__('accounting.transactions.empty')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="hidden md:block" wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('common.labels.date') }}</x-ui.th>
                <x-ui.th>{{ __('accounting.fields.voucher_no') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.details') }}</x-ui.th>
                <x-ui.th class="hidden lg:table-cell">{{ __('accounting.fields.fund') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th align="right">{{ __('common.labels.amount') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->transactions as $t)
                <tr wire:key="t-{{ $t->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td class="whitespace-nowrap text-ink-muted">{{ $t->transaction_date->translatedFormat('d M Y') }}</x-ui.td>
                    <x-ui.td class="whitespace-nowrap">
                        <a href="{{ route('jamaat.accounts.transactions.show', $t) }}" wire:navigate class="font-mono text-xs font-medium text-brand-700 hover:underline">{{ $t->voucher_no ?? '#'.$t->id }}</a>
                    </x-ui.td>
                    <x-ui.td>
                        <p class="font-medium text-ink">{{ $t->categoryName() ?? $t->type->label() }}</p>
                        <p class="max-w-md truncate text-xs text-ink-muted">{{ collect([$t->household?->code, $t->party_name, $t->description])->filter()->implode(' · ') }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden text-ink-muted lg:table-cell">{{ $t->fund?->name }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$t->status" /></x-ui.td>
                    <x-ui.td align="right" @class(['font-semibold whitespace-nowrap', 'text-brand-700' => $t->type->value === 'income', 'text-danger-700' => $t->type->value === 'expense'])>
                        {{ $t->type->value === 'expense' ? '−' : '' }}{{ money($t->amount) }}
                    </x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="wallet" :title="__('accounting.transactions.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->transactions->links() }}
    </x-ui.card>
</div>
