{{--
    <x-chart :config="['type' => 'bar', 'labels' => [...], 'datasets' => [['label' => '…', 'data' => [...], 'color' => 'brand']], 'money' => true]" />
    The wire:key changes with the data, so Livewire replaces the element and the chart re-renders.
--}}
@props(['config', 'height' => 'h-64', 'label' => null])

<div wire:key="chart-{{ md5(json_encode($config)) }}" x-data="chart(@js($config))" {{ $attributes->merge(['class' => "relative {$height}"]) }}>
    <canvas x-ref="canvas" role="img" aria-label="{{ $label }}"></canvas>
</div>
