<x-layouts.print :title="__('marriages.print.record')">
    <x-slot:meta>
        <p class="font-mono text-sm font-semibold text-ink">{{ $m->record_no }}</p>
        <p>{{ __('marriages.fields.application_no') }}: {{ $m->application_no }}</p>
    </x-slot:meta>

    <p class="mb-5 text-sm leading-7">
        {{ __('marriages.print.record_text', [
            'groom' => $m->groom?->full_name,
            'bride' => $m->bride?->full_name,
            'date' => $m->nikah_date?->translatedFormat('d M Y'),
            'venue' => $m->venue ?: '—',
        ]) }}
    </p>

    @include('marriage.print.parties')

    <table class="doc-table mb-6 text-sm">
        <tr><th class="w-1/4">{{ __('marriages.fields.mahr') }}</th><td>{{ $m->mahr_description }} @if ($m->mahr_amount){{ money($m->mahr_amount) }}@endif</td></tr>
        <tr><th>{{ __('marriages.fields.officiant_name') }}</th><td>{{ $m->officiant_name ?? '—' }}</td></tr>
        <tr><th>{{ __('marriages.sections.witnesses') }}</th><td>{{ $m->witnesses->sortBy('sort_order')->pluck('full_name')->implode(', ') ?: '—' }}</td></tr>
    </table>

    <div class="mt-16 grid grid-cols-2 gap-12 text-center text-xs text-ink-muted">
        <div class="border-t border-ink pt-1">{{ __('marriages.print.khazi_signature') }}<br>{{ $m->officiant_name }}</div>
        <div class="border-t border-ink pt-1">{{ __('accounting.print.authorised_signatory') }}<br>{{ $m->approver?->name }}</div>
    </div>

    <p class="mt-10 rounded border border-line-strong p-3 text-center text-xs font-semibold">{{ __('marriages.disclaimer') }}</p>

    <x-slot:footer>{{ __('marriages.disclaimer') }}</x-slot:footer>
</x-layouts.print>
