@props(['title' => null])
@inject('settings', 'App\Core\Settings\Settings')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ? $title.' · ' : '' }}{{ $settings->localized('org.jamaat_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full text-sm">
    <div class="flex min-h-full flex-col">
        <header class="flex items-center justify-between px-4 py-4 sm:px-8">
            <div class="flex items-center gap-2.5">
                <span class="grid size-9 place-items-center rounded-lg bg-brand-900 text-gold-500">
                    <x-ui.icon name="landmark" class="size-5" />
                </span>
                <span class="font-semibold text-ink">{{ $settings->localized('org.jamaat_name') }}</span>
            </div>
            <x-nav.language-switcher />
        </header>

        <main class="flex flex-1 items-start justify-center px-4 pb-16 pt-6 sm:pt-16">
            <div class="w-full max-w-[400px]">
                {{ $slot }}
            </div>
        </main>

        <footer class="px-4 pb-6 text-center text-xs text-ink-subtle">
            {{ __('nav.footer_internal') }}
        </footer>
    </div>

    <x-ui.toast-stack />
    @livewireScriptConfig
</body>
</html>
