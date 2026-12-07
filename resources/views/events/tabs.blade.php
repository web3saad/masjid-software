<div class="mb-5 flex gap-1 border-b border-line">
    @foreach (['events' => __('events.title'), 'announcements' => __('events.announcements.title')] as $key => $label)
        <a href="{{ route('jamaat.'.$key.'.index') }}" wire:navigate
           @class(['-mb-px border-b-2 px-3 py-2 text-sm font-medium', 'border-brand-700 text-brand-800' => request()->routeIs('jamaat.'.$key.'.*'), 'border-transparent text-ink-muted hover:text-ink' => ! request()->routeIs('jamaat.'.$key.'.*')])>{{ $label }}</a>
    @endforeach
</div>
