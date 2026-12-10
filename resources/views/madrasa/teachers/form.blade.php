<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.teachers.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.teachers.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" class="space-y-6" x-data="dirtyForm" novalidate>
        <x-ui.card :title="__('madrasa.teachers.personal')">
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

        <x-ui.card :title="__('madrasa.teachers.details')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('madrasa.teachers.qualification')" for="qualification">
                    <x-form.input name="qualification" wire:model="qualification" />
                </x-form.field>
                <x-form.field :label="__('madrasa.teachers.joining_date')" for="joining_date" required>
                    <x-form.input name="joining_date" type="date" wire:model="joining_date" />
                </x-form.field>
                <x-form.field :label="__('common.labels.notes')" for="notes" class="sm:col-span-2">
                    <x-form.textarea name="notes" wire:model="notes" rows="2" />
                </x-form.field>
            </div>
        </x-ui.card>

        @unless ($teacherId)
            <x-ui.card :title="__('madrasa.teachers.login')">
                <x-form.checkbox name="createLogin" wire:model.live="createLogin" :label="__('madrasa.teachers.create_login')" />
                @if ($createLogin)
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <x-form.field :label="__('users.fields.username')" for="username" required>
                            <x-form.input name="username" wire:model="username" autocomplete="off" />
                        </x-form.field>
                        <x-form.field :label="__('users.fields.email')" for="email">
                            <x-form.input name="email" type="email" wire:model="email" />
                        </x-form.field>
                    </div>
                    <p class="mt-3 text-xs text-ink-muted">{{ __('madrasa.teachers.login_help') }}</p>
                @endif
            </x-ui.card>
        @endunless

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="$teacherId ? route('madrasa.teachers.show', $teacherId) : route('madrasa.teachers.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </div>
    </form>
</div>
