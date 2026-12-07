<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.households.index') }}" wire:navigate class="hover:text-ink">{{ __('households.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" class="space-y-6" x-data="dirtyForm" novalidate>
        <x-ui.card :title="__('households.sections.address')">
            @if ($this->areas === [])
                <x-ui.alert tone="warning" class="mb-4">
                    {{ __('households.no_areas') }}
                    <a href="{{ route('jamaat.areas.index') }}" wire:navigate class="font-semibold underline">{{ __('areas.actions.manage') }}</a>
                </x-ui.alert>
            @endif
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('households.fields.house_name')" for="house_name" required>
                    <x-form.input name="house_name" wire:model="house_name" />
                </x-form.field>
                <x-form.field :label="__('households.fields.house_number')" for="house_number">
                    <x-form.input name="house_number" wire:model="house_number" />
                </x-form.field>
                <x-form.field :label="__('households.fields.address_line')" for="address_line" required class="sm:col-span-2">
                    <x-form.input name="address_line" wire:model="address_line" required />
                </x-form.field>
                <x-form.field :label="__('households.fields.area')" for="area_id" required>
                    <x-form.select name="area_id" wire:model="area_id" :options="$this->areas" :placeholder="__('common.labels.select')" />
                </x-form.field>
                <x-form.field :label="__('households.fields.mobile')" for="mobile" :hint="__('common.hints.mobile')">
                    <x-form.input name="mobile" wire:model="mobile" inputmode="tel" maxlength="10" />
                </x-form.field>
                <x-form.field :label="__('households.fields.registration_date')" for="registration_date" required>
                    <x-form.input name="registration_date" type="date" wire:model="registration_date" />
                </x-form.field>
                <x-form.field :label="__('households.fields.monthly_contribution')" for="monthly_contribution" :hint="__('households.hints.monthly_contribution')">
                    <x-form.input name="monthly_contribution" type="number" step="0.01" min="0" wire:model="monthly_contribution" />
                </x-form.field>
                <x-form.field :label="__('common.labels.notes')" for="notes" class="sm:col-span-2">
                    <x-form.textarea name="notes" wire:model="notes" rows="2" />
                </x-form.field>
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="$householdId ? route('jamaat.households.show', $householdId) : route('jamaat.households.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" loading="save">{{ $householdId ? __('common.actions.save') : __('households.actions.create') }}</x-ui.button>
        </div>
    </form>
</div>
