@props(['tone' => 'neutral', 'enum' => null])

@php
    if ($enum) {
        $tone = $enum->tone();
    }
    $tones = [
        'success' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'warning' => 'bg-warning-50 text-warning-700 ring-warning-100',
        'danger' => 'bg-danger-50 text-danger-700 ring-danger-100',
        'info' => 'bg-info-50 text-info-700 ring-info-100',
        'accent' => 'bg-gold-50 text-gold-700 ring-gold-200',
        'neutral' => 'bg-surface-warm text-ink-muted ring-line',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $enum ? $enum->label() : $slot }}
</span>
