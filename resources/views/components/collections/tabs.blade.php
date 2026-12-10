@props(['active'])
<nav class="mb-3 flex gap-1 border-b border-line sm:mb-5" aria-label="{{ __('accounting.collections.title') }}">
    @foreach (['monthly' => 'jamaat.collections.monthly', 'special' => 'jamaat.collections.index'] as $key => $route)
        <a href="{{ route($route) }}" wire:navigate @if ($active === $key) aria-current="page" @endif
           @class(['-mb-px flex-1 whitespace-nowrap border-b-2 px-3 py-2 text-center text-sm font-medium sm:flex-none sm:text-left', 'border-brand-700 text-brand-800' => $active === $key, 'border-transparent text-ink-muted hover:text-ink' => $active !== $key])>
            {{ __('accounting.collections.tabs.'.$key) }}
        </a>
    @endforeach
</nav>
