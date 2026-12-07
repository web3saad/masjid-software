<x-layouts.print :title="__('marriages.print.application')">
    <x-slot:meta>
        <p class="font-mono text-sm font-semibold text-ink">{{ $m->application_no }}</p>
        <p>{{ __('common.labels.status') }}: {{ $m->status->label() }}</p>
    </x-slot:meta>

    @include('marriage.print.parties')

    <h2 class="mb-2 text-sm font-semibold">{{ __('marriages.sections.nikah') }}</h2>
    <table class="doc-table mb-6 text-sm">
        <tr><th class="w-1/4">{{ __('marriages.fields.nikah_date') }}</th><td>{{ $m->nikah_date?->translatedFormat('d M Y') ?? '—' }} {{ $m->nikah_time ? substr($m->nikah_time, 0, 5) : '' }}</td></tr>
        <tr><th>{{ __('marriages.fields.venue') }}</th><td>{{ $m->venue ?? '—' }}@if ($m->venue_mahallu) · {{ $m->venue_mahallu }}@endif</td></tr>
        <tr><th>{{ __('marriages.fields.mahr') }}</th><td>{{ $m->mahr_description }} @if ($m->mahr_amount){{ money($m->mahr_amount) }}@endif</td></tr>
        <tr><th>{{ __('marriages.fields.officiant_name') }}</th><td>{{ $m->officiant_name ?? '—' }}</td></tr>
    </table>

    @if ($m->witnesses->isNotEmpty())
        <h2 class="mb-2 text-sm font-semibold">{{ __('marriages.sections.witnesses') }}</h2>
        <table class="doc-table mb-6 text-sm">
            @foreach ($m->witnesses->sortBy('sort_order') as $i => $w)
                <tr><th class="w-8">{{ $loop->iteration }}</th><td>{{ $w->full_name }}@if ($w->father_name) — {{ __('residents.child_of', ['name' => $w->father_name]) }}@endif @if ($w->address) · {{ $w->address }}@endif</td></tr>
            @endforeach
        </table>
    @endif

    <div class="mt-16 grid grid-cols-3 gap-8 text-center text-xs text-ink-muted">
        <div class="border-t border-ink pt-1">{{ __('marriages.print.groom_signature') }}</div>
        <div class="border-t border-ink pt-1">{{ __('marriages.print.guardian_signature') }}</div>
        <div class="border-t border-ink pt-1">{{ __('accounting.print.authorised_signatory') }}</div>
    </div>

    <x-slot:footer>{{ __('marriages.disclaimer') }}</x-slot:footer>
</x-layouts.print>
