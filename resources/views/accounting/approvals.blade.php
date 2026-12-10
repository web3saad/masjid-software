<div>
    <x-ui.page-header :title="__('accounting.approvals.title')" :subtitle="__('accounting.approvals.subtitle')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.dashboard') }}" wire:navigate class="hover:text-ink">{{ __('accounting.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <ul class="divide-y divide-line md:hidden">
            @forelse ($this->pending as $t)
                <li wire:key="pc-{{ $t->id }}" class="flex items-center gap-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base font-medium text-ink">{{ $t->categoryName() ?? $t->type->label() }}</p>
                        <p class="truncate text-xs text-ink-subtle">{{ collect([$t->transaction_date->translatedFormat('d M Y'), $t->creator?->name])->filter()->implode(' · ') }}</p>
                        <p class="tabular mt-1 text-sm font-semibold text-ink">{{ money($t->amount) }}</p>
                    </div>
                    <x-ui.button size="sm" :href="route('jamaat.accounts.transactions.show', $t)" wire:navigate>{{ __('accounting.approvals.review') }}</x-ui.button>
                </li>
            @empty
                <li><x-ui.empty-state icon="list-checks" :title="__('accounting.approvals.empty')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="hidden md:block">
            <x-slot:head>
                <x-ui.th>{{ __('accounting.fields.submitted') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.details') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('accounting.fields.fund') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('common.labels.created_by') }}</x-ui.th>
                <x-ui.th align="right">{{ __('common.labels.amount') }}</x-ui.th>
                <x-ui.th align="right"><span class="sr-only">{{ __('common.labels.actions') }}</span></x-ui.th>
            </x-slot:head>
            @forelse ($this->pending as $t)
                <tr wire:key="p-{{ $t->id }}">
                    <x-ui.td class="whitespace-nowrap text-ink-muted">{{ $t->submitted_at?->diffForHumans() }}</x-ui.td>
                    <x-ui.td>
                        <p class="font-medium text-ink">{{ $t->categoryName() ?? $t->type->label() }}</p>
                        <p class="max-w-md truncate text-xs text-ink-muted">{{ $t->transaction_date->translatedFormat('d M Y') }} · {{ $t->description }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden md:table-cell">{{ $t->fund->name }}@if ($t->toFund) → {{ $t->toFund->name }}@endif</x-ui.td>
                    <x-ui.td class="hidden text-ink-muted md:table-cell">{{ $t->creator?->name }}</x-ui.td>
                    <x-ui.td align="right" class="font-semibold">{{ money($t->amount) }}</x-ui.td>
                    <x-ui.td align="right"><x-ui.button size="sm" variant="secondary" :href="route('jamaat.accounts.transactions.show', $t)" wire:navigate>{{ __('accounting.approvals.review') }}</x-ui.button></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="list-checks" :title="__('accounting.approvals.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>
