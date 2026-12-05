@props(['title' => null, 'description' => null, 'padded' => true])

<section {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-surface shadow-xs']) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <div class="min-w-0">
                @if ($title)<h2 class="text-[15px] font-semibold text-ink">{{ $title }}</h2>@endif
                @if ($description)<p class="mt-0.5 text-xs text-ink-muted">{{ $description }}</p>@endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    <div @class(['p-5' => $padded])>
        {{ $slot }}
    </div>
</section>
