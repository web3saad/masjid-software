<nav class="mb-5 flex gap-1 border-b border-line text-sm" aria-label="{{ __('audit.title') }}">
    @foreach (['audit' => ['admin.audit-logs', __('audit.title')], 'logins' => ['admin.login-history', __('audit.login_history')]] as $key => [$route, $label])
        <a href="{{ route($route) }}" wire:navigate
           @class(['-mb-px border-b-2 px-3 py-2 font-medium', 'border-brand-700 text-brand-800' => $active === $key, 'border-transparent text-ink-muted hover:text-ink' => $active !== $key])>{{ $label }}</a>
    @endforeach
</nav>
