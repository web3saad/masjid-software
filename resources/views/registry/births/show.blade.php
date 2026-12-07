@php($b = $birth)
<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$b->registration_no.' · '.$b->child->full_name" :subtitle="__('registry.births.title')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.births.index') }}" wire:navigate class="hover:text-ink">{{ __('registry.births.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="user" :href="route('jamaat.residents.show', $b->child)" wire:navigate>{{ __('registry.view_resident') }}</x-ui.button>
    </x-ui.page-header>

    <x-ui.card>
        <dl class="grid gap-x-6 sm:grid-cols-2">
            <x-ui.description :label="__('registry.births.child_name')">{{ $b->child->full_name }}@if ($b->child->full_name_local) · {{ $b->child->full_name_local }}@endif <span class="font-mono text-xs text-ink-muted">{{ $b->child->code }}</span></x-ui.description>
            <x-ui.description :label="__('residents.fields.gender')">{{ $b->child->gender->label() }}</x-ui.description>
            <x-ui.description :label="__('residents.fields.date_of_birth')">{{ $b->child->date_of_birth?->translatedFormat('d M Y') }} {{ $b->time_of_birth ? substr($b->time_of_birth, 0, 5) : '' }}</x-ui.description>
            <x-ui.description :label="__('registry.fields.place_of_birth')">{{ $b->place_of_birth ?? '—' }}</x-ui.description>
            <x-ui.description :label="__('registry.fields.father')">
                @if ($b->father)<a href="{{ route('jamaat.residents.show', $b->father) }}" wire:navigate class="text-brand-700 hover:underline">{{ $b->father->full_name }}</a>@else — @endif
            </x-ui.description>
            <x-ui.description :label="__('registry.fields.mother')">
                @if ($b->mother)<a href="{{ route('jamaat.residents.show', $b->mother) }}" wire:navigate class="text-brand-700 hover:underline">{{ $b->mother->full_name }}</a>@else — @endif
            </x-ui.description>
            <x-ui.description :label="__('residents.fields.household')">
                <a href="{{ route('jamaat.households.show', $b->household) }}" wire:navigate class="text-brand-700 hover:underline">{{ $b->household->code }}</a> · {{ $b->household->head?->full_name }}
            </x-ui.description>
            <x-ui.description :label="__('registry.fields.informant_name')">{{ $b->informant_name ?? '—' }}</x-ui.description>
            <x-ui.description :label="__('registry.fields.registered_on')">{{ $b->registered_on->translatedFormat('d M Y') }} · {{ $b->creator?->name }}</x-ui.description>
            @if ($b->notes)<x-ui.description :label="__('common.labels.notes')" class="sm:col-span-2">{{ $b->notes }}</x-ui.description>@endif
        </dl>
    </x-ui.card>
</div>
