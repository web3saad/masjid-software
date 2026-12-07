<x-layouts.print :title="$kind === 'receipt' ? __('accounting.print.receipt') : __('accounting.print.voucher')">
    <x-slot:meta>
        <p class="font-mono text-sm font-semibold text-ink">{{ $t->voucher_no }}</p>
        <p>{{ __('common.labels.date') }}: {{ $t->transaction_date->translatedFormat('d M Y') }}</p>
    </x-slot:meta>

    @if ($cancelled)
        <p class="mb-4 rounded border-2 border-danger-600 py-2 text-center text-base font-bold uppercase text-danger-700">{{ __('accounting.print.cancelled') }}</p>
    @endif

    <p class="mb-4 text-sm leading-7">
        @if ($kind === 'receipt')
            {{ __('accounting.print.received_from') }}
            <strong>{{ $t->household?->head?->full_name ?? $t->party_name ?? '—' }}</strong>
            @if ($t->household)({{ $t->household->code }})@endif
            {{ __('accounting.print.the_sum_of') }} <strong>{{ money($t->amount) }}</strong>
            @if (app()->getLocale() === 'en')({{ \App\Core\Support\AmountInWords::rupees((string) $t->amount) }})@endif
            {{ __('accounting.print.towards') }} <strong>{{ $t->categoryName() }}</strong>.
        @else
            {{ __('accounting.print.paid_to') }}
            <strong>{{ $t->party_name ?? $t->household?->head?->full_name ?? '—' }}</strong>
            {{ __('accounting.print.the_sum_of') }} <strong>{{ money($t->amount) }}</strong>
            @if (app()->getLocale() === 'en')({{ \App\Core\Support\AmountInWords::rupees((string) $t->amount) }})@endif
            {{ __('accounting.print.towards') }} <strong>{{ $t->categoryName() }}</strong>.
        @endif
    </p>

    <table class="doc-table mb-6 text-sm">
        <tr><th class="w-1/3">{{ __('accounting.fields.fund') }}</th><td>{{ $t->fund->name }}</td></tr>
        <tr><th>{{ __('accounting.fields.payment_method') }}</th><td>{{ $t->payment_method->label() }}@if ($t->reference_no) · {{ $t->reference_no }}@endif</td></tr>
        <tr><th>{{ __('accounting.fields.account') }}</th><td>{{ $t->account->name }}</td></tr>
        @if ($t->description)<tr><th>{{ __('common.labels.description') }}</th><td>{{ $t->description }}</td></tr>@endif
        @if ($t->contributionAllocations->isNotEmpty())
            <tr><th>{{ __('accounting.allocated_to_months') }}</th><td>{{ $t->contributionAllocations->map(fn ($a) => $a->due->period->translatedFormat('M Y').': '.money($a->amount))->implode(', ') }}</td></tr>
        @endif
        <tr><th>{{ __('common.labels.amount') }}</th><td class="text-base font-bold">{{ money($t->amount) }}</td></tr>
    </table>

    <div class="mt-16 grid grid-cols-2 gap-12 text-center text-xs text-ink-muted">
        <div class="border-t border-ink pt-1">{{ $kind === 'receipt' ? __('accounting.print.received_by') : __('accounting.print.receiver_signature') }}<br>{{ $kind === 'receipt' ? $t->creator?->name : '' }}</div>
        <div class="border-t border-ink pt-1">{{ __('accounting.print.authorised_signatory') }}<br>{{ $t->approver?->name }}</div>
    </div>

    <x-slot:footer>{{ __('accounting.print.footer') }}</x-slot:footer>
</x-layouts.print>
