<div>
    <x-ui.page-header :title="__('accounting.dues.title')" :subtitle="__('accounting.dues.subtitle')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.dashboard') }}" wire:navigate class="hover:text-ink">{{ __('accounting.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('accounts.record')
            <form wire:submit="generate" class="flex items-center gap-2">
                <input type="month" wire:model="generateMonth" class="control w-auto" aria-label="{{ __('accounting.dues.month') }}">
                <x-ui.button type="submit" icon="calendar-plus" loading="generate">{{ __('accounting.dues.generate') }}</x-ui.button>
            </form>
        @endcan
    </x-ui.page-header>

    <x-ui.alert tone="info" class="mb-4">{{ __('accounting.dues.help') }}</x-ui.alert>

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('households.search_placeholder')" />
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="open">{{ __('accounting.dues.open') }}</option>
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                @foreach (\App\Modules\Accounting\Enums\DueStatus::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select>
            <input type="month" wire:model.live="month" class="control w-auto" aria-label="{{ __('accounting.dues.month') }}">
            <select wire:model.live="area" class="control w-auto" aria-label="{{ __('households.fields.area') }}">
                <option value="">{{ __('households.filters.all_areas') }}</option>
                @foreach ($this->areas as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
            <span class="ml-auto text-sm text-ink-muted">{{ __('accounting.dues.balance') }}: <span class="tabular font-semibold text-danger-700">{{ money($this->total) }}</span></span>
        </x-ui.filter-bar>
        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('residents.fields.household') }}</x-ui.th>
                <x-ui.th>{{ __('accounting.dues.month') }}</x-ui.th>
                <x-ui.th align="right">{{ __('accounting.dues.amount_due') }}</x-ui.th>
                <x-ui.th align="right">{{ __('accounting.dues.amount_paid') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th align="right"><span class="sr-only">{{ __('common.labels.actions') }}</span></x-ui.th>
            </x-slot:head>
            @forelse ($this->dues as $due)
                <tr wire:key="d-{{ $due->id }}">
                    <x-ui.td>
                        <a href="{{ route('jamaat.households.show', $due->household) }}" wire:navigate class="font-mono text-xs text-brand-700 hover:underline">{{ $due->household->code }}</a>
                        <p class="text-sm text-ink">{{ $due->household->head?->displayName() }}</p>
                    </x-ui.td>
                    <x-ui.td>{{ $due->period->translatedFormat('M Y') }}</x-ui.td>
                    <x-ui.td align="right">{{ money($due->amount_due) }}</x-ui.td>
                    <x-ui.td align="right">{{ money($due->amount_paid) }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$due->status" />@if ($due->waived_reason)<p class="text-xs text-ink-muted">{{ $due->waived_reason }}</p>@endif</x-ui.td>
                    <x-ui.td align="right" class="whitespace-nowrap">
                        @if (in_array($due->status->value, ['due', 'partial']))
                            @can('accounts.record')<x-ui.button size="sm" variant="ghost" :href="route('jamaat.accounts.income.create', ['household' => $due->household_id])" wire:navigate>{{ __('households.actions.record_payment') }}</x-ui.button>@endcan
                            @can('accounts.approve')<x-ui.button size="sm" variant="ghost" wire:click="askWaive({{ $due->id }})">{{ __('accounting.dues.waive') }}</x-ui.button>@endcan
                        @endif
                    </x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="calendar-check" :title="__('accounting.dues.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->dues->links() }}
    </x-ui.card>

    <x-ui.modal wire:model="showWaive" :title="__('accounting.dues.waive')">
        <x-form.field :label="__('common.labels.reason')" for="waiveReason" required>
            <x-form.textarea name="waiveReason" wire:model="waiveReason" rows="2" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showWaive', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="waive" loading="waive">{{ __('accounting.dues.waive') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
