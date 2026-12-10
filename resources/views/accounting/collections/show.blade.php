@php($c = $this->collection)
<div class="min-w-0 overflow-x-clip">
    <x-ui.page-header :title="$c->name" :subtitle="$c->description" compact>
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.collections.index') }}" wire:navigate class="hover:text-ink">{{ __('accounting.collections.special.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export" class="max-sm:hidden">{{ __('common.actions.export_csv') }}</x-ui.button>
        @if ($c->isOpen() && $this->shareLink)
            <x-ui.button variant="secondary" icon="share-2" :href="$this->shareLink" target="_blank" rel="noopener" aria-label="{{ __('accounting.collections.actions.share') }}"><span class="max-sm:sr-only">{{ __('accounting.collections.actions.share') }}</span></x-ui.button>
        @endif
        @can('accounts.record')
            @if ($c->isOpen())
                <x-ui.button variant="ghost" icon="user-plus" wire:click="addHouseholds" loading="addHouseholds" class="max-sm:hidden">{{ __('accounting.collections.actions.add_households') }}</x-ui.button>
                <x-ui.button variant="ghost" icon="lock" wire:click="setOpen(false)" wire:confirm="{{ __('accounting.collections.special.close_confirm') }}" class="max-sm:hidden">{{ __('accounting.collections.actions.close') }}</x-ui.button>
            @else
                <x-ui.button variant="ghost" icon="lock-open" wire:click="setOpen(true)">{{ __('accounting.collections.actions.reopen') }}</x-ui.button>
            @endif
        @endcan
    </x-ui.page-header>

    <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-muted">
        <span>{{ __('accounting.collections.special.per_household', ['amount' => money($c->default_amount)]) }}</span>
        @if ($c->due_date)<span>{{ __('accounting.collections.special.due_by', ['date' => $c->due_date->translatedFormat('d M Y')]) }}</span>@endif
        <span class="hidden sm:inline">{{ $c->incomeCategory?->name }}</span>
        @unless ($c->isOpen())<span class="rounded-full bg-surface-warm px-2 py-0.5 text-xs font-medium">{{ __('accounting.collections.special.closed') }}</span>@endunless
    </div>

    @include('accounting.collections.partials.receipt-banner')

    <x-collections.summary :summary="$this->summary" />

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('households.search_placeholder')" class="min-w-0 flex-1 sm:min-w-[220px]" />
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                @foreach (['pending', 'paid', 'waived', 'all'] as $s)<option value="{{ $s }}">{{ __('accounting.collections.filters.'.$s) }}</option>@endforeach
            </select>
            @if ($this->areas)
                <select wire:model.live="area" class="control hidden w-auto sm:block" aria-label="{{ __('households.fields.area') }}">
                    <option value="">{{ __('households.filters.all_areas') }}</option>
                    @foreach ($this->areas as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            @endif
        </x-ui.filter-bar>
        {{-- Phones: a simple list, name first, amount left and one big Collect button. Larger screens: the table below. --}}
        <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60">
            @forelse ($this->dues as $due)
                @php($open = $c->isOpen() && $due->isOpen())
                <li wire:key="cm-{{ $due->id }}" class="flex items-center gap-3 px-4 py-3">
                    <a href="{{ route('jamaat.households.show', $due->household_id) }}" wire:navigate class="min-w-0 flex-1">
                        <p class="truncate text-base font-medium text-ink">{{ $due->household->head?->displayName() ?? $due->household->house_name }}</p>
                        <p class="truncate text-xs text-ink-subtle">{{ collect([$due->household->code, $due->household->area?->name])->filter()->implode(' · ') }}</p>
                        @if ($open)
                            <p class="tabular mt-1 text-sm font-semibold text-danger-700">{{ money(bcsub((string) $due->amount_due, (string) $due->amount_paid, 2)) }} <span class="text-xs font-normal text-ink-muted">{{ __('accounting.collections.summary.pending') }}</span></p>
                        @else
                            <x-ui.badge :enum="$due->status" class="mt-1" />
                        @endif
                    </a>
                    @if ($open)
                        <x-collections.row-actions :target="$due->id" :household="$due->household" :link="$this->reminderLink($due)" :open="true" class="shrink-0 flex-nowrap" />
                    @endif
                </li>
            @empty
                <li><x-ui.empty-state icon="circle-check" :title="__('accounting.collections.empty_filtered')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="hidden md:block" wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('residents.fields.household') }}</x-ui.th>
                <x-ui.th align="right">{{ __('accounting.dues.amount_due') }}</x-ui.th>
                <x-ui.th align="right">{{ __('accounting.dues.amount_paid') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th align="right"><span class="sr-only">{{ __('common.labels.actions') }}</span></x-ui.th>
            </x-slot:head>
            @forelse ($this->dues as $due)
                <tr wire:key="cd-{{ $due->id }}">
                    <x-ui.td>
                        <a href="{{ route('jamaat.households.show', $due->household_id) }}" wire:navigate class="font-mono text-xs text-brand-700 hover:underline">{{ $due->household->code }}</a>
                        <p class="text-sm font-medium text-ink">{{ $due->household->head?->displayName() ?? $due->household->house_name }}</p>
                        <p class="text-xs text-ink-subtle">{{ collect([$due->household->mobile ?: $due->household->head?->mobile, $due->household->area?->name])->filter()->implode(' · ') }}</p>
                    </x-ui.td>
                    <x-ui.td align="right" class="tabular">
                        @if ($c->isOpen() && $due->status->value !== 'waived')
                            @can('accounts.record')
                                <button type="button" wire:click="askAmount({{ $due->id }})" class="inline-flex items-center gap-1 rounded px-1 hover:bg-surface-warm" title="{{ __('accounting.collections.actions.change_amount') }}">
                                    {{ money($due->amount_due) }}<x-ui.icon name="pencil" class="size-3 text-ink-subtle" />
                                </button>
                            @else
                                {{ money($due->amount_due) }}
                            @endcan
                        @else
                            {{ money($due->amount_due) }}
                        @endif
                    </x-ui.td>
                    <x-ui.td align="right" class="tabular">{{ money($due->amount_paid) }}</x-ui.td>
                    <x-ui.td>
                        <x-ui.badge :enum="$due->status" />
                        @if ($due->waived_reason)<p class="mt-1 text-xs text-ink-muted">{{ $due->waived_reason }}</p>@endif
                        @if ($due->last_reminded_at && $due->isOpen())
                            <p class="mt-1 flex items-center gap-1 text-xs text-ink-subtle"><x-ui.icon name="message-circle" class="size-3" />{{ __('accounting.collections.reminded', ['time' => $due->last_reminded_at->diffForHumans()]) }}</p>
                        @endif
                    </x-ui.td>
                    <x-ui.td align="right" class="whitespace-nowrap">
                        <x-collections.row-actions :target="$due->id" :household="$due->household" :link="$c->isOpen() && $due->isOpen() ? $this->reminderLink($due) : null" :open="$c->isOpen() && $due->isOpen()">
                            @if ($c->isOpen() && $due->isOpen())
                                @can('accounts.approve')<x-ui.button size="sm" variant="ghost" wire:click="askWaive({{ $due->id }})">{{ __('accounting.collections.actions.waive') }}</x-ui.button>@endcan
                            @endif
                        </x-collections.row-actions>
                    </x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="circle-check" :title="__('accounting.collections.empty_filtered')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->dues->links() }}
    </x-ui.card>

    @include('accounting.collections.partials.collect-modal')

    <x-ui.modal wire:model="showAmount" :title="__('accounting.collections.actions.change_amount')" maxWidth="sm">
        <form wire:submit="saveAmount" id="amount-form">
            <x-form.field :label="__('accounting.collections.collect.amount')" for="amount" :hint="__('accounting.collections.amount_hint')" required>
                <x-form.input name="amount" wire:model="amount" type="number" step="0.01" min="0" inputmode="decimal" />
            </x-form.field>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showAmount', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="amount-form" loading="saveAmount">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal wire:model="showWaive" :title="__('accounting.collections.actions.waive')">
        <x-form.field :label="__('common.labels.reason')" for="waiveReason" required>
            <x-form.textarea name="waiveReason" wire:model="waiveReason" rows="2" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showWaive', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="waive" loading="waive">{{ __('accounting.collections.actions.waive') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
