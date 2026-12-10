{{-- Section navigation for Academic setup: four equal icon buttons, no horizontal scrolling. --}}
<nav class="mb-5 grid grid-cols-4 gap-2 sm:gap-3" aria-label="{{ __('madrasa.academics_title') }}">
    @foreach ([
        ['route' => 'madrasa.classes.index', 'icon' => 'graduation-cap', 'label' => __('madrasa.classes.title')],
        ['route' => 'madrasa.subjects', 'icon' => 'book-open', 'label' => __('madrasa.subjects.title')],
        ['route' => 'madrasa.academic-years', 'icon' => 'calendar-days', 'label' => __('madrasa.years.title')],
        ['route' => 'madrasa.grade-scales', 'icon' => 'chart-column', 'label' => __('madrasa.grades.title')],
    ] as $tab)
        @php($active = request()->routeIs($tab['route']) || ($tab['route'] === 'madrasa.classes.index' && request()->routeIs('madrasa.classes.*')))
        <a href="{{ route($tab['route']) }}" wire:navigate @if ($active) aria-current="page" @endif
           @class([
               'relative flex min-h-20 flex-col items-center justify-center gap-1.5 rounded-lg border px-1 py-3 text-center transition-colors sm:min-h-24',
               'border-brand-700 bg-brand-50 text-brand-800' => $active,
               'border-line bg-surface text-ink-muted hover:bg-surface-warm hover:text-ink' => ! $active,
           ])>
            <x-ui.icon :name="$tab['icon']" class="size-7 shrink-0 sm:size-8" />
            <span class="text-[11px] font-semibold leading-tight sm:text-sm">{{ $tab['label'] }}</span>
            @if ($active)
                <span class="absolute inset-x-4 bottom-0 h-0.5 rounded-full bg-brand-700" aria-hidden="true"></span>
            @endif
        </a>
    @endforeach
</nav>
