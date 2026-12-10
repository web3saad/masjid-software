@php($d = $this->data)
@php($categories = \App\Modules\Accounting\Models\ExpenseCategory::whereIn('id', $d['expenseByCategory']->pluck('expense_category_id'))->get()->keyBy('id'))
<div>
    <x-ui.page-header :title="__('accounting.title')" :subtitle="__('accounting.subtitle')">
        @can('accounts.transfer')
            <x-ui.button variant="secondary" icon="arrow-right-left" :href="route('jamaat.accounts.transfers.create')" wire:navigate class="max-sm:hidden">{{ __('accounting.forms.transfer') }}</x-ui.button>
        @endcan
        @can('accounts.record')
            <x-ui.button variant="secondary" icon="trending-down" :href="route('jamaat.accounts.expenses.create')" wire:navigate class="flex-1 justify-center sm:flex-none">{{ __('accounting.forms.expense') }}</x-ui.button>
            <x-ui.button icon="trending-up" :href="route('jamaat.accounts.income.create')" wire:navigate class="flex-1 justify-center sm:flex-none">{{ __('accounting.forms.income') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <div class="hidden sm:block">
        @include('accounting.partials.section-nav', ['pending' => $d['pending']])
    </div>

    <div class="mb-6 grid grid-cols-2 gap-2 sm:gap-3 xl:grid-cols-4">
        <x-ui.stat :label="__('accounting.stats.income_month')" :value="money($d['income'])" icon="trending-up" tone="brand" tinted />
        <x-ui.stat :label="__('accounting.stats.expense_month')" :value="money($d['expense'])" icon="trending-down" tone="danger" tinted />
        <x-ui.stat :label="__('accounting.stats.pending')" :value="num($d['pending'])" icon="hourglass" tone="warning" tinted :href="auth()->user()->can('accounts.approve') ? route('jamaat.accounts.approvals') : null" />
        <x-ui.stat :label="__('accounting.stats.outstanding')" :value="money($d['outstanding'])" icon="calendar-clock" tone="gold" tinted :href="route('jamaat.collections.monthly')" />
    </div>

    <x-ui.card :title="__('accounting.balances.title')" :description="__('accounting.balances.subtitle')" :padded="false" class="mb-6">
        @if ($d['accounts']->isEmpty())
            <x-ui.empty-state icon="landmark" :title="__('accounting.no_accounts')">
                @can('accounts.setup')<x-ui.button size="sm" :href="route('jamaat.accounts.setup')" wire:navigate>{{ __('accounting.setup.title') }}</x-ui.button>@endcan
            </x-ui.empty-state>
        @else
            {{-- Phones: one simple card per account, with its fund split underneath. --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($d['accounts'] as $account)
                    <li class="px-4 py-3">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="min-w-0 truncate text-base font-medium text-ink">{{ $account->name }}</p>
                            @php($accTotal = $d['matrix']->where('financial_account_id', $account->id)->sum('balance'))
                            <p @class(['tabular shrink-0 text-base font-semibold', 'text-danger-700' => $accTotal < 0, 'text-brand-700' => $accTotal >= 0])>{{ money($accTotal) }}</p>
                        </div>
                        <dl class="mt-1 space-y-0.5 text-xs text-ink-muted">
                            @foreach ($d['funds'] as $fund)
                                @php($bal = $d['matrix']->first(fn ($r) => $r->financial_account_id == $account->id && $r->fund_id == $fund->id)?->balance ?? 0)
                                @if ((float) $bal !== 0.0)
                                    <div class="flex justify-between gap-3"><dt class="truncate">{{ $fund->name }}</dt><dd class="tabular shrink-0">{{ money($bal) }}</dd></div>
                                @endif
                            @endforeach
                        </dl>
                    </li>
                @endforeach
                <li class="flex items-baseline justify-between gap-3 bg-surface-warm px-4 py-3 font-semibold">
                    <span>{{ __('common.labels.total') }}</span><span class="tabular">{{ money($d['matrix']->sum('balance')) }}</span>
                </li>
            </ul>
            <x-ui.table class="hidden md:block">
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

    @include('accounting.partials.section-menu', ['pending' => $d['pending']])

    @if ($d['expenseByCategory']->isNotEmpty())
        <x-ui.card :title="__('accounting.stats.top_expenses')">
            <x-chart :config="['type' => 'bar', 'money' => true, 'horizontal' => true, 'labels' => $d['expenseByCategory']->map(fn ($r) => $categories[$r->expense_category_id]?->name)->all(), 'datasets' => [['label' => __('accounting.totals.expense'), 'data' => $d['expenseByCategory']->map(fn ($r) => (float) $r->total)->all(), 'color' => 'gold']]]" height="h-64" />
        </x-ui.card>
    @endif
</div>
