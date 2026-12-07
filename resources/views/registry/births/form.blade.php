@php($p = $this->picked)
<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="__('registry.births.create')" :subtitle="__('registry.births.form_help')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.births.index') }}" wire:navigate class="hover:text-ink">{{ __('registry.births.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" class="space-y-6" x-data="dirtyForm" novalidate>
        <x-ui.card :title="__('registry.births.child')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('registry.births.child_name')" for="full_name" required>
                    <x-form.input name="full_name" wire:model="full_name" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.full_name_local')" for="full_name_local">
                    <x-form.input name="full_name_local" wire:model="full_name_local" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.gender')" for="gender" required>
                    <x-form.select name="gender" wire:model.live="gender" :options="\App\Modules\Community\Enums\Gender::options()" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.date_of_birth')" for="date_of_birth" required>
                    <x-form.input name="date_of_birth" type="date" wire:model="date_of_birth" max="{{ now()->toDateString() }}" />
                </x-form.field>
                <x-form.field :label="__('registry.fields.time_of_birth')" for="time_of_birth">
                    <x-form.input name="time_of_birth" type="time" wire:model="time_of_birth" />
                </x-form.field>
                <x-form.field :label="__('registry.fields.place_of_birth')" for="place_of_birth">
                    <x-form.input name="place_of_birth" wire:model="place_of_birth" />
                </x-form.field>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('registry.births.family')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('registry.fields.father')" for="father_id">
                    <x-form.lookup name="father_id" method="lookupResidents" extra="male" :label="$p['father'] ? $p['father']->full_name.' ('.$p['father']->code.')' : ''" />
                </x-form.field>
                <x-form.field :label="__('registry.fields.mother')" for="mother_id">
                    <x-form.lookup name="mother_id" method="lookupResidents" extra="female" :label="$p['mother'] ? $p['mother']->full_name.' ('.$p['mother']->code.')' : ''" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.household')" for="household_id" required :hint="__('registry.births.household_hint')">
                    <x-form.lookup name="household_id" method="lookupHouseholds" :label="$p['household'] ? $p['household']->code.' · '.($p['household']->head?->full_name ?? '') : ''" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.relation_to_head')" for="relation_to_head" required>
                    <x-form.select name="relation_to_head" wire:model="relation_to_head" :options="collect(\App\Modules\Community\Enums\RelationToHead::options())->except('head')->all()" />
                </x-form.field>
                <x-form.field :label="__('registry.fields.informant_name')" for="informant_name">
                    <x-form.input name="informant_name" wire:model="informant_name" />
                </x-form.field>
                <x-form.field :label="__('registry.fields.registered_on')" for="registered_on" required>
                    <x-form.input name="registered_on" type="date" wire:model="registered_on" />
                </x-form.field>
                <x-form.field :label="__('common.labels.notes')" for="notes" class="sm:col-span-2">
                    <x-form.textarea name="notes" wire:model="notes" rows="2" />
                </x-form.field>
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="route('jamaat.births.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" loading="save">{{ __('registry.births.create') }}</x-ui.button>
        </div>
    </form>
</div>
