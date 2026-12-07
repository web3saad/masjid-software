@php($d = $death)
<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$d->registration_no.' · '.$d->resident->full_name" :subtitle="__('registry.deaths.title')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.deaths.index') }}" wire:navigate class="hover:text-ink">{{ __('registry.deaths.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="user" :href="route('jamaat.residents.show', $d->resident)" wire:navigate>{{ __('registry.view_resident') }}</x-ui.button>
    </x-ui.page-header>

    @if ($d->resident->household && ! $d->resident->household->head_resident_id)
        <x-ui.alert tone="warning" class="mb-6">
            {{ __('registry.deaths.choose_new_head') }}
            <a href="{{ route('jamaat.households.show', $d->resident->household) }}" wire:navigate class="font-semibold underline">{{ $d->resident->household->code }}</a>
        </x-ui.alert>
    @endif

    <x-ui.card>
        <dl class="grid gap-x-6 sm:grid-cols-2">
            <x-ui.description :label="__('registry.deaths.deceased')">{{ $d->resident->full_name }} <span class="font-mono text-xs text-ink-muted">{{ $d->resident->code }}</span></x-ui.description>
            <x-ui.description :label="__('residents.fields.household')">
                @if ($d->resident->household)<a href="{{ route('jamaat.households.show', $d->resident->household) }}" wire:navigate class="text-brand-700 hover:underline">{{ $d->resident->household->code }}</a>@else — @endif
            </x-ui.description>
            <x-ui.description :label="__('registry.fields.date_of_death')">{{ $d->date_of_death->translatedFormat('d M Y') }} {{ $d->time_of_death ? substr($d->time_of_death, 0, 5) : '' }}</x-ui.description>
            <x-ui.description :label="__('registry.fields.place_of_death')">{{ $d->place_of_death ?? '—' }}</x-ui.description>
            @if ($d->cause_of_death)<x-ui.description :label="__('registry.fields.cause_of_death')">{{ $d->cause_of_death }}</x-ui.description>@endif
            <x-ui.description :label="__('registry.fields.burial_date')">{{ $d->burial_date?->translatedFormat('d M Y') ?? '—' }}</x-ui.description>
            <x-ui.description :label="__('registry.fields.burial_place')">{{ $d->burial_place ?? '—' }}@if ($d->grave_reference) · {{ $d->grave_reference }}@endif</x-ui.description>
            <x-ui.description :label="__('registry.fields.informant_name')">{{ $d->informant_name ?? '—' }}@if ($d->informant_relation) ({{ $d->informant_relation }})@endif</x-ui.description>
            <x-ui.description :label="__('registry.fields.registered_on')">{{ $d->registered_on->translatedFormat('d M Y') }} · {{ $d->creator?->name }}</x-ui.description>
            @if ($d->notes)<x-ui.description :label="__('common.labels.notes')" class="sm:col-span-2">{{ $d->notes }}</x-ui.description>@endif
        </dl>
    </x-ui.card>
</div>
