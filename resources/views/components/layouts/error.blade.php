@props(['code', 'title', 'message'])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $code }} · {{ $title }}</title>
    <x-brand.head />
    @vite(['resources/css/app.css'])
</head>
<body class="grid h-full place-items-center bg-canvas px-4 text-sm text-ink">
    <div class="w-full max-w-md rounded-xl border border-line bg-surface p-8 text-center shadow-xs">
        <p class="text-xs font-semibold uppercase tracking-wider text-gold-600">{{ __('errors.error') }} {{ $code }}</p>
        <h1 class="mt-2 text-xl font-semibold">{{ $title }}</h1>
        <p class="mt-2 text-ink-muted">{{ $message }}</p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="inline-flex items-center rounded-md border border-line-strong bg-surface px-3.5 py-2 font-medium hover:bg-surface-warm">{{ __('common.actions.back') }}</a>
            <a href="{{ route('home') }}" class="inline-flex items-center rounded-md bg-brand-700 px-3.5 py-2 font-medium text-white hover:bg-brand-600">{{ __('errors.go_home') }}</a>
        </div>
    </div>
</body>
</html>
