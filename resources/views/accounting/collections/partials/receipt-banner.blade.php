@if ($this->receiptId)
    <x-ui.alert tone="success" class="mb-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span>{{ __('accounting.collections.collect.recorded', ['no' => $this->receiptNo]) }}</span>
            <a href="{{ route('jamaat.accounts.receipt', $this->receiptId) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-medium text-brand-800 underline-offset-4 hover:underline">
                <x-ui.icon name="printer" class="size-4" />{{ __('accounting.collections.actions.print_receipt') }}
            </a>
        </div>
    </x-ui.alert>
@endif
