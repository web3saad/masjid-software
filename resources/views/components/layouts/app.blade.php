@props(['title' => null])
@inject('settings', 'App\Core\Settings\Settings')
@php($orgName = auth()->user()?->isPlatformAdmin() ? config('landing.name') : $settings->localized('org.jamaat_name'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ? $title.' · ' : '' }}{{ $orgName }}</title>
    <x-brand.head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full text-sm">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-surface focus:px-3 focus:py-2 focus:shadow-pop">{{ __('nav.skip_to_content') }}</a>

    <div x-data="appShell" class="min-h-full">
        <x-nav.sidebar />

        <div class="flex min-h-screen flex-col transition-[padding] duration-200" :class="collapsed ? 'lg:pl-[72px]' : 'lg:pl-64'">
            <x-nav.topbar :title="$title" />

            <main id="main" class="mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <x-platform.subscription-banner />
                @unless (request()->routeIs('home', '*dashboard'))
                    <button type="button" x-data x-on:click="history.length > 1 ? history.back() : Livewire.navigate('{{ route('home') }}')"
                            class="no-print -ml-1 mb-3 inline-flex min-h-9 items-center gap-1 rounded-md px-1 text-sm font-medium text-ink-muted hover:text-ink">
                        <x-ui.icon name="arrow-left" class="size-4" />{{ __('common.actions.back') }}
                    </button>
                @endunless
                {{ $slot }}
            </main>

            <footer class="no-print mx-auto w-full max-w-[1440px] px-4 pb-6 text-xs text-ink-subtle sm:px-6 lg:px-8">
                {{ $orgName }} · {{ __('nav.footer_internal') }}
            </footer>
        </div>
    </div>

    <x-ui.toast-stack />
    @livewireScriptConfig
</body>
</html>
