{{-- The Minara logo. Default: the full lockup (arch + wordmark). With `mark`: the arch only, for tight spaces. --}}
@props(['mark' => false])
<img src="{{ asset('images/'.($mark ? 'minara-mark.png' : 'minara-logo.png')).'?v=2' }}" alt="{{ config('landing.name') }}"
     width="{{ $mark ? 400 : 1100 }}" height="{{ $mark ? 425 : 378 }}" decoding="async"
     {{ $attributes->merge(['class' => 'w-auto']) }}>
