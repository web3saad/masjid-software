@php($p = $this->picked)
<div class="mx-auto max-w-xl">
    <x-ui.page-header :title="__('registry.births.create')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.births.index') }}" wire:navigate class="hover:text-ink">{{ __('registry.births.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" x-data="dirtyForm" novalidate>
        <x-ui.card>
            <div class="space-y-5">
                <x-form.field :label="__('registry.births.child_name')" for="full_name" required>
                    <x-form.input name="full_name" wire:model="full_name" />
                </x-form.field>

                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-ink">{{ __('residents.fields.gender') }} <span class="text-danger-700">*</span></legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (\App\Modules\Community\Enums\Gender::options() as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" value="{{ $value }}" wire:model.live="gender" class="peer sr-only">
                                <span class="flex h-11 items-center justify-center rounded-md border border-line-strong bg-surface text-sm font-medium text-ink-muted transition peer-checked:border-brand-700 peer-checked:bg-brand-50 peer-checked:text-brand-800">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('gender')<p class="mt-1 text-xs text-danger-700">{{ $message }}</p>@enderror
                </fieldset>

                <x-form.field :label="__('residents.fields.date_of_birth')" for="date_of_birth" required>
                    <x-form.input name="date_of_birth" type="date" wire:model="date_of_birth" max="{{ now()->toDateString() }}" />
                </x-form.field>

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

                {{-- The rest is optional and tucked away. --}}
                <div x-data="{ more: {{ $errors->hasAny(['full_name_local', 'time_of_birth', 'place_of_birth', 'informant_name', 'registered_on', 'notes']) ? 'true' : 'false' }} }">
                    <button type="button" x-show="! more" x-on:click="more = true" class="text-sm font-medium text-brand-700 hover:underline">{{ __('common.actions.show_more') }}</button>
                    <div x-show="more" x-cloak class="space-y-5">
                        <x-form.field :label="__('residents.fields.full_name_local')" for="full_name_local"><x-form.input name="full_name_local" wire:model="full_name_local" /></x-form.field>
                        <x-form.field :label="__('registry.fields.time_of_birth')" for="time_of_birth"><x-form.input name="time_of_birth" type="time" wire:model="time_of_birth" /></x-form.field>
                        <x-form.field :label="__('registry.fields.place_of_birth')" for="place_of_birth"><x-form.input name="place_of_birth" wire:model="place_of_birth" /></x-form.field>
                        <x-form.field :label="__('registry.fields.informant_name')" for="informant_name"><x-form.input name="informant_name" wire:model="informant_name" /></x-form.field>
                        <x-form.field :label="__('registry.fields.registered_on')" for="registered_on" required><x-form.input name="registered_on" type="date" wire:model="registered_on" /></x-form.field>
                        <x-form.field :label="__('common.labels.notes')" for="notes"><x-form.textarea name="notes" wire:model="notes" rows="2" /></x-form.field>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex gap-2 border-t border-line pt-4 sm:justify-end">
                <x-ui.button variant="secondary" :href="route('jamaat.births.index')" wire:navigate class="flex-1 justify-center sm:flex-none">{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button type="submit" loading="save" class="flex-[2] justify-center sm:flex-none">{{ __('registry.births.create') }}</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</div>
