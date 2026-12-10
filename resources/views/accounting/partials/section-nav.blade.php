@props(['pending' => 0])
{{-- Accounts section navigation: simple icon + label rows, two per row on phones. --}}
<nav class="mb-6 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5 max-sm:[&>a:last-child:nth-child(odd)]:col-span-2" aria-label="{{ __('accounting.title') }}">
    @php
        $items = [
            ['route' => 'jamaat.accounts.transactions.index', 'match' => 'jamaat.accounts.transactions.*', 'icon' => 'receipt-text', 'label' => __('accounting.transactions.title'), 'can' => null],
            ['route' => 'jamaat.accounts.approvals', 'match' => 'jamaat.accounts.approvals', 'icon' => 'list-checks', 'label' => __('accounting.approvals.title'), 'can' => 'accounts.approve', 'badge' => $pending],
            ['route' => 'jamaat.collections.monthly', 'match' => 'jamaat.collections.*', 'icon' => 'calendar-clock', 'label' => __('accounting.dues.title'), 'can' => null],
            ['route' => 'jamaat.accounts.setup', 'match' => 'jamaat.accounts.setup', 'icon' => 'sliders-horizontal', 'label' => __('accounting.setup.title'), 'can' => 'accounts.setup'],
            ['route' => 'jamaat.accounts.years', 'match' => 'jamaat.accounts.years', 'icon' => 'calendar-days', 'label' => __('accounting.years.title'), 'can' => 'accounts.close_year'],
        ];
    @endphp
    @foreach ($items as $item)
        @continue($item['can'] && ! auth()->user()->can($item['can']))
        @php($active = request()->routeIs($item['match']))
        <a href="{{ route($item['route']) }}" wire:navigate @if ($active) aria-current="page" @endif
           @class([
               'flex min-h-14 items-center gap-3 rounded-lg border px-3 py-2 transition-colors',
               'border-brand-700 bg-brand-50 text-brand-800' => $active,
               'border-line bg-surface text-ink hover:bg-surface-warm' => ! $active,
           ])>
            <x-ui.icon :name="$item['icon']" class="size-6 shrink-0 text-brand-700" />
            <span class="min-w-0 flex-1 text-sm font-medium leading-tight">{{ $item['label'] }}</span>
            @if (! empty($item['badge']))
                <span class="min-w-5 rounded-full bg-brand-700 px-1.5 py-0.5 text-center text-xs font-semibold leading-none text-white">{{ $item['badge'] }}</span>
            @endif
        </a>
    @endforeach
</nav>
