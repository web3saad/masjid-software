<div class="mx-auto max-w-3xl">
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
            <div class="grid gap-5 sm:grid-cols-2">
                @if ($kind === 'transfer')
                    <x-form.field :label="__('accounting.fields.transfer_type')" for="transferType" class="sm:col-span-2">
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2"><input type="radio" wire:model.live="transferType" value="account" class="accent-brand-700"> {{ __('accounting.transfer.account') }}</label>
                            <label class="flex items-center gap-2"><input type="radio" wire:model.live="transferType" value="fund" class="accent-brand-700"> {{ __('accounting.transfer.fund') }}</label>
                        </div>
                        <p class="mt-1 text-xs text-ink-muted">{{ __('accounting.transfer.'.$transferType.'_help') }}</p>
                    </x-form.field>
                @else
                    <x-form.field :label="__('common.labels.category')" for="category_id" required>
                        <x-form.select name="category_id" wire:model.live="category_id" :options="$this->options['categories']" :placeholder="__('common.labels.select')" />
                    </x-form.field>
                @endif

                <x-form.field :label="__('common.labels.date')" for="transaction_date" required>
                    <x-form.input name="transaction_date" type="date" wire:model="transaction_date" max="{{ now()->toDateString() }}" />
                </x-form.field>

                <x-form.field :label="__('common.labels.amount').' (₹)'" for="amount" required>
                    <x-form.input name="amount" type="number" step="0.01" min="0.01" wire:model="amount" inputmode="decimal" class="tabular text-base font-semibold" />
                </x-form.field>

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

                <x-form.field :label="__('common.labels.description')" for="description" :required="$kind !== 'income'" class="sm:col-span-2">
                    <x-form.textarea name="description" wire:model="description" rows="2" />
                </x-form.field>
            </div>

            @if ($kind === 'expense')
                <x-ui.alert tone="info" class="mt-5">{{ __('accounting.hints.expense_approval') }}</x-ui.alert>
            @elseif ($kind === 'transfer' && $transferType === 'fund')
                <x-ui.alert tone="info" class="mt-5">{{ __('accounting.hints.fund_transfer_approval') }}</x-ui.alert>
            @endif

            <div class="mt-6 flex justify-end gap-2 border-t border-line pt-4">
                <x-ui.button variant="secondary" :href="route('jamaat.accounts.transactions.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button type="submit" loading="save">{{ __('accounting.actions.save_'.$kind) }}</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</div>
