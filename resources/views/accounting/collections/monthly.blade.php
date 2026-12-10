<div>
    <x-ui.page-header :title="__('accounting.collections.title')" :subtitle="__('accounting.collections.monthly.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export">{{ __('common.actions.export_csv') }}</x-ui.button>
        @if ($this->shareLink)
            <x-ui.button variant="secondary" icon="share-2" :href="$this->shareLink" target="_blank" rel="noopener">{{ __('accounting.collections.actions.share') }}</x-ui.button>
        @endif
    </x-ui.page-header>

    <x-collections.tabs active="monthly" />

    <div class="mb-4 space-y-2 sm:flex sm:flex-wrap sm:items-center sm:gap-3 sm:space-y-0">
        <label class="flex items-center gap-2 text-sm font-medium text-ink">
            <x-ui.icon name="calendar" class="size-4 shrink-0 text-ink-muted" />
            <input type="month" wire:model.live="month" class="control w-full sm:w-auto" aria-label="{{ __('accounting.dues.month') }}">
        </label>
        <p class="text-xs text-ink-muted sm:text-sm">{{ __('accounting.collections.monthly.help') }}</p>
    </div>

    @include('accounting.collections.partials.receipt-banner')

    @if ($this->summary['households'] === 0 && $search === '' && $area === '')
        <x-ui.card>
            <x-ui.empty-state icon="calendar-plus" :title="__('accounting.collections.monthly.not_generated', ['month' => $period->translatedFormat('F Y')])"
                              :description="__('accounting.collections.monthly.not_generated_text')">
                @can('accounts.record')
                    <x-ui.button icon="calendar-plus" wire:click="generate" loading="generate">{{ __('accounting.collections.monthly.generate', ['month' => $period->translatedFormat('F Y')]) }}</x-ui.button>
                @endcan
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <x-collections.summary :summary="$this->summary" />

        <x-ui.card :padded="false">
            <x-ui.filter-bar>
                <x-ui.search :placeholder="__('households.search_placeholder')" class="w-full min-w-0 sm:min-w-[220px]" />
                <select wire:model.live="status" class="control w-auto min-w-0 flex-1 sm:flex-none" aria-label="{{ __('common.labels.status') }}">
                    @foreach (['pending', 'paid', 'waived', 'all'] as $s)<option value="{{ $s }}">{{ __('accounting.collections.filters.'.$s) }}</option>@endforeach
                </select>
                @if ($this->areas)
                    <select wire:model.live="area" class="control w-auto min-w-0 flex-1 sm:flex-none" aria-label="{{ __('households.fields.area') }}">
                        <option value="">{{ __('households.filters.all_areas') }}</option>
                        @foreach ($this->areas as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                    </select>
                @endif
                @can('accounts.record')
                    <x-ui.button variant="ghost" size="sm" icon="refresh-cw" wire:click="generate" loading="generate" class="w-full justify-center sm:ml-auto sm:w-auto" title="{{ __('accounting.dues.help') }}">{{ __('accounting.collections.monthly.add_missing') }}</x-ui.button>
                @endcan
            </x-ui.filter-bar>
            {{-- Phones: one compact card per household. Larger screens: the table below. --}}
            <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60">
                @forelse ($this->dues as $due)
                    @php($older = $this->arrears[$due->household_id] ?? null)
                    @php($open = in_array($due->status->value, ['due', 'partial']) || $older)
                    <li wire:key="mc-{{ $due->id }}" class="space-y-2 px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('jamaat.households.show', $due->household_id) }}" wire:navigate class="font-mono text-xs text-brand-700 hover:underline">{{ $due->household->code }}</a>
                                <p class="truncate text-sm font-medium text-ink">{{ $due->household->head?->displayName() ?? $due->household->house_name }}</p>
                                <p class="truncate text-xs text-ink-subtle">{{ collect([$due->household->mobile ?: $due->household->head?->mobile, $due->household->area?->name])->filter()->implode(' · ') }}</p>
                            </div>
                            <x-ui.badge :enum="$due->status" class="shrink-0" />
                        </div>
                        <div class="flex gap-6 text-sm">
                            <p><span class="block text-xs text-ink-muted">{{ __('accounting.dues.amount_due') }}</span><span class="tabular font-medium">{{ money($due->amount_due) }}</span></p>
                            <p><span class="block text-xs text-ink-muted">{{ __('accounting.dues.amount_paid') }}</span><span class="tabular font-medium">{{ money($due->amount_paid) }}</span></p>
                        </div>
                        @if ($older)
                            <p class="text-xs font-medium text-danger-700">{{ trans_choice('accounting.collections.older', count($older['months']), ['amount' => money($older['amount']), 'count' => count($older['months'])]) }}</p>
                        @endif
                        @if ($due->waived_reason)<p class="text-xs text-ink-muted">{{ $due->waived_reason }}</p>@endif
                        @if ($due->last_reminded_at && $open)
                            <p class="flex items-center gap-1 text-xs text-ink-subtle"><x-ui.icon name="message-circle" class="size-3" />{{ __('accounting.collections.reminded', ['time' => $due->last_reminded_at->diffForHumans()]) }}</p>
                        @endif
                        @if ($open || in_array($due->status->value, ['due', 'partial']))
                            <x-collections.row-actions :target="$due->household_id" :household="$due->household" :link="$open ? $this->reminderLink($due) : null" :open="$open" :start="true">
                                @if (in_array($due->status->value, ['due', 'partial']))
                                    @can('accounts.approve')<x-ui.button size="sm" variant="ghost" wire:click="askWaive({{ $due->id }})">{{ __('accounting.collections.actions.waive') }}</x-ui.button>@endcan
                                @endif
                            </x-collections.row-actions>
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
                    @php($older = $this->arrears[$due->household_id] ?? null)
                    @php($open = in_array($due->status->value, ['due', 'partial']) || $older)
                    <tr wire:key="m-{{ $due->id }}">
                        <x-ui.td>
                            <a href="{{ route('jamaat.households.show', $due->household_id) }}" wire:navigate class="font-mono text-xs text-brand-700 hover:underline">{{ $due->household->code }}</a>
                            <p class="text-sm font-medium text-ink">{{ $due->household->head?->displayName() ?? $due->household->house_name }}</p>
                            <p class="text-xs text-ink-subtle">{{ collect([$due->household->mobile ?: $due->household->head?->mobile, $due->household->area?->name])->filter()->implode(' · ') }}</p>
                        </x-ui.td>
                        <x-ui.td align="right" class="tabular">{{ money($due->amount_due) }}</x-ui.td>
                        <x-ui.td align="right" class="tabular">{{ money($due->amount_paid) }}</x-ui.td>
                        <x-ui.td>
                            <x-ui.badge :enum="$due->status" />
                            @if ($older)
                                <p class="mt-1 text-xs font-medium text-danger-700">{{ trans_choice('accounting.collections.older', count($older['months']), ['amount' => money($older['amount']), 'count' => count($older['months'])]) }}</p>
                            @endif
                            @if ($due->waived_reason)<p class="mt-1 text-xs text-ink-muted">{{ $due->waived_reason }}</p>@endif
                            @if ($due->last_reminded_at && $open)
                                <p class="mt-1 flex items-center gap-1 text-xs text-ink-subtle"><x-ui.icon name="message-circle" class="size-3" />{{ __('accounting.collections.reminded', ['time' => $due->last_reminded_at->diffForHumans()]) }}</p>
                            @endif
                        </x-ui.td>
                        <x-ui.td align="right" class="whitespace-nowrap">
                            <x-collections.row-actions :target="$due->household_id" :household="$due->household" :link="$open ? $this->reminderLink($due) : null" :open="$open">
                                @if (in_array($due->status->value, ['due', 'partial']))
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
    @endif

    @include('accounting.collections.partials.collect-modal', ['note' => __('accounting.collections.collect.oldest_first')])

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
