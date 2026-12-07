<div class="mb-5 flex gap-1 overflow-x-auto border-b border-line">
    @foreach (['madrasa.classes.index' => __('madrasa.classes.title'), 'madrasa.subjects' => __('madrasa.subjects.title'), 'madrasa.academic-years' => __('madrasa.years.title'), 'madrasa.grade-scales' => __('madrasa.grades.title')] as $route => $label)
        @php($active = request()->routeIs($route) || ($route === 'madrasa.classes.index' && request()->routeIs('madrasa.classes.*')))
        <a href="{{ route($route) }}" wire:navigate
           @class(['-mb-px whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium', 'border-brand-700 text-brand-800' => $active, 'border-transparent text-ink-muted hover:text-ink' => ! $active])>{{ $label }}</a>
    @endforeach
</div>
