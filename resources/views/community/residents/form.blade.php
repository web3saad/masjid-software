<div class="mx-auto max-w-4xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.residents.index') }}" wire:navigate class="hover:text-ink">{{ __('residents.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" class="space-y-6" x-data="dirtyForm" novalidate>
        @if ($duplicates !== [])
            <x-ui.alert tone="warning" :title="__('residents.duplicates.title')">
                <p>{{ __('residents.duplicates.text') }}</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($duplicates as $dup)
                        <li>
                            <a href="{{ route('jamaat.residents.show', $dup['id']) }}" target="_blank" class="font-semibold underline">{{ $dup['name'] }} ({{ $dup['code'] }})</a>
                            <span class="text-xs">{{ collect([$dup['household'], $dup['dob'], $dup['father'] ? __('residents.child_of', ['name' => $dup['father']]) : null])->filter()->implode(' · ') }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3">
                    <x-form.checkbox name="confirmNotDuplicate" wire:model.live="confirmNotDuplicate" :label="__('residents.duplicates.confirm')" />
                </div>
            </x-ui.alert>
        @endif

        <x-ui.card :title="__('residents.sections.household')">
            @if ($residentId)
                <p class="text-sm text-ink-muted">
                    {{ __('residents.fields.household') }}:
                    <span class="font-medium text-ink">{{ $household?->code ?? __('residents.non_member') }}</span>
                    · {{ __('residents.hints.household_change') }}
                </p>
                <div class="mt-4 max-w-xs">
                    <x-form.field :label="__('residents.fields.relation_to_head')" for="relation_to_head">
                        <x-form.select name="relation_to_head" wire:model="relation_to_head" :options="\App\Modules\Community\Enums\RelationToHead::options()" :placeholder="'—'" />
                    </x-form.field>
                </div>
            @else
                <x-form.checkbox name="is_member" wire:model.live="is_member" :label="__('residents.hints.is_member')" :description="__('residents.hints.is_member_help')" />
                @if ($is_member)
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <x-form.field :label="__('residents.fields.household')" for="household_id" required>
                            <x-form.lookup name="household_id" method="lookupHouseholds" :label="$household ? $household->code.' · '.($household->head?->full_name ?? $household->house_name) : ''" :placeholder="__('residents.hints.find_household')" />
                        </x-form.field>
                        <x-form.field :label="__('residents.fields.relation_to_head')" for="relation_to_head">
                            <x-form.select name="relation_to_head" wire:model="relation_to_head" :options="\App\Modules\Community\Enums\RelationToHead::options()" :placeholder="'—'" />
                        </x-form.field>
                    </div>
                @endif
            @endif
        </x-ui.card>

        <x-ui.card :title="__('residents.sections.personal')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('residents.fields.full_name')" for="full_name" required>
                    <x-form.input name="full_name" wire:model.blur="full_name" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.full_name_local')" for="full_name_local" :hint="__('residents.hints.full_name_local')">
                    <x-form.input name="full_name_local" wire:model="full_name_local" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.gender')" for="gender" required>
                    <x-form.select name="gender" wire:model="gender" :options="\App\Modules\Community\Enums\Gender::options()" />
                </x-form.field>
                <div>
                    <x-form.field :label="__('residents.fields.date_of_birth')" for="date_of_birth">
                        <x-form.input name="date_of_birth" type="date" wire:model="date_of_birth" />
                    </x-form.field>
                    <x-form.checkbox name="dob_is_approximate" wire:model="dob_is_approximate" :label="__('residents.fields.dob_is_approximate')" />
                </div>
                <x-form.field :label="__('residents.fields.father_name')" for="father_name">
                    <x-form.input name="father_name" wire:model="father_name" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.mother_name')" for="mother_name">
                    <x-form.input name="mother_name" wire:model="mother_name" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.marital_status')" for="marital_status">
                    <x-form.select name="marital_status" wire:model="marital_status" :options="\App\Modules\Community\Enums\MaritalStatus::options()" :placeholder="'—'" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.spouse_name')" for="spouse_name">
                    <x-form.input name="spouse_name" wire:model="spouse_name" />
                </x-form.field>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('residents.sections.contact')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('residents.fields.mobile')" for="mobile" :hint="__('common.hints.mobile')">
                    <x-form.input name="mobile" wire:model.blur="mobile" inputmode="tel" maxlength="10" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.alt_mobile')" for="alt_mobile">
                    <x-form.input name="alt_mobile" wire:model="alt_mobile" inputmode="tel" maxlength="10" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.email')" for="email">
                    <x-form.input name="email" type="email" wire:model="email" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.address')" for="address" :hint="__('residents.hints.address')">
                    <x-form.input name="address" wire:model="address" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.occupation')" for="occupation">
                    <x-form.input name="occupation" wire:model="occupation" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.education')" for="education">
                    <x-form.input name="education" wire:model="education" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.registration_date')" for="registration_date" required>
                    <x-form.input name="registration_date" type="date" wire:model="registration_date" />
                </x-form.field>
                <x-form.field :label="__('residents.fields.photo')" for="photo" :hint="__('residents.hints.photo')">
                    <input type="file" id="photo" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-ink-muted file:mr-3 file:rounded-md file:border-0 file:bg-surface-warm file:px-3 file:py-2 file:text-sm file:font-medium">
                    <div wire:loading wire:target="photo" class="text-xs text-ink-muted">{{ __('common.labels.uploading') }}</div>
                </x-form.field>
                <x-form.field :label="__('common.labels.notes')" for="notes" class="sm:col-span-2">
                    <x-form.textarea name="notes" wire:model="notes" rows="2" />
                </x-form.field>
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="$residentId ? route('jamaat.residents.show', $residentId) : route('jamaat.residents.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" loading="save">{{ $residentId ? __('common.actions.save') : __('residents.actions.create') }}</x-ui.button>
        </div>
    </form>
</div>
