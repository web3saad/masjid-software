<div class="mx-auto max-w-xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.dashboard') }}" wire:navigate class="hover:text-ink">{{ __('accounting.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    @if ($this->options['accounts'] === [])
        <x-ui.alert tone="warning" class="mb-6">
            {{ __('accounting.no_accounts') }}
            @can('accounts.setup')<a href="{{ route('jamaat.accounts.setup') }}" wire:navigate class="font-semibold underline">{{ __('accounting.setup.title') }}</a>@endcan
        </x-ui.alert>
    @endif

    <form wire:submit="save" x-data="dirtyForm" novalidate>
        <x-ui.card>
            <div class="space-y-5">
                {{-- 1. How much --}}
                <x-form.field :label="__('common.labels.amount').' (₹)'" for="amount" required>
                    <x-form.input name="amount" type="number" step="0.01" min="0.01" wire:model="amount" inputmode="decimal" placeholder="0.00" class="tabular !text-2xl font-semibold" />
                </x-form.field>

                {{-- 2. What for --}}
                @if ($kind === 'transfer')
                    <fieldset>
                        <legend class="mb-1.5 text-sm font-medium text-ink">{{ __('accounting.fields.transfer_type') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['account', 'fund'] as $tt)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="transferType" value="{{ $tt }}" class="peer sr-only">
                                    <span class="flex h-11 items-center justify-center rounded-md border border-line-strong bg-surface text-sm font-medium text-ink-muted transition peer-checked:border-brand-700 peer-checked:bg-brand-50 peer-checked:text-brand-800">{{ __('accounting.transfer.'.$tt) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1.5 text-xs text-ink-muted">{{ __('accounting.transfer.'.$transferType.'_help') }}</p>
                    </fieldset>
                @else
                    <x-form.field :label="__('common.labels.category')" for="category_id" required>
                        <x-form.select name="category_id" wire:model.live="category_id" :options="$this->options['categories']" :placeholder="__('common.labels.select')" />
                    </x-form.field>
                @endif

                {{-- 3. Where --}}
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.field :label="$kind === 'transfer' && $transferType === 'account' ? __('accounting.fields.from_account') : __('accounting.fields.account')" for="financial_account_id" required>
                        <x-form.select name="financial_account_id" wire:model="financial_account_id" :options="$this->options['accounts']" :placeholder="__('common.labels.select')" />
                    </x-form.field>

                    @if ($kind === 'transfer' && $transferType === 'account')
                        <x-form.field :label="__('accounting.fields.to_account')" for="to_account_id" required>
                            <x-form.select name="to_account_id" wire:model="to_account_id" :options="$this->options['accounts']" :placeholder="__('common.labels.select')" />
                        </x-form.field>
                    @endif

                    <x-form.field :label="$kind === 'transfer' && $transferType === 'fund' ? __('accounting.fields.from_fund') : __('accounting.fields.fund')" for="fund_id" required :hint="$kind === 'income' ? __('accounting.hints.fund_from_category') : null">
                        <x-form.select name="fund_id" wire:model="fund_id" :options="$this->options['funds']" :placeholder="__('common.labels.select')" />
                    </x-form.field>

                    @if ($kind === 'transfer' && $transferType === 'fund')
                        <x-form.field :label="__('accounting.fields.to_fund')" for="to_fund_id" required>
                            <x-form.select name="to_fund_id" wire:model="to_fund_id" :options="$this->options['funds']" :placeholder="__('common.labels.select')" />
                        </x-form.field>
                    @endif
                </div>

                {{-- 4. Note (needed for expenses and transfers, optional for income) --}}
                <x-form.field :label="__('common.labels.description')" for="description" :required="$kind !== 'income'">
                    <x-form.textarea name="description" wire:model="description" rows="2" />
                </x-form.field>

                {{-- 5. Date, and the less common details, tucked away --}}
                <div x-data="{ more: {{ $errors->hasAny(['payment_method', 'reference_no', 'household_id', 'party_name', 'transaction_date']) ? 'true' : 'false' }} }">
                    <button type="button" x-show="! more" x-on:click="more = true" class="text-sm font-medium text-brand-700 hover:underline">
                        {{ __('common.labels.date') }}: {{ \Illuminate\Support\Carbon::parse($transaction_date ?: now())->translatedFormat('j M Y') }}@if ($kind !== 'transfer') · {{ __('accounting.fields.payment_method') }}, {{ __('accounting.fields.household_payer') }}…@endif
                    </button>
                    <div x-show="more" x-cloak class="space-y-5">
                        <x-form.field :label="__('common.labels.date')" for="transaction_date" required>
                            <x-form.input name="transaction_date" type="date" wire:model="transaction_date" max="{{ now()->toDateString() }}" />
                        </x-form.field>

                        @if ($kind !== 'transfer')
                            <x-form.field :label="__('accounting.fields.payment_method')" for="payment_method" required>
                                <x-form.select name="payment_method" wire:model="payment_method" :options="\App\Modules\Accounting\Enums\PaymentMethod::options()" />
                            </x-form.field>
                            <x-form.field :label="__('accounting.fields.reference_no')" for="reference_no" :hint="__('accounting.hints.reference_no')">
                                <x-form.input name="reference_no" wire:model="reference_no" />
                            </x-form.field>
                            <x-form.field :label="$kind === 'income' ? __('accounting.fields.household_payer') : __('accounting.fields.household_beneficiary')" for="household_id">
                                <x-form.lookup name="household_id" method="lookupHouseholds" :label="$household ? $household->code.' · '.($household->head?->full_name ?? $household->house_name) : ''" />
                                @if ($this->outstanding !== null)
                                    <p class="mt-1 text-xs {{ (float) $this->outstanding > 0 ? 'text-danger-700' : 'text-ink-muted' }}">{{ __('households.outstanding') }}: {{ money($this->outstanding) }}</p>
                                @endif
                            </x-form.field>
                            <x-form.field :label="$kind === 'income' ? __('accounting.fields.party_donor') : __('accounting.fields.party_vendor')" for="party_name" :hint="__('accounting.hints.party')">
                                <x-form.input name="party_name" wire:model="party_name" />
                            </x-form.field>
                        @endif
                    </div>
                </div>
            </div>

            @if ($kind === 'expense')
                <x-ui.alert tone="info" class="mt-5">{{ __('accounting.hints.expense_approval') }}</x-ui.alert>
            @elseif ($kind === 'transfer' && $transferType === 'fund')
                <x-ui.alert tone="info" class="mt-5">{{ __('accounting.hints.fund_transfer_approval') }}</x-ui.alert>
            @endif

            <div class="mt-6 flex gap-2 border-t border-line pt-4 sm:justify-end">
                <x-ui.button variant="secondary" :href="route('jamaat.accounts.transactions.index')" wire:navigate class="flex-1 justify-center sm:flex-none">{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button type="submit" loading="save" class="flex-[2] justify-center sm:flex-none">{{ __('accounting.actions.save_'.$kind) }}</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</div>
