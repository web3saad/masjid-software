@php($r = $this->records)
<div>
    <x-ui.page-header :title="__('accounting.setup.title')" :subtitle="__('accounting.setup.subtitle')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.dashboard') }}" wire:navigate class="hover:text-ink">{{ __('accounting.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <x-ui.tabs :active="$tab" :tabs="['accounts' => __('accounting.setup.tabs.accounts'), 'funds' => __('accounting.setup.tabs.funds'), 'income' => __('accounting.setup.tabs.income'), 'expense' => __('accounting.setup.tabs.expense'), 'opening' => __('accounting.setup.tabs.opening')]" />

    @if ($tab === 'accounts')
        <x-ui.card :padded="false">
            <x-slot:actions><x-ui.button size="sm" icon="plus" wire:click="edit('account')">{{ __('common.actions.add') }}</x-ui.button></x-slot:actions>
            <ul class="divide-y divide-line md:hidden">
                @forelse ($r['accounts'] as $a)
                    <li wire:key="ac-{{ $a->id }}" class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $a->name }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$a->type->label(), $a->bank_name, $a->account_number_last4 ? '••'.$a->account_number_last4 : null])->filter()->implode(' · ') }}</p>
                            @unless ($a->is_active)<x-ui.badge tone="neutral" class="mt-1">{{ __('common.labels.inactive') }}</x-ui.badge>@endunless
                        </div>
                        <x-ui.button size="sm" variant="secondary" wire:click="edit('account', {{ $a->id }})">{{ __('common.actions.edit') }}</x-ui.button>
                    </li>
                @empty
                    <li><x-ui.empty-state compact icon="landmark" :title="__('accounting.no_accounts')" /></li>
                @endforelse
            </ul>
            <x-ui.table class="hidden md:block">
                <x-slot:head>
                    <x-ui.th>{{ __('common.labels.name') }}</x-ui.th><x-ui.th>{{ __('common.labels.type') }}</x-ui.th><x-ui.th>{{ __('accounting.fields.bank') }}</x-ui.th><x-ui.th>{{ __('common.labels.status') }}</x-ui.th><x-ui.th />
                </x-slot:head>
                @forelse ($r['accounts'] as $a)
                    <tr wire:key="a-{{ $a->id }}">
                        <x-ui.td class="font-medium">{{ $a->name }}</x-ui.td>
                        <x-ui.td>{{ $a->type->label() }}</x-ui.td>
                        <x-ui.td class="text-ink-muted">{{ collect([$a->bank_name, $a->account_number_last4 ? '••'.$a->account_number_last4 : null, $a->ifsc])->filter()->implode(' · ') ?: '—' }}</x-ui.td>
                        <x-ui.td><x-ui.badge :tone="$a->is_active ? 'success' : 'neutral'">{{ $a->is_active ? __('common.labels.active') : __('common.labels.inactive') }}</x-ui.badge></x-ui.td>
                        <x-ui.td align="right"><x-ui.button size="sm" variant="ghost" wire:click="edit('account', {{ $a->id }})">{{ __('common.actions.edit') }}</x-ui.button></x-ui.td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-ui.empty-state compact icon="landmark" :title="__('accounting.no_accounts')" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
    @elseif ($tab === 'funds')
        <x-ui.card :padded="false">
            <x-slot:actions><x-ui.button size="sm" icon="plus" wire:click="edit('fund')">{{ __('common.actions.add') }}</x-ui.button></x-slot:actions>
            <ul class="divide-y divide-line md:hidden">
                @foreach ($r['funds'] as $f)
                    <li wire:key="fc-{{ $f->id }}" class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $f->name }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5"><x-ui.badge :enum="$f->type" />@unless ($f->is_active)<x-ui.badge tone="neutral">{{ __('common.labels.inactive') }}</x-ui.badge>@endunless</div>
                        </div>
                        <x-ui.button size="sm" variant="secondary" wire:click="edit('fund', {{ $f->id }})">{{ __('common.actions.edit') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
            <x-ui.table class="hidden md:block">
                <x-slot:head><x-ui.th>{{ __('common.labels.name') }}</x-ui.th><x-ui.th>{{ __('common.labels.type') }}</x-ui.th><x-ui.th>{{ __('accounting.setup.may_pay') }}</x-ui.th><x-ui.th>{{ __('common.labels.status') }}</x-ui.th><x-ui.th /></x-slot:head>
                @foreach ($r['funds'] as $f)
                    <tr wire:key="f-{{ $f->id }}">
                        <x-ui.td><span class="font-medium">{{ $f->name }}</span> <span class="font-mono text-xs text-ink-muted">{{ $f->code }}</span></x-ui.td>
                        <x-ui.td><x-ui.badge :enum="$f->type" /></x-ui.td>
                        <x-ui.td class="text-xs text-ink-muted">{{ $f->type->value === 'general' ? __('accounting.setup.any_category') : ($f->payableCategories->pluck('name')->implode(', ') ?: __('common.labels.none')) }}</x-ui.td>
                        <x-ui.td><x-ui.badge :tone="$f->is_active ? 'success' : 'neutral'">{{ $f->is_active ? __('common.labels.active') : __('common.labels.inactive') }}</x-ui.badge></x-ui.td>
                        <x-ui.td align="right"><x-ui.button size="sm" variant="ghost" wire:click="edit('fund', {{ $f->id }})">{{ __('common.actions.edit') }}</x-ui.button></x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @elseif ($tab === 'income' || $tab === 'expense')
        <x-ui.card :padded="false">
            <x-slot:actions><x-ui.button size="sm" icon="plus" wire:click="edit('{{ $tab }}')">{{ __('common.actions.add') }}</x-ui.button></x-slot:actions>
            <ul class="divide-y divide-line md:hidden">
                @foreach ($r[$tab] as $c)
                    <li wire:key="cc-{{ $tab }}-{{ $c->id }}" class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $c->name }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                @if ($tab === 'income' && $c->is_contribution)<x-ui.badge tone="accent">{{ __('accounting.setup.contribution') }}</x-ui.badge>@endif
                                @if ($tab === 'expense' && $c->requires_approval)<x-ui.badge tone="warning">{{ __('accounting.setup.requires_approval') }}</x-ui.badge>@endif
                                @unless ($c->is_active)<x-ui.badge tone="neutral">{{ __('common.labels.inactive') }}</x-ui.badge>@endunless
                            </div>
                        </div>
                        <x-ui.button size="sm" variant="secondary" wire:click="edit('{{ $tab }}', {{ $c->id }})">{{ __('common.actions.edit') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
            <x-ui.table class="hidden md:block">
                <x-slot:head>
                    <x-ui.th>{{ __('common.labels.name') }}</x-ui.th><x-ui.th>{{ __('common.labels.code') }}</x-ui.th>
                    <x-ui.th>{{ $tab === 'income' ? __('accounting.setup.default_fund') : __('accounting.setup.requires_approval') }}</x-ui.th>
                    <x-ui.th>{{ __('common.labels.status') }}</x-ui.th><x-ui.th />
                </x-slot:head>
                @foreach ($r[$tab] as $c)
                    <tr wire:key="c-{{ $tab }}-{{ $c->id }}">
                        <x-ui.td class="font-medium">{{ $c->name }} @if ($tab === 'income' && $c->is_contribution)<x-ui.badge tone="accent">{{ __('accounting.setup.contribution') }}</x-ui.badge>@endif</x-ui.td>
                        <x-ui.td class="font-mono text-xs text-ink-muted">{{ $c->code }}</x-ui.td>
                        <x-ui.td>{{ $tab === 'income' ? $c->defaultFund?->name : ($c->requires_approval ? __('common.labels.yes') : __('common.labels.no')) }}</x-ui.td>
                        <x-ui.td><x-ui.badge :tone="$c->is_active ? 'success' : 'neutral'">{{ $c->is_active ? __('common.labels.active') : __('common.labels.inactive') }}</x-ui.badge></x-ui.td>
                        <x-ui.td align="right"><x-ui.button size="sm" variant="ghost" wire:click="edit('{{ $tab }}', {{ $c->id }})">{{ __('common.actions.edit') }}</x-ui.button></x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card :title="__('accounting.setup.add_opening')">
                <p class="mb-4 text-xs text-ink-muted">{{ __('accounting.setup.opening_help') }}</p>
                <form wire:submit="addOpeningBalance" class="space-y-4">
                    <x-form.field :label="__('accounting.fields.account')" for="ob_account" required>
                        <x-form.select name="ob_account" wire:model="ob_account" :options="$this->selectOptions['accounts']" :placeholder="__('common.labels.select')" />
                    </x-form.field>
                    <x-form.field :label="__('accounting.fields.fund')" for="ob_fund" required>
                        <x-form.select name="ob_fund" wire:model="ob_fund" :options="$this->selectOptions['funds']" :placeholder="__('common.labels.select')" />
                    </x-form.field>
                    <x-form.field :label="__('common.labels.amount')" for="ob_amount" required>
                        <x-form.input name="ob_amount" type="number" step="0.01" min="0.01" wire:model="ob_amount" />
                    </x-form.field>
                    <x-form.field :label="__('common.labels.date')" for="ob_date" required>
                        <x-form.input name="ob_date" type="date" wire:model="ob_date" />
                    </x-form.field>
                    <x-ui.button type="submit" loading="addOpeningBalance">{{ __('common.actions.save') }}</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card :title="__('accounting.setup.tabs.opening')" :padded="false" class="lg:col-span-2">
                <x-ui.table>
                    <x-slot:head><x-ui.th>{{ __('common.labels.date') }}</x-ui.th><x-ui.th>{{ __('accounting.fields.account') }}</x-ui.th><x-ui.th>{{ __('accounting.fields.fund') }}</x-ui.th><x-ui.th>{{ __('common.labels.status') }}</x-ui.th><x-ui.th align="right">{{ __('common.labels.amount') }}</x-ui.th></x-slot:head>
                    @forelse ($r['openings'] as $o)
                        <tr>
                            <x-ui.td><a href="{{ route('jamaat.accounts.transactions.show', $o) }}" wire:navigate class="text-brand-700 hover:underline">{{ $o->transaction_date->translatedFormat('d M Y') }}</a></x-ui.td>
                            <x-ui.td>{{ $o->account->name }}</x-ui.td><x-ui.td>{{ $o->fund->name }}</x-ui.td>
                            <x-ui.td><x-ui.badge :enum="$o->status" /></x-ui.td>
                            <x-ui.td align="right">{{ money($o->amount) }}</x-ui.td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-ui.empty-state compact icon="scale" :title="__('accounting.setup.no_opening')" /></td></tr>
                    @endforelse
                </x-ui.table>
            </x-ui.card>
        </div>
    @endif

    {{-- Edit modal --}}
    <div x-data="{ open: $wire.entangle('editing') }" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" @keydown.escape.window="open = null">
        <div class="absolute inset-0 bg-ink/40" @click="open = null"></div>
        <div class="relative w-full overflow-hidden rounded-xl bg-surface shadow-pop sm:max-w-lg">
            <div class="border-b border-line px-5 py-4"><h2 class="text-[15px] font-semibold">{{ $editing ? __('accounting.setup.edit_'.$editing) : '' }}</h2></div>
            <div class="max-h-[70vh] space-y-4 overflow-y-auto px-5 py-4">
                @if ($editing === 'account')
                    <x-form.field :label="__('common.labels.name')" for="form.name" required><x-form.input name="form.name" wire:model="form.name" /></x-form.field>
                    <x-form.field :label="__('common.labels.type')" for="form.type" required><x-form.select name="form.type" wire:model.live="form.type" :options="\App\Modules\Accounting\Enums\AccountType::options()" /></x-form.field>
                    @if (($form['type'] ?? '') === 'bank')
                        <x-form.field :label="__('accounting.fields.bank')" for="form.bank_name"><x-form.input name="form.bank_name" wire:model="form.bank_name" /></x-form.field>
                        <div class="grid grid-cols-2 gap-4">
                            <x-form.field :label="__('accounting.fields.last4')" for="form.account_number_last4"><x-form.input name="form.account_number_last4" wire:model="form.account_number_last4" maxlength="4" inputmode="numeric" /></x-form.field>
                            <x-form.field label="IFSC" for="form.ifsc"><x-form.input name="form.ifsc" wire:model="form.ifsc" maxlength="11" /></x-form.field>
                        </div>
                    @endif
                @elseif ($editing)
                    <x-form.field :label="__('areas.fields.name_en')" for="form.name_en" required><x-form.input name="form.name_en" wire:model="form.name_en" /></x-form.field>
                    <x-form.field :label="__('areas.fields.name_kn')" for="form.name_kn"><x-form.input name="form.name_kn" wire:model="form.name_kn" /></x-form.field>
                    <x-form.field :label="__('areas.fields.name_ml')" for="form.name_ml"><x-form.input name="form.name_ml" wire:model="form.name_ml" /></x-form.field>
                    <x-form.field :label="__('common.labels.code')" for="form.code" required><x-form.input name="form.code" wire:model="form.code" /></x-form.field>
                    @if ($editing === 'fund')
                        <x-form.field :label="__('common.labels.type')" for="form.type" required><x-form.select name="form.type" wire:model.live="form.type" :options="\App\Modules\Accounting\Enums\FundType::options()" /></x-form.field>
                        <x-form.field :label="__('common.labels.description')" for="form.description"><x-form.textarea name="form.description" wire:model="form.description" rows="2" /></x-form.field>
                        @if (($form['type'] ?? '') !== 'general')
                            <div>
                                <p class="text-xs font-medium text-ink">{{ __('accounting.setup.may_pay') }}</p>
                                <p class="text-xs text-ink-muted">{{ __('accounting.setup.may_pay_help') }}</p>
                                <div class="mt-2 grid gap-1 sm:grid-cols-2">
                                    @foreach ($this->selectOptions['expense'] as $id => $name)
                                        <x-form.checkbox name="form.categories[]" :value="(string) $id" wire:model="form.categories" :label="$name" />
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @elseif ($editing === 'income')
                        <x-form.field :label="__('accounting.setup.default_fund')" for="form.default_fund_id" required><x-form.select name="form.default_fund_id" wire:model="form.default_fund_id" :options="$this->selectOptions['funds']" :placeholder="__('common.labels.select')" /></x-form.field>
                        <x-form.checkbox name="form.is_contribution" wire:model="form.is_contribution" :label="__('accounting.setup.contribution')" :description="__('accounting.setup.contribution_help')" />
                    @elseif ($editing === 'expense')
                        <x-form.checkbox name="form.requires_approval" wire:model="form.requires_approval" :label="__('accounting.setup.requires_approval')" />
                    @endif
                @endif
                @if ($editing)
                    <x-form.checkbox name="form.is_active" wire:model="form.is_active" :label="__('common.labels.active')" />
                @endif
            </div>
            <div class="flex justify-end gap-2 border-t border-line bg-surface-warm px-5 py-3">
                <x-ui.button variant="secondary" @click="open = null">{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button wire:click="save" loading="save">{{ __('common.actions.save') }}</x-ui.button>
            </div>
        </div>
    </div>
</div>
