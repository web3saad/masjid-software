<div>
    <x-ui.page-header :title="__('accounting.transactions.title')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.dashboard') }}" wire:navigate class="hover:text-ink">{{ __('accounting.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="hidden sm:inline-flex">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('accounts.record')
            <x-ui.button variant="secondary" icon="trending-down" :href="route('jamaat.accounts.expenses.create')" wire:navigate class="flex-1 justify-center sm:flex-none">{{ __('accounting.forms.expense') }}</x-ui.button>
            <x-ui.button icon="trending-up" :href="route('jamaat.accounts.income.create')" wire:navigate class="flex-1 justify-center sm:flex-none">{{ __('accounting.forms.income') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <div class="mb-3 sm:hidden">
        <p class="text-xs text-ink-muted">{{ __('accounting.totals.net') }}</p>
        <p class="tabular text-2xl font-semibold leading-tight text-ink">{{ money(bcsub($this->totals['income'], $this->totals['expense'], 2)) }}</p>
        <p class="mt-0.5 text-xs text-ink-muted">{{ __('accounting.totals.income') }} <span class="text-brand-700">{{ money($this->totals['income']) }}</span> · {{ __('accounting.totals.expense') }} <span class="text-danger-700">{{ money($this->totals['expense']) }}</span></p>
    </div>
    <div class="mb-4 hidden grid-cols-3 gap-3 sm:grid">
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
            <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x" class="col-span-2 justify-center sm:col-span-1">{{ __('common.actions.clear_filters') }}</x-ui.button>
            </div>
            </div>
        </x-ui.filter-bar>

        {{-- Phones: transactions grouped by day, one simple row each. Larger screens: the table below. --}}
        <div class="md:hidden" wire:loading.class="opacity-60">
            @forelse ($this->transactions->getCollection()->groupBy(fn ($t) => $t->transaction_date->toDateString()) as $day => $rows)
                <p class="border-y border-line bg-surface-warm px-4 py-1.5 text-xs font-medium text-ink-muted first:border-t-0">{{ \Illuminate\Support\Carbon::parse($day)->translatedFormat('D, d M Y') }}</p>
                <ul class="divide-y divide-line">
                    @foreach ($rows as $t)
                        <li wire:key="tc-{{ $t->id }}">
                            <a href="{{ route('jamaat.accounts.transactions.show', $t) }}" wire:navigate class="flex items-start gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-base font-medium text-ink">{{ $t->categoryName() ?? $t->type->label() }}</p>
                                    @if ($detail = collect([$t->household?->code, $t->party_name, $t->description])->filter()->implode(' · '))
                                        <p class="truncate text-xs text-ink-subtle">{{ $detail }}</p>
                                    @endif
                                    @if ($t->status->value !== 'posted')<x-ui.badge :enum="$t->status" class="mt-1" />@endif
                                </div>
                                <p @class(['tabular shrink-0 text-base font-semibold', 'text-brand-700' => $t->type->value === 'income', 'text-danger-700' => $t->type->value === 'expense'])>{{ $t->type->value === 'expense' ? '−' : '' }}{{ money($t->amount) }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @empty
                <x-ui.empty-state icon="wallet" :title="__('accounting.transactions.empty')" />
            @endforelse
        </div>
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
