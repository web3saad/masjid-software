@props(['pending' => 0])
{{-- Phones: the other Accounts pages as one simple list, shown under the balances. --}}
<x-ui.card :padded="false" class="mb-6 sm:hidden" :title="__('nav.more')">
    <ul class="divide-y divide-line">
        @php
            $items = [
                ['route' => 'jamaat.accounts.transactions.index', 'icon' => 'receipt-text', 'label' => __('accounting.transactions.title'), 'can' => null],
                ['route' => 'jamaat.accounts.approvals', 'icon' => 'list-checks', 'label' => __('accounting.approvals.title'), 'can' => 'accounts.approve', 'badge' => $pending],
                ['route' => 'jamaat.collections.monthly', 'icon' => 'calendar-clock', 'label' => __('accounting.dues.title'), 'can' => null],
                ['route' => 'jamaat.accounts.transfers.create', 'icon' => 'arrow-right-left', 'label' => __('accounting.forms.transfer'), 'can' => 'accounts.transfer'],
                ['route' => 'jamaat.accounts.setup', 'icon' => 'sliders-horizontal', 'label' => __('accounting.setup.title'), 'can' => 'accounts.setup'],
                ['route' => 'jamaat.accounts.years', 'icon' => 'calendar-days', 'label' => __('accounting.years.title'), 'can' => 'accounts.close_year'],
            ];
        @endphp
        @foreach ($items as $item)
            @continue($item['can'] && ! auth()->user()->can($item['can']))
            <li>
                <a href="{{ route($item['route']) }}" wire:navigate class="flex min-h-14 items-center gap-3 px-4 py-3 text-ink active:bg-surface-warm">
                    <x-ui.icon :name="$item['icon']" class="size-5 shrink-0 text-brand-700" />
                    <span class="flex-1 text-base">{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))
                        <span class="min-w-5 rounded-full bg-brand-700 px-1.5 py-0.5 text-center text-xs font-semibold leading-none text-white">{{ $item['badge'] }}</span>
                    @endif
                    <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-ink-subtle" />
                </a>
            </li>
        @endforeach
    </ul>
</x-ui.card>
