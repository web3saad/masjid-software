@php($d = $this->data)
@php($categories = \App\Modules\Accounting\Models\ExpenseCategory::whereIn('id', $d['expenseByCategory']->pluck('expense_category_id'))->get()->keyBy('id'))
<div>
    <x-ui.page-header :title="__('accounting.title')" :subtitle="__('accounting.subtitle')">
        @can('accounts.transfer')
            <x-ui.button variant="secondary" icon="arrow-right-left" :href="route('jamaat.accounts.transfers.create')" wire:navigate>{{ __('accounting.forms.transfer') }}</x-ui.button>
        @endcan
        @can('accounts.record')
            <x-ui.button variant="secondary" icon="trending-down" :href="route('jamaat.accounts.expenses.create')" wire:navigate>{{ __('accounting.forms.expense') }}</x-ui.button>
            <x-ui.button icon="trending-up" :href="route('jamaat.accounts.income.create')" wire:navigate>{{ __('accounting.forms.income') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <nav class="mb-6 flex flex-wrap gap-2 text-sm">
        <x-ui.button size="sm" variant="secondary" icon="list" :href="route('jamaat.accounts.transactions.index')" wire:navigate>{{ __('accounting.transactions.title') }}</x-ui.button>
        @can('accounts.approve')<x-ui.button size="sm" variant="secondary" icon="list-checks" :href="route('jamaat.accounts.approvals')" wire:navigate>{{ __('accounting.approvals.title') }} @if ($d['pending'])<x-ui.badge tone="warning">{{ $d['pending'] }}</x-ui.badge>@endif</x-ui.button>@endcan
        <x-ui.button size="sm" variant="secondary" icon="calendar-clock" :href="route('jamaat.collections.monthly')" wire:navigate>{{ __('accounting.dues.title') }}</x-ui.button>
        @can('accounts.setup')<x-ui.button size="sm" variant="secondary" icon="settings-2" :href="route('jamaat.accounts.setup')" wire:navigate>{{ __('accounting.setup.title') }}</x-ui.button>@endcan
        @can('accounts.close_year')<x-ui.button size="sm" variant="secondary" icon="calendar-range" :href="route('jamaat.accounts.years')" wire:navigate>{{ __('accounting.years.title') }}</x-ui.button>@endcan
    </nav>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('accounting.stats.income_month')" :value="money($d['income'])" icon="trending-up" />
        <x-ui.stat :label="__('accounting.stats.expense_month')" :value="money($d['expense'])" icon="trending-down" tone="gold" />
        <x-ui.stat :label="__('accounting.stats.pending')" :value="num($d['pending'])" icon="hourglass" tone="warning" :href="auth()->user()->can('accounts.approve') ? route('jamaat.accounts.approvals') : null" />
        <x-ui.stat :label="__('accounting.stats.outstanding')" :value="money($d['outstanding'])" icon="calendar-clock" tone="danger" :href="route('jamaat.collections.monthly')" />
    </div>

    <x-ui.card :title="__('accounting.balances.title')" :description="__('accounting.balances.subtitle')" :padded="false" class="mb-6">
        @if ($d['accounts']->isEmpty())
            <x-ui.empty-state icon="landmark" :title="__('accounting.no_accounts')">
                @can('accounts.setup')<x-ui.button size="sm" :href="route('jamaat.accounts.setup')" wire:navigate>{{ __('accounting.setup.title') }}</x-ui.button>@endcan
            </x-ui.empty-state>
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>{{ __('accounting.fields.account') }}</x-ui.th>
                    @foreach ($d['funds'] as $fund)<x-ui.th align="right">{{ $fund->name }}</x-ui.th>@endforeach
                    <x-ui.th align="right">{{ __('common.labels.total') }}</x-ui.th>
                </x-slot:head>
                @foreach ($d['accounts'] as $account)
                    <tr>
                        <x-ui.td><span class="font-medium text-ink">{{ $account->name }}</span> <span class="text-xs text-ink-muted">{{ $account->type->label() }}</span></x-ui.td>
                        @foreach ($d['funds'] as $fund)
                            <x-ui.td align="right">{{ money($d['matrix']->first(fn ($r) => $r->financial_account_id == $account->id && $r->fund_id == $fund->id)?->balance ?? 0) }}</x-ui.td>
                        @endforeach
                        <x-ui.td align="right" class="font-semibold">{{ money($d['matrix']->where('financial_account_id', $account->id)->sum('balance')) }}</x-ui.td>
                    </tr>
                @endforeach
                <tr class="bg-surface-warm font-semibold">
                    <x-ui.td>{{ __('common.labels.total') }}</x-ui.td>
                    @foreach ($d['funds'] as $fund)
                        <x-ui.td align="right">{{ money($d['matrix']->where('fund_id', $fund->id)->sum('balance')) }}</x-ui.td>
                    @endforeach
                    <x-ui.td align="right">{{ money($d['matrix']->sum('balance')) }}</x-ui.td>
                </tr>
            </x-ui.table>
        @endif
    </x-ui.card>

    @if ($d['expenseByCategory']->isNotEmpty())
        <x-ui.card :title="__('accounting.stats.top_expenses')">
            <x-chart :config="['type' => 'bar', 'money' => true, 'horizontal' => true, 'labels' => $d['expenseByCategory']->map(fn ($r) => $categories[$r->expense_category_id]?->name)->all(), 'datasets' => [['label' => __('accounting.totals.expense'), 'data' => $d['expenseByCategory']->map(fn ($r) => (float) $r->total)->all(), 'color' => 'gold']]]" height="h-64" />
        </x-ui.card>
    @endif
</div>
