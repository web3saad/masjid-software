@props(['summary'])
@php($percent = (float) $summary['expected'] > 0 ? min(100, round((float) $summary['collected'] / (float) $summary['expected'] * 100)) : 0)
{{-- Phones: one clean card. --}}
<div class="mb-4 rounded-lg border border-line bg-surface p-4 shadow-xs sm:hidden">
    <div class="flex items-end justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-medium text-ink-muted">{{ __('accounting.collections.summary.collected') }}</p>
            <p class="tabular text-3xl font-semibold leading-tight text-ink">{{ money($summary['collected']) }}</p>
        </div>
        <p class="tabular shrink-0 pb-1 text-lg font-semibold text-brand-700">{{ $percent }}%</p>
    </div>
    <div class="mt-3 h-2 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full bg-brand-600" style="width: {{ $percent }}%"></div>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-3 border-t border-line pt-3">
        <div>
            <p class="text-xs text-ink-muted">{{ __('accounting.collections.summary.pending') }}</p>
            <p class="tabular text-base font-semibold text-danger-700">{{ money($summary['pending']) }}</p>
        </div>
        <div>
            <p class="text-xs text-ink-muted">{{ __('accounting.collections.summary.households') }}</p>
            <p class="tabular text-base font-semibold text-ink">{{ __('accounting.collections.summary.of', ['paid' => num($summary['settled']), 'total' => num($summary['households'])]) }}</p>
        </div>
    </div>
</div>
<div class="mb-4 hidden grid-cols-2 gap-3 sm:grid lg:grid-cols-4">
    <x-ui.stat :label="__('accounting.collections.summary.expected')" :value="money($summary['expected'])" icon="target" tone="neutral" />
    <x-ui.stat :label="__('accounting.collections.summary.collected')" :value="money($summary['collected'])" icon="circle-check" tone="brand" :hint="$percent.'%'" />
    <x-ui.stat :label="__('accounting.collections.summary.pending')" :value="money($summary['pending'])" icon="clock" tone="danger" />
    <x-ui.stat :label="__('accounting.collections.summary.households')" :value="__('accounting.collections.summary.of', ['paid' => num($summary['settled']), 'total' => num($summary['households'])])" icon="house" tone="gold" />
</div>
<div class="mb-4 h-2 overflow-hidden rounded-full bg-line max-sm:hidden" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $percent }}%"></div>
</div>
