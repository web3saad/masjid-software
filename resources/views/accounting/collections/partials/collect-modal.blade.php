<x-ui.modal wire:model="showCollect" :title="__('accounting.collections.collect.title')">
    <form wire:submit="saveCollect" id="collect-form" class="space-y-4" x-data="{ more: false }">
        <div class="rounded-lg bg-surface-warm px-3 py-2.5 text-sm">
            <p class="font-medium text-ink">{{ $this->collectFor }}</p>
            <p class="text-xs text-ink-muted">{{ __('accounting.collections.collect.pending', ['amount' => money($this->collectPending)]) }}</p>
        </div>

        @if (empty($this->collectAccounts))
            <x-ui.alert tone="warning">{{ __('accounting.collections.collect.no_account') }}</x-ui.alert>
        @endif

        <x-form.field :label="__('accounting.collections.collect.amount')" for="payment.amount" required>
            <x-form.input name="payment.amount" wire:model="payment.amount" type="number" step="0.01" min="1" inputmode="decimal" class="text-lg font-semibold" />
        </x-form.field>

        <fieldset>
            <legend class="mb-1.5 text-sm font-medium text-ink">{{ __('accounting.collections.collect.method') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['cash', 'upi', 'bank_transfer', 'cheque', 'other'] as $m)
                    <label class="cursor-pointer">
                        <input type="radio" value="{{ $m }}" wire:model.live="payment.payment_method" class="peer sr-only">
                        <span class="inline-flex h-10 items-center rounded-md border border-line-strong bg-surface px-3.5 text-sm font-medium text-ink-muted transition peer-checked:border-brand-700 peer-checked:bg-brand-50 peer-checked:text-brand-800 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-100">{{ \App\Modules\Accounting\Enums\PaymentMethod::from($m)->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('payment.payment_method')<p class="mt-1 text-xs text-danger-700">{{ $message }}</p>@enderror
        </fieldset>

        @if (($payment['payment_method'] ?? 'cash') !== 'cash')
            <x-form.field :label="__('accounting.collections.collect.reference')" for="payment.reference_no">
                <x-form.input name="payment.reference_no" wire:model="payment.reference_no" />
            </x-form.field>
        @endif

        {{-- Only needed when there is more than one account, or the payment was received on an earlier day. --}}
        @if (count($this->collectAccounts) > 1)
            <x-form.field :label="__('accounting.collections.collect.account')" for="payment.financial_account_id" required>
                <x-form.select name="payment.financial_account_id" wire:model="payment.financial_account_id" :options="$this->collectAccounts" />
            </x-form.field>
        @endif

        <div>
            <button type="button" x-show="! more" x-on:click="more = true" class="text-sm font-medium text-brand-700 hover:underline">
                {{ __('accounting.collections.collect.date') }}: {{ \Illuminate\Support\Carbon::parse($payment['transaction_date'] ?? now())->translatedFormat('j M Y') }} · {{ __('common.actions.edit') }}
            </button>
            <div x-show="more" x-cloak>
                <x-form.field :label="__('accounting.collections.collect.date')" for="payment.transaction_date" required>
                    <x-form.input name="payment.transaction_date" wire:model.live="payment.transaction_date" type="date" max="{{ now()->toDateString() }}" />
                </x-form.field>
            </div>
        </div>
    </form>
    <x-slot:footer>
        <x-ui.button variant="secondary" wire:click="$set('showCollect', false)">{{ __('common.actions.cancel') }}</x-ui.button>
        <x-ui.button type="submit" form="collect-form" icon="check" loading="saveCollect">{{ __('accounting.collections.collect.save') }}</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
