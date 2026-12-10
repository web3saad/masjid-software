@props(['summary'])
@php($percent = (float) $summary['expected'] > 0 ? min(100, round((float) $summary['collected'] / (float) $summary['expected'] * 100)) : 0)
{{-- Phones: one short line instead of four cards. --}}
<div class="mb-3 sm:hidden">
    <p class="tabular text-2xl font-semibold leading-tight text-ink">{{ money($summary['collected']) }} <span class="text-sm font-normal text-ink-muted">/ {{ money($summary['expected']) }}</span></p>
    <p class="mt-0.5 text-xs text-ink-muted">{{ __('accounting.collections.summary.households') }}: {{ __('accounting.collections.summary.of', ['paid' => num($summary['settled']), 'total' => num($summary['households'])]) }} · {{ __('accounting.collections.summary.pending') }} {{ money($summary['pending']) }}</p>
</div>
<div class="mb-4 hidden grid-cols-2 gap-3 sm:grid lg:grid-cols-4">
    <x-ui.stat :label="__('accounting.collections.summary.expected')" :value="money($summary['expected'])" icon="target" tone="neutral" />
    <x-ui.stat :label="__('accounting.collections.summary.collected')" :value="money($summary['collected'])" icon="circle-check" tone="brand" :hint="$percent.'%'" />
    <x-ui.stat :label="__('accounting.collections.summary.pending')" :value="money($summary['pending'])" icon="clock" tone="danger" />
    <x-ui.stat :label="__('accounting.collections.summary.households')" :value="__('accounting.collections.summary.of', ['paid' => num($summary['settled']), 'total' => num($summary['households'])])" icon="house" tone="gold" />
</div>
<div class="mb-4 h-2 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $percent }}%"></div>
</div>
