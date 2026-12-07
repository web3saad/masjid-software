<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.welfare.index') }}" wire:navigate class="hover:text-ink">{{ __('welfare.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" x-data="dirtyForm" novalidate>
        <x-ui.card>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('welfare.fields.applicant')" for="applicant_resident_id" required :hint="__('welfare.hints.applicant')" class="sm:col-span-2">
                    <x-form.lookup name="applicant_resident_id" method="lookupResidents" extra="living"
                        :label="$this->applicant ? $this->applicant->full_name.' ('.$this->applicant->code.')' : ''" />
                    @if ($this->applicant?->household)
                        <p class="mt-1 text-xs text-ink-muted">{{ __('residents.fields.household') }}: {{ $this->applicant->household->code }}</p>
                    @endif
                </x-form.field>
                <x-form.field :label="__('common.labels.category')" for="category" required>
                    <x-form.select name="category" wire:model="category" :options="\App\Modules\Welfare\Enums\WelfareCategory::options()" />
                </x-form.field>
                <x-form.field :label="__('welfare.fields.requested_amount').' (₹)'" for="requested_amount" required>
                    <x-form.input name="requested_amount" type="number" step="0.01" min="1" wire:model="requested_amount" class="tabular" />
                </x-form.field>
                <x-form.field :label="__('welfare.fields.description')" for="description" required class="sm:col-span-2">
                    <x-form.textarea name="description" wire:model="description" rows="4" />
                </x-form.field>
                @can('welfare.confidential')
                    <div class="sm:col-span-2">
                        <x-form.checkbox name="is_confidential" wire:model="is_confidential" :label="__('welfare.fields.is_confidential')" />
                        <p class="mt-1 text-xs text-ink-muted">{{ __('welfare.hints.confidential') }}</p>
                    </div>
                @endcan
            </div>

            <div class="mt-6 flex justify-end gap-2 border-t border-line pt-4">
                <x-ui.button variant="secondary" :href="$requestId ? route('jamaat.welfare.show', $requestId) : route('jamaat.welfare.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button type="submit" loading="save">{{ __('common.actions.save') }}</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</div>
