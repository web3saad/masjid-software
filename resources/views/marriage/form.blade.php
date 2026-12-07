<div class="mx-auto max-w-4xl">
    <x-ui.page-header :title="$title" :subtitle="__('marriages.form_help')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.marriages.index') }}" wire:navigate class="hover:text-ink">{{ __('marriages.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" class="space-y-6" x-data="dirtyForm" novalidate>
        @include('marriage.partials.party', ['side' => 'groom', 'label' => $groom['resident_id'] ? $groom['full_name'] : ''])
        @include('marriage.partials.party', ['side' => 'bride', 'label' => $bride['resident_id'] ? $bride['full_name'] : ''])

        <x-ui.card :title="__('marriages.sections.nikah')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('marriages.fields.nikah_date')" for="nikah_date">
                    <x-form.input name="nikah_date" type="date" wire:model="nikah_date" />
                </x-form.field>
                <x-form.field :label="__('marriages.fields.nikah_time')" for="nikah_time">
                    <x-form.input name="nikah_time" type="time" wire:model="nikah_time" />
                </x-form.field>
                <x-form.field :label="__('marriages.fields.venue')" for="venue">
                    <x-form.input name="venue" wire:model="venue" />
                </x-form.field>
                <x-form.field :label="__('marriages.fields.venue_mahallu')" for="venue_mahallu" :hint="__('marriages.hints.venue_mahallu')">
                    <x-form.input name="venue_mahallu" wire:model="venue_mahallu" />
                </x-form.field>
                <x-form.field :label="__('marriages.fields.mahr_description')" for="mahr_description">
                    <x-form.input name="mahr_description" wire:model="mahr_description" />
                </x-form.field>
                <x-form.field :label="__('marriages.fields.mahr_amount').' (₹)'" for="mahr_amount">
                    <x-form.input name="mahr_amount" type="number" step="0.01" min="0" wire:model="mahr_amount" />
                </x-form.field>
                <x-form.field :label="__('marriages.fields.officiant_name')" for="officiant_name">
                    <x-form.input name="officiant_name" wire:model="officiant_name" />
                </x-form.field>
                <x-form.field :label="__('marriages.fields.internal_notes')" for="internal_notes" :hint="__('marriages.hints.internal_notes')" class="sm:col-span-2">
                    <x-form.textarea name="internal_notes" wire:model="internal_notes" rows="2" />
                </x-form.field>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('marriages.sections.witnesses')">
            <div class="space-y-4">
                @foreach ($witnesses as $i => $w)
                    <div class="grid gap-3 rounded-lg border border-line p-3 sm:grid-cols-[1fr_1fr_1fr_8rem_auto]" wire:key="w-{{ $i }}">
                        <x-form.input name="witnesses.{{ $i }}.full_name" wire:model="witnesses.{{ $i }}.full_name" :placeholder="__('marriages.fields.full_name')" aria-label="{{ __('marriages.fields.full_name') }}" />
                        <x-form.input name="witnesses.{{ $i }}.father_name" wire:model="witnesses.{{ $i }}.father_name" :placeholder="__('marriages.fields.father_name')" aria-label="{{ __('marriages.fields.father_name') }}" />
                        <x-form.input name="witnesses.{{ $i }}.address" wire:model="witnesses.{{ $i }}.address" :placeholder="__('marriages.fields.address')" aria-label="{{ __('marriages.fields.address') }}" />
                        <x-form.input name="witnesses.{{ $i }}.mobile" wire:model="witnesses.{{ $i }}.mobile" :placeholder="__('marriages.fields.mobile')" inputmode="tel" maxlength="10" aria-label="{{ __('marriages.fields.mobile') }}" />
                        <x-ui.button variant="ghost" size="sm" icon="trash-2" wire:click="removeWitness({{ $i }})"><span class="sr-only">{{ __('common.actions.remove') }}</span></x-ui.button>
                        @error("witnesses.$i.mobile")<p class="text-xs text-danger-700 sm:col-span-5">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            @if (count($witnesses) < 6)
                <x-ui.button variant="secondary" size="sm" icon="plus" wire:click="addWitness" class="mt-4">{{ __('marriages.actions.add_witness') }}</x-ui.button>
            @endif
        </x-ui.card>

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="$marriageId ? route('jamaat.marriages.show', $marriageId) : route('jamaat.marriages.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </div>
    </form>
</div>
