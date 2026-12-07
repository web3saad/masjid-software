{{-- One side of the marriage (groom or bride). $side, $party, $label --}}
<x-ui.card :title="__('marriages.'.$side)">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-form.field :label="__('marriages.fields.linked_resident')" :for="$side.'.resident_id'" :hint="__('marriages.hints.linked_resident')" class="sm:col-span-2">
            <x-form.lookup :name="$side.'.resident_id'" method="lookupResidents" :extra="$side === 'groom' ? 'male' : 'female'" :label="$label" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.full_name')" :for="$side.'.full_name'" required>
            <x-form.input :name="$side.'.full_name'" wire:model="{{ $side }}.full_name" />
        </x-form.field>
        <x-form.field :label="__('residents.fields.full_name_local')" :for="$side.'.full_name_local'">
            <x-form.input :name="$side.'.full_name_local'" wire:model="{{ $side }}.full_name_local" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.date_of_birth')" :for="$side.'.date_of_birth'" required>
            <x-form.input :name="$side.'.date_of_birth'" type="date" wire:model="{{ $side }}.date_of_birth" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.previous_marital_status')" :for="$side.'.previous_marital_status'" required>
            <x-form.select :name="$side.'.previous_marital_status'" wire:model="{{ $side }}.previous_marital_status" :options="\App\Modules\Marriage\Enums\PreviousMaritalStatus::options()" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.father_name')" :for="$side.'.father_name'" required>
            <x-form.input :name="$side.'.father_name'" wire:model="{{ $side }}.father_name" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.mother_name')" :for="$side.'.mother_name'">
            <x-form.input :name="$side.'.mother_name'" wire:model="{{ $side }}.mother_name" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.address')" :for="$side.'.address'" required class="sm:col-span-2">
            <x-form.input :name="$side.'.address'" wire:model="{{ $side }}.address" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.mobile')" :for="$side.'.mobile'">
            <x-form.input :name="$side.'.mobile'" wire:model="{{ $side }}.mobile" inputmode="tel" maxlength="10" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.mahallu_name')" :for="$side.'.mahallu_name'" :hint="__('marriages.hints.mahallu_name')">
            <x-form.input :name="$side.'.mahallu_name'" wire:model="{{ $side }}.mahallu_name" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.occupation')" :for="$side.'.occupation'">
            <x-form.input :name="$side.'.occupation'" wire:model="{{ $side }}.occupation" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.education')" :for="$side.'.education'">
            <x-form.input :name="$side.'.education'" wire:model="{{ $side }}.education" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.guardian_name')" :for="$side.'.guardian_name'" :required="$side === 'bride'" :hint="$side === 'bride' ? __('marriages.hints.wali') : null">
            <x-form.input :name="$side.'.guardian_name'" wire:model="{{ $side }}.guardian_name" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.guardian_relation')" :for="$side.'.guardian_relation'">
            <x-form.input :name="$side.'.guardian_relation'" wire:model="{{ $side }}.guardian_relation" />
        </x-form.field>
        <x-form.field :label="__('marriages.fields.guardian_mobile')" :for="$side.'.guardian_mobile'">
            <x-form.input :name="$side.'.guardian_mobile'" wire:model="{{ $side }}.guardian_mobile" inputmode="tel" maxlength="10" />
        </x-form.field>
    </div>
</x-ui.card>
