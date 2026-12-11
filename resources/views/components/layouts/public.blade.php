@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('landing.name') }}</title>
    <meta name="theme-color" content="#053d2e">
    <x-brand.head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="landing min-h-full bg-canvas text-[15px] text-ink antialiased">
    <div class="landing-pattern pointer-events-none fixed inset-x-0 top-0 h-96 opacity-[0.06]" aria-hidden="true"></div>

    <header class="relative border-b border-line/70 bg-canvas/85 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-5 sm:px-8">
            <a href="{{ route('home') }}" class="flex items-center" aria-label="{{ config('landing.name') }}">
                <x-brand.logo class="h-12" />
            </a>
            <div class="flex items-center gap-1.5">
                <x-nav.language-switcher />
                <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-sm text-ink-muted transition hover:text-ink">{{ __('landing.nav.sign_in') }}</a>
            </div>
        </div>
    </header>

    <main class="relative mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
        {{ $slot }}
    </main>

    <footer class="relative border-t border-line/70">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-5 py-6 text-xs text-ink-subtle sm:px-8">
            <p>© {{ now()->year }} {{ config('landing.name') }}</p>
            <nav class="flex gap-4" aria-label="{{ __('landing.footer.legal') }}">
                <a href="{{ route('legal.terms') }}" class="hover:text-ink">{{ __('legal.terms.title') }}</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-ink">{{ __('legal.privacy.title') }}</a>
                <a href="{{ route('legal.refund') }}" class="hover:text-ink">{{ __('legal.refund.title') }}</a>
                <a href="{{ route('legal.contact') }}" class="hover:text-ink">{{ __('legal.contact.title') }}</a>
            </nav>
        </div>
    </footer>

    <x-ui.toast-stack />
    @livewireScriptConfig
</body>
</html>
