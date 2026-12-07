<x-ui.modal wire:model="showCollect" :title="__('accounting.collections.collect.title')">
    <form wire:submit="saveCollect" id="collect-form" class="space-y-4">
        <div class="rounded-lg bg-surface-warm px-3 py-2.5 text-sm">
            <p class="font-medium text-ink">{{ $this->collectFor }}</p>
            <p class="text-xs text-ink-muted">{{ __('accounting.collections.collect.pending', ['amount' => money($this->collectPending)]) }}</p>
        </div>

        @if (empty($this->collectAccounts))
            <x-ui.alert tone="warning">{{ __('accounting.collections.collect.no_account') }}</x-ui.alert>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.field :label="__('accounting.collections.collect.amount')" for="payment.amount" required>
                <x-form.input name="payment.amount" wire:model="payment.amount" type="number" step="0.01" min="1" inputmode="decimal" />
            </x-form.field>
            <x-form.field :label="__('accounting.collections.collect.date')" for="payment.transaction_date" required>
                <x-form.input name="payment.transaction_date" wire:model="payment.transaction_date" type="date" max="{{ now()->toDateString() }}" />
            </x-form.field>
            <x-form.field :label="__('accounting.collections.collect.method')" for="payment.payment_method" required>
                <x-form.select name="payment.payment_method" wire:model="payment.payment_method" :options="\App\Modules\Accounting\Enums\PaymentMethod::options()" />
            </x-form.field>
            <x-form.field :label="__('accounting.collections.collect.account')" for="payment.financial_account_id" required>
                <x-form.select name="payment.financial_account_id" wire:model="payment.financial_account_id" :options="$this->collectAccounts" />
            </x-form.field>
        </div>
        <x-form.field :label="__('accounting.collections.collect.reference')" for="payment.reference_no">
            <x-form.input name="payment.reference_no" wire:model="payment.reference_no" />
        </x-form.field>
        @isset($note)<p class="text-xs text-ink-muted">{{ $note }}</p>@endisset
    </form>
    <x-slot:footer>
        <x-ui.button variant="secondary" wire:click="$set('showCollect', false)">{{ __('common.actions.cancel') }}</x-ui.button>
        <x-ui.button type="submit" form="collect-form" icon="check" loading="saveCollect">{{ __('accounting.collections.collect.save') }}</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
