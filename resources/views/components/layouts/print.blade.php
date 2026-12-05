{{--
    Printable document (receipts, vouchers, marriage records, report cards, registers).
    The browser renders Kannada and Malayalam with full shaping; "Save as PDF" in the
    print dialog produces the PDF. Optional ?autoprint=1 opens the dialog immediately.
--}}
@props(['title', 'size' => 'A4', 'orientation' => 'portrait'])
@inject('settings', 'App\Core\Settings\Settings')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ $settings->localized('org.jamaat_name') }}</title>
    @vite(['resources/css/app.css'])
    <style>@page { size: {{ $size }} {{ $orientation }}; margin: 14mm; }</style>
</head>
<body class="print-doc bg-canvas text-[13px] text-ink">
    <div class="no-print sticky top-0 z-10 flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface px-4 py-2">
        <div class="flex items-center gap-1 text-xs">
            @foreach (config('app.supported_locales') as $code => $label)
                <a href="{{ request()->fullUrlWithQuery(['locale' => $code]) }}"
                   @class(['rounded px-2 py-1', 'bg-brand-700 text-white' => app()->getLocale() === $code, 'text-ink-muted hover:bg-surface-warm' => app()->getLocale() !== $code])>{{ $label }}</a>
            @endforeach
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="history.length > 1 ? history.back() : window.close()" class="rounded-md border border-line-strong px-3 py-1.5 text-xs font-medium">{{ __('common.actions.back') }}</button>
            <button type="button" onclick="window.print()" class="rounded-md bg-brand-700 px-3 py-1.5 text-xs font-medium text-white">{{ __('common.actions.print') }}</button>
        </div>
    </div>

    <main class="print-page mx-auto my-6 bg-surface p-8 shadow-xs">
        <header class="mb-6 flex items-start justify-between gap-6 border-b-2 border-brand-700 pb-4">
            <div>
                <p class="text-lg font-bold text-brand-800">{{ $settings->localized('org.jamaat_name') }}</p>
                @if ($settings->get('org.address'))<p class="text-xs text-ink-muted">{{ $settings->get('org.address') }}</p>@endif
                @if ($settings->get('org.phone'))<p class="text-xs text-ink-muted">{{ __('common.labels.phone') }}: {{ $settings->get('org.phone') }}</p>@endif
            </div>
            <div class="text-right">
                <p class="text-base font-semibold uppercase tracking-wide">{{ $title }}</p>
                @isset($meta)<div class="mt-1 text-xs text-ink-muted">{{ $meta }}</div>@endisset
            </div>
        </header>

        {{ $slot }}

        @isset($footer)
            <footer class="mt-8 border-t border-line pt-3 text-[11px] text-ink-muted">{{ $footer }}</footer>
        @endisset
    </main>

    @if (request()->boolean('autoprint'))
        <script>window.addEventListener('load', () => window.print())</script>
    @endif
</body>
</html>
