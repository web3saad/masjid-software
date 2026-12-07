{{-- Pick an existing resident or enter a new person (PicksPerson trait). --}}
<x-ui.card :title="__('madrasa.person.title')">
    <div class="mb-4 flex flex-wrap gap-4 text-sm">
        <label class="flex items-center gap-2"><input type="radio" wire:model.live="personMode" value="existing" class="accent-brand-700"> {{ __('madrasa.person.existing') }}</label>
        <label class="flex items-center gap-2"><input type="radio" wire:model.live="personMode" value="new" class="accent-brand-700"> {{ __('madrasa.person.new') }}</label>
    </div>

    @if ($personMode === 'existing')
        <x-form.field :label="__('madrasa.person.resident')" for="resident_id" required :hint="__('madrasa.person.existing_hint')">
            <x-form.lookup name="resident_id" method="lookupResidents" extra="living"
                :label="$this->pickedResident ? $this->pickedResident->full_name.' ('.$this->pickedResident->code.')' : ''" />
        </x-form.field>
    @else
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.field :label="__('residents.fields.full_name')" for="person.full_name" required>
                <x-form.input name="person.full_name" wire:model="person.full_name" />
            </x-form.field>
            <x-form.field :label="__('residents.fields.full_name_local')" for="person.full_name_local">
                <x-form.input name="person.full_name_local" wire:model="person.full_name_local" />
            </x-form.field>
            <x-form.field :label="__('residents.fields.gender')" for="person.gender" required>
                <x-form.select name="person.gender" wire:model="person.gender" :options="\App\Modules\Community\Enums\Gender::options()" />
            </x-form.field>
            <x-form.field :label="__('residents.fields.date_of_birth')" for="person.date_of_birth">
                <x-form.input name="person.date_of_birth" type="date" wire:model="person.date_of_birth" />
            </x-form.field>
            <x-form.field :label="__('residents.fields.father_name')" for="person.father_name">
                <x-form.input name="person.father_name" wire:model="person.father_name" />
            </x-form.field>
            <x-form.field :label="__('residents.fields.mobile')" for="person.mobile">
                <x-form.input name="person.mobile" wire:model="person.mobile" inputmode="tel" maxlength="10" />
            </x-form.field>
            <x-form.field :label="__('residents.fields.address')" for="person.address" class="sm:col-span-2">
                <x-form.input name="person.address" wire:model="person.address" />
            </x-form.field>
        </div>
        <p class="mt-3 text-xs text-ink-muted">{{ __('madrasa.person.new_hint') }}</p>
    @endif
</x-ui.card>
