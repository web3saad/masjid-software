{{-- The Minara logo. Default: the full lockup (arch + wordmark). With `mark`: the arch only, for tight spaces. --}}
@props(['mark' => false])
<img src="{{ asset('images/'.($mark ? 'minara-mark.png' : 'minara-logo.png')) }}" alt="{{ config('landing.name') }}"
     width="{{ $mark ? 300 : 900 }}" height="{{ $mark ? 353 : 345 }}" decoding="async"
     {{ $attributes->merge(['class' => 'w-auto']) }}>
