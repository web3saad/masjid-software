<div class="mx-auto max-w-5xl">
    <x-ui.page-header :title="__('accounting.years.title')" :subtitle="__('accounting.years.subtitle')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.accounts.dashboard') }}" wire:navigate class="hover:text-ink">{{ __('accounting.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <ul class="divide-y divide-line md:hidden">
            @foreach ($this->years as $year)
                <li wire:key="yc-{{ $year->id }}" class="space-y-2 px-4 py-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-base font-semibold text-ink">{{ $year->label }}</p>
                            <p class="text-xs text-ink-subtle">{{ $year->starts_on->translatedFormat('d M Y') }} – {{ $year->ends_on->translatedFormat('d M Y') }}</p>
                        </div>
                        <x-ui.badge :enum="$year->status" class="shrink-0" />
                    </div>
                    <div class="flex gap-6 text-sm">
                        <p><span class="block text-xs text-ink-muted">{{ __('accounting.totals.income') }}</span><span class="tabular font-medium text-brand-700">{{ money($year->income) }}</span></p>
                        <p><span class="block text-xs text-ink-muted">{{ __('accounting.totals.expense') }}</span><span class="tabular font-medium text-danger-700">{{ money($year->expense) }}</span></p>
                    </div>
                    @if ($year->isOpen())
                        <x-ui.confirm action="close" :params="[$year->id]" size="sm" icon="lock" :title="__('accounting.years.close_title', ['year' => $year->label])" :message="__('accounting.years.close_text')">{{ __('accounting.years.close') }}</x-ui.confirm>
                    @else
                        <x-ui.confirm action="reopen" :params="[$year->id]" size="sm" tone="warning" icon="lock-open" :title="__('accounting.years.reopen_title', ['year' => $year->label])" :message="__('accounting.years.reopen_text')">{{ __('accounting.years.reopen') }}</x-ui.confirm>
                    @endif
                </li>
            @endforeach
        </ul>
        <x-ui.table class="hidden md:block">
            <x-slot:head>
                <x-ui.th>{{ __('accounting.years.year') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.period') }}</x-ui.th>
                <x-ui.th align="right">{{ __('accounting.totals.income') }}</x-ui.th>
                <x-ui.th align="right">{{ __('accounting.totals.expense') }}</x-ui.th>
                <x-ui.th align="right">{{ __('accounting.years.entries') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th />
            </x-slot:head>
            @foreach ($this->years as $year)
                <tr wire:key="y-{{ $year->id }}">
                    <x-ui.td class="font-semibold">{{ $year->label }}</x-ui.td>
                    <x-ui.td class="text-ink-muted">{{ $year->starts_on->translatedFormat('d M Y') }} – {{ $year->ends_on->translatedFormat('d M Y') }}</x-ui.td>
                    <x-ui.td align="right">{{ money($year->income) }}</x-ui.td>
                    <x-ui.td align="right">{{ money($year->expense) }}</x-ui.td>
                    <x-ui.td align="right">{{ $year->posted_count }}@if ($year->pending_count) <x-ui.badge tone="warning">{{ $year->pending_count }}</x-ui.badge>@endif</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$year->status" /></x-ui.td>
                    <x-ui.td align="right">
                        @if ($year->isOpen())
                            <x-ui.confirm action="close" :params="[$year->id]" size="sm" icon="lock" :title="__('accounting.years.close_title', ['year' => $year->label])" :message="__('accounting.years.close_text')">{{ __('accounting.years.close') }}</x-ui.confirm>
                        @else
                            <x-ui.confirm action="reopen" :params="[$year->id]" size="sm" tone="warning" icon="lock-open" :title="__('accounting.years.reopen_title', ['year' => $year->label])" :message="__('accounting.years.reopen_text')">{{ __('accounting.years.reopen') }}</x-ui.confirm>
                        @endif
                    </x-ui.td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</div>
