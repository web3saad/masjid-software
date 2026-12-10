@php($r = $this->resident)
<div class="mx-auto max-w-xl">
    <x-ui.page-header :title="__('registry.deaths.create')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.deaths.index') }}" wire:navigate class="hover:text-ink">{{ __('registry.deaths.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" x-data="dirtyForm" novalidate>
        <x-ui.card>
            <div class="space-y-5">
                <x-form.field :label="__('registry.deaths.deceased')" for="resident_id" required>
                    <x-form.lookup name="resident_id" method="lookupResidents" extra="living" :label="$r ? $r->full_name.' ('.$r->code.')' : ''" />
                    @if ($r?->household && $r->household->head_resident_id === $r->id)
                        <p class="mt-1 text-xs text-warning-700">{{ __('registry.deaths.is_head_warning') }}</p>
                    @endif
                </x-form.field>
                <x-form.field :label="__('registry.fields.date_of_death')" for="date_of_death" required>
                    <x-form.input name="date_of_death" type="date" wire:model="date_of_death" max="{{ now()->toDateString() }}" />
                </x-form.field>
                <x-form.field :label="__('registry.fields.burial_place')" for="burial_place">
                    <x-form.input name="burial_place" wire:model="burial_place" />
                </x-form.field>

                {{-- The rest is optional and tucked away. --}}
                <div x-data="{ more: {{ $errors->hasAny(['time_of_death', 'place_of_death', 'cause_of_death', 'burial_date', 'grave_reference', 'informant_name', 'informant_relation', 'registered_on', 'notes']) ? 'true' : 'false' }} }">
                    <button type="button" x-show="! more" x-on:click="more = true" class="text-sm font-medium text-brand-700 hover:underline">{{ __('common.actions.show_more') }}</button>
                    <div x-show="more" x-cloak class="space-y-5">
                        <x-form.field :label="__('registry.fields.time_of_death')" for="time_of_death"><x-form.input name="time_of_death" type="time" wire:model="time_of_death" /></x-form.field>
                        <x-form.field :label="__('registry.fields.place_of_death')" for="place_of_death"><x-form.input name="place_of_death" wire:model="place_of_death" /></x-form.field>
                        <x-form.field :label="__('registry.fields.cause_of_death')" for="cause_of_death" :hint="__('registry.hints.cause_of_death')"><x-form.input name="cause_of_death" wire:model="cause_of_death" /></x-form.field>
                        <x-form.field :label="__('registry.fields.burial_date')" for="burial_date"><x-form.input name="burial_date" type="date" wire:model="burial_date" /></x-form.field>
                        <x-form.field :label="__('registry.fields.grave_reference')" for="grave_reference"><x-form.input name="grave_reference" wire:model="grave_reference" /></x-form.field>
                        <x-form.field :label="__('registry.fields.informant_name')" for="informant_name"><x-form.input name="informant_name" wire:model="informant_name" /></x-form.field>
                        <x-form.field :label="__('registry.fields.informant_relation')" for="informant_relation"><x-form.input name="informant_relation" wire:model="informant_relation" /></x-form.field>
                        <x-form.field :label="__('registry.fields.registered_on')" for="registered_on" required><x-form.input name="registered_on" type="date" wire:model="registered_on" /></x-form.field>
                        <x-form.field :label="__('common.labels.notes')" for="notes"><x-form.textarea name="notes" wire:model="notes" rows="2" /></x-form.field>
                    </div>
                </div>
            </div>
            <x-ui.alert tone="warning" class="mt-5">{{ __('registry.deaths.irreversible') }}</x-ui.alert>
            <div class="mt-6 flex gap-2 border-t border-line pt-4 sm:justify-end">
                <x-ui.button variant="secondary" :href="route('jamaat.deaths.index')" wire:navigate class="flex-1 justify-center sm:flex-none">{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button type="submit" loading="save" class="flex-[2] justify-center sm:flex-none">{{ __('registry.deaths.create') }}</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</div>
