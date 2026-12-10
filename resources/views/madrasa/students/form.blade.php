<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.students.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.students.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" class="space-y-6" x-data="dirtyForm" novalidate>
        <x-ui.card :title="__('madrasa.students.details')">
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
        </x-ui.card>

        <x-ui.card :title="__('madrasa.students.admission')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('madrasa.students.admission_date')" for="admission_date" required>
                    <x-form.input name="admission_date" type="date" wire:model="admission_date" />
                </x-form.field>
                @unless ($studentId)
                    <x-form.field :label="__('madrasa.classes.division')" for="division_id" :hint="__('madrasa.students.division_hint')">
                        <x-form.select name="division_id" wire:model="division_id" :options="$this->divisions" :placeholder="'—'" />
                    </x-form.field>
                @endunless
                <x-form.field :label="__('madrasa.students.guardian_name')" for="guardian_name">
                    <x-form.input name="guardian_name" wire:model="guardian_name" />
                </x-form.field>
                <x-form.field :label="__('madrasa.students.guardian_relation')" for="guardian_relation">
                    <x-form.input name="guardian_relation" wire:model="guardian_relation" />
                </x-form.field>
                <x-form.field :label="__('madrasa.students.guardian_mobile')" for="guardian_mobile">
                    <x-form.input name="guardian_mobile" wire:model="guardian_mobile" inputmode="tel" maxlength="10" />
                </x-form.field>
                <x-form.field :label="__('madrasa.students.previous_institution')" for="previous_institution">
                    <x-form.input name="previous_institution" wire:model="previous_institution" />
                </x-form.field>
                <x-form.field :label="__('common.labels.notes')" for="notes" class="sm:col-span-2">
                    <x-form.textarea name="notes" wire:model="notes" rows="2" />
                </x-form.field>
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="$studentId ? route('madrasa.students.show', $studentId) : route('madrasa.students.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </div>
    </form>
</div>
