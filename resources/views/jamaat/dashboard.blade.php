<div>
    <x-ui.page-header :title="__('dashboard.jamaat.title')" :subtitle="__('dashboard.jamaat.subtitle', ['name' => auth()->user()->name])">
        {{-- Period filter --}}
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="period" class="control w-auto" aria-label="{{ __('common.labels.period') }}">
                @foreach (\App\Core\Support\Period::OPTIONS as $option)
                    <option value="{{ $option }}">{{ __('common.periods.'.$option) }}</option>
                @endforeach
            </select>
            @if ($period === 'custom')
                <input type="date" wire:model.live="from" class="control w-auto" aria-label="{{ __('common.labels.from') }}">
                <input type="date" wire:model.live="to" class="control w-auto" aria-label="{{ __('common.labels.to') }}">
            @endif
        </div>
    </x-ui.page-header>

    @error('to')
        <x-ui.alert tone="danger" class="mb-4">{{ $message }}</x-ui.alert>
    @enderror

    <div wire:loading.class="opacity-60" wire:target="period,from,to" class="space-y-6 transition-opacity">
        <p class="-mt-3 text-xs text-ink-muted max-sm:hidden">{{ __('dashboard.jamaat.showing_period', ['range' => $rangeLabel]) }}</p>

        {{-- Community --}}
        <div class="grid grid-cols-2 gap-3 md:grid-cols-2">
            <x-ui.stat :label="__('dashboard.jamaat.households')" :value="num($stats['households'])" :hint="__('dashboard.jamaat.active_count', ['count' => num($stats['active_households'])])" icon="house" />
            <x-ui.stat :label="__('dashboard.jamaat.residents')" :value="num($stats['residents'])" :hint="__('dashboard.jamaat.residents_hint')" icon="users" />
        </div>

        {{-- Money + pending --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <x-ui.stat :label="__('dashboard.jamaat.balance')" :value="money($stats['balance'])" :hint="__('dashboard.jamaat.all_funds')" icon="landmark" class="col-span-2 sm:order-last sm:col-span-1" />
            <x-ui.stat :label="__('dashboard.jamaat.income')" :value="money($stats['income'])" :hint="__('dashboard.jamaat.in_period')" icon="trending-up" />
            <x-ui.stat :label="__('dashboard.jamaat.expenses')" :value="money($stats['expense'])" :hint="__('dashboard.jamaat.in_period')" icon="trending-down" tone="gold" />
        </div>

        {{-- Phones: quick actions as simple boxes, right under the figures. --}}
        @if ($this->quickActions !== [])
            <div class="grid grid-cols-2 gap-2 md:hidden">
                @foreach ($this->quickActions as $action)
                    <a href="{{ route($action['route']) }}" wire:navigate class="flex min-h-20 flex-col items-center justify-center gap-1.5 rounded-lg border border-line bg-surface px-2 py-3 text-center active:bg-brand-50">
                        <x-ui.icon :name="$action['icon']" class="size-6 text-brand-700" />
                        <span class="text-sm font-medium leading-tight text-ink">{{ __($action['label']) }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Chart --}}
            <x-ui.card :title="__('dashboard.jamaat.chart_title')" class="max-md:hidden xl:col-span-2">
                <x-slot:actions>
                    <div class="inline-flex rounded-md border border-line-strong p-0.5 text-xs" role="tablist">
                        @foreach (['monthly', 'yearly'] as $mode)
                            <button type="button" wire:click="$set('chart', '{{ $mode }}')" role="tab" aria-selected="{{ $chart === $mode ? 'true' : 'false' }}"
                                @class(['rounded px-2.5 py-1 font-medium', 'bg-brand-700 text-white' => $chart === $mode, 'text-ink-muted hover:text-ink' => $chart !== $mode])>
                                {{ __('dashboard.jamaat.chart_'.$mode) }}
                            </button>
                        @endforeach
                    </div>
                </x-slot:actions>

                @if (array_sum($this->chartConfig['datasets'][0]['data']) + array_sum($this->chartConfig['datasets'][1]['data']) > 0)
                    <x-chart :config="$this->chartConfig" :label="__('dashboard.jamaat.chart_title')" height="h-72" />
                @else
                    <x-ui.empty-state icon="file-chart-column" :title="__('dashboard.jamaat.no_financial_data')" :description="__('dashboard.jamaat.no_financial_data_hint')" />
                @endif
            </x-ui.card>

            {{-- Fund balances --}}
            <x-ui.card :title="__('dashboard.jamaat.fund_balances')" :description="__('dashboard.jamaat.fund_balances_hint')" :padded="false">
                @if ($funds->isEmpty())
                    <x-ui.empty-state compact icon="landmark" :title="__('dashboard.jamaat.no_funds')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($funds as $fund)
                            <li class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-ink">{{ $fund->name }}</p>
                                    <x-ui.badge :enum="$fund->type" class="mt-1" />
                                </div>
                                <p class="tabular shrink-0 font-semibold text-ink">{{ money($fund->balance) }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Recent transactions --}}
            <x-ui.card :title="__('dashboard.jamaat.recent_transactions')" :padded="false" class="xl:col-span-2">
                @if ($transactions->isEmpty())
                    <x-ui.empty-state compact icon="wallet" :title="__('dashboard.jamaat.no_transactions')" />
                @else
                    <ul class="divide-y divide-line md:hidden">
                        @foreach ($transactions as $transaction)
                            <li wire:key="txm-{{ $transaction->id }}" class="flex items-start gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-base font-medium text-ink">{{ $transaction->categoryName() ?? $transaction->type->label() }}</p>
                                    <p class="truncate text-xs text-ink-subtle">{{ $transaction->transaction_date->translatedFormat('d M') }}@if ($transaction->status->value !== 'posted') · {{ $transaction->status->label() }}@endif</p>
                                </div>
                                <p @class(['tabular shrink-0 text-base font-semibold', 'text-brand-700' => $transaction->type->value === 'income', 'text-danger-700' => $transaction->type->value === 'expense'])>{{ $transaction->type->value === 'expense' ? '−' : '' }}{{ money($transaction->amount) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <x-ui.table class="max-md:hidden">
                        <x-slot:head>
                            <x-ui.th>{{ __('common.labels.date') }}</x-ui.th>
                            <x-ui.th>{{ __('dashboard.jamaat.description') }}</x-ui.th>
                            <x-ui.th class="hidden md:table-cell">{{ __('common.labels.status') }}</x-ui.th>
                            <x-ui.th align="right">{{ __('common.labels.amount') }}</x-ui.th>
                        </x-slot:head>
                        @foreach ($transactions as $transaction)
                            <tr wire:key="txn-{{ $transaction->id }}">
                                <x-ui.td class="whitespace-nowrap text-ink-muted">{{ $transaction->transaction_date->translatedFormat('d M') }}</x-ui.td>
                                <x-ui.td>
                                    <p class="font-medium text-ink">{{ $transaction->categoryName() ?? $transaction->type->label() }}</p>
                                    <p class="truncate text-xs text-ink-muted">{{ $transaction->voucher_no ?? '—' }} · {{ $transaction->fund->name }}</p>
                                </x-ui.td>
                                <x-ui.td class="hidden md:table-cell"><x-ui.badge :enum="$transaction->status" /></x-ui.td>
                                <x-ui.td align="right" @class(['font-semibold', 'text-brand-700' => $transaction->type->value === 'income', 'text-danger-700' => $transaction->type->value === 'expense'])>
                                    {{ $transaction->type->value === 'expense' ? '−' : '' }}{{ money($transaction->amount) }}
                                </x-ui.td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>

            {{-- Quick actions + upcoming events --}}
            <div class="space-y-6">
                @if ($this->quickActions !== [])
                    <x-ui.card :title="__('dashboard.quick.title')" class="max-md:hidden">
                        <div class="grid gap-2">
                            @foreach ($this->quickActions as $action)
                                <x-ui.button variant="secondary" :href="route($action['route'])" :icon="$action['icon']" class="w-full justify-start" wire:navigate>{{ __($action['label']) }}</x-ui.button>
                            @endforeach
                        </div>
                    </x-ui.card>
                @endif

                <x-ui.card :title="__('dashboard.jamaat.upcoming_events')" :padded="false">
                    @if ($events->isEmpty())
                        <x-ui.empty-state compact icon="calendar-days" :title="__('dashboard.jamaat.no_events')" />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($events as $event)
                                <li class="flex gap-3 px-5 py-3">
                                    <div class="grid w-11 shrink-0 place-items-center rounded-md bg-gold-50 py-1 text-center text-gold-700">
                                        <span class="text-[10px] font-semibold uppercase">{{ $event->starts_at->translatedFormat('M') }}</span>
                                        <span class="text-base font-semibold leading-none">{{ $event->starts_at->format('d') }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-ink">{{ $event->title }}</p>
                                        <p class="truncate text-xs text-ink-muted">{{ $event->is_all_day ? __('dashboard.jamaat.all_day') : $event->starts_at->translatedFormat('h:i A') }}@if ($event->venue) · {{ $event->venue }}@endif</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
        </div>

        <div class="grid gap-6 max-md:hidden xl:grid-cols-2">
            {{-- Recent registrations --}}
            <x-ui.card :title="__('dashboard.jamaat.recent_registrations')" :padded="false">
                @if ($residents->isEmpty())
                    <x-ui.empty-state compact icon="users" :title="__('dashboard.jamaat.no_residents')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($residents as $resident)
                            <li class="flex items-center gap-3 px-5 py-3">
                                <x-ui.avatar :initials="mb_strtoupper(mb_substr($resident->full_name, 0, 1))" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-ink">{{ $resident->displayName() }}</p>
                                    <p class="truncate text-xs text-ink-muted">{{ $resident->code }} · {{ $resident->household?->code ?? '—' }}</p>
                                </div>
                                <span class="shrink-0 text-xs text-ink-muted">{{ $resident->registration_date->translatedFormat('d M Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            {{-- Recent activity --}}
            <x-ui.card :title="__('dashboard.jamaat.recent_activity')" :padded="false">
                @if ($activity->isEmpty())
                    <x-ui.empty-state compact icon="scroll-text" :title="__('dashboard.jamaat.no_activity')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($activity as $log)
                            <li class="flex items-start gap-3 px-5 py-3">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-gold-500" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-ink">
                                        <span class="font-medium">{{ $log->user?->name ?? __('audit.system') }}</span>
                                        {{ __('audit.events.'.$log->event) }}
                                        @if ($log->auditable_type)
                                            <span class="text-ink-muted">{{ __('audit.subjects.'.$log->auditable_type) }} #{{ $log->auditable_id }}</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-ink-subtle">{{ $log->created_at->diffForHumans() }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
