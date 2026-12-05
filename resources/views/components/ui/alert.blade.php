@props(['tone' => 'info', 'title' => null])

@php
    $map = [
        'info' => ['bg-info-50 border-info-100 text-info-700', 'info'],
        'success' => ['bg-brand-50 border-brand-200 text-brand-800', 'circle-check'],
        'warning' => ['bg-warning-50 border-warning-100 text-warning-700', 'triangle-alert'],
        'danger' => ['bg-danger-50 border-danger-100 text-danger-700', 'circle-alert'],
    ];
    [$classes, $icon] = $map[$tone] ?? $map['info'];
@endphp

<div {{ $attributes->merge(['class' => "flex gap-3 rounded-lg border px-4 py-3 text-sm {$classes}"]) }} role="{{ $tone === 'danger' ? 'alert' : 'status' }}">
    <x-ui.icon :name="$icon" class="mt-0.5 size-4 shrink-0" />
    <div class="min-w-0">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div @class(['mt-0.5' => $title])>{{ $slot }}</div>
    </div>
</div>
