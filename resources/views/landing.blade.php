@php
    $name = config('landing.name');
    $email = config('landing.email');
    $wa = preg_replace('/\D+/', '', (string) config('landing.whatsapp'));
    $demo = $wa ? 'https://wa.me/'.$wa : ($email ? 'mailto:'.$email.'?subject='.rawurlencode($name) : '#contact');
    $featureIcons = ['community' => 'users', 'accounts' => 'wallet', 'madrasa' => 'graduation-cap', 'records' => 'scroll-text', 'welfare' => 'heart-handshake', 'reports' => 'file-chart-column'];
    $trustIcons = ['funds' => 'landmark', 'approval' => 'circle-check', 'audit' => 'history', 'access' => 'lock', 'backup' => 'database', 'language' => 'languages'];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-pt-20">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('landing.meta.title', ['name' => $name]) }}</title>
    <meta name="description" content="{{ __('landing.meta.description') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ __('landing.meta.title', ['name' => $name]) }}">
    <meta property="og:description" content="{{ __('landing.meta.description') }}">
    <meta name="theme-color" content="#053d2e">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing bg-canvas text-[15px] leading-relaxed text-ink antialiased">

{{-- ------------------------------------------------------------ Header --}}
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-line/70 bg-canvas/85 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <span class="grid size-8 place-items-center rounded-lg bg-brand-900 text-gold-500">
                <x-ui.icon name="landmark" class="size-[18px]" />
            </span>
            <span class="font-display text-lg font-semibold tracking-tight text-brand-900">{{ $name }}</span>
        </a>

        <nav class="hidden items-center gap-8 text-sm text-ink-muted md:flex" aria-label="Primary">
            <a href="#features" class="transition hover:text-ink">{{ __('landing.nav.features') }}</a>
            <a href="#madrasa" class="transition hover:text-ink">{{ __('landing.nav.madrasa') }}</a>
            <a href="#trust" class="transition hover:text-ink">{{ __('landing.nav.trust') }}</a>
            <a href="#faq" class="transition hover:text-ink">{{ __('landing.nav.faq') }}</a>
        </nav>

        <div class="flex items-center gap-1.5">
            <x-nav.language-switcher />
            <a href="{{ route('login') }}" class="hidden rounded-md px-3 py-2 text-sm text-ink-muted transition hover:text-ink sm:block">{{ __('landing.nav.sign_in') }}</a>
            <a href="{{ $demo }}" class="hidden rounded-full bg-brand-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-800 sm:block">{{ __('landing.nav.demo') }}</a>
            <button type="button" @click="open = !open" :aria-expanded="open" aria-label="{{ __('landing.nav.menu') }}"
                    class="rounded-md p-2 text-ink-muted hover:bg-surface-warm md:hidden">
                <x-ui.icon name="menu" class="size-5" x-show="!open" />
                <x-ui.icon name="x" class="size-5" x-show="open" x-cloak />
            </button>
        </div>
    </div>

    <div x-show="open" x-cloak x-transition.opacity class="border-t border-line bg-canvas px-5 pb-5 pt-2 md:hidden">
        <div class="flex flex-col text-base">
            @foreach (['features', 'madrasa', 'trust', 'faq'] as $item)
                <a href="#{{ $item }}" @click="open = false" class="border-b border-line/60 py-3 text-ink-muted">{{ __('landing.nav.'.$item) }}</a>
            @endforeach
            <a href="{{ route('login') }}" class="py-3 text-ink-muted">{{ __('landing.nav.sign_in') }}</a>
            <a href="{{ $demo }}" class="mt-2 rounded-full bg-brand-900 px-4 py-3 text-center font-medium text-white">{{ __('landing.nav.demo') }}</a>
        </div>
    </div>
</header>

<main>
{{-- --------------------------------------------------------------- Hero --}}
<section class="relative overflow-hidden">
    <div class="landing-pattern pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-6xl px-5 pb-20 pt-16 text-center sm:px-8 sm:pt-24">
        <p class="landing-rise inline-flex items-center gap-2 rounded-full border border-gold-200 bg-gold-50 px-3.5 py-1 text-xs font-medium tracking-wide text-gold-700">
            <span class="size-1.5 rounded-full bg-gold-500"></span>{{ __('landing.hero.eyebrow') }}
        </p>

        <h1 class="landing-rise landing-rise-2 mx-auto mt-6 max-w-3xl font-display text-[2.4rem] font-medium leading-[1.12] tracking-tight text-brand-950 sm:text-6xl">
            {{ __('landing.hero.title') }}
        </h1>

        <p class="landing-rise landing-rise-3 mx-auto mt-6 max-w-xl text-base text-ink-muted sm:text-lg">
            {{ __('landing.hero.text') }}
        </p>

        <div class="landing-rise landing-rise-3 mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ $demo }}" class="group inline-flex items-center gap-2 rounded-full bg-brand-900 px-6 py-3 text-sm font-medium text-white shadow-pop transition hover:bg-brand-800">
                {{ __('landing.hero.primary') }}
                <x-ui.icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5 rtl:rotate-180" />
            </a>
            <a href="#features" class="rounded-full border border-line-strong px-6 py-3 text-sm font-medium text-ink transition hover:bg-surface">{{ __('landing.hero.secondary') }}</a>
        </div>
        <p class="mt-6 text-xs tracking-wide text-ink-subtle">{{ __('landing.hero.note') }}</p>

        {{-- Product preview --}}
        <div class="landing-rise landing-rise-3 mx-auto mt-16 max-w-4xl text-left" aria-hidden="true">
            <div class="rounded-2xl border border-line bg-surface p-2 shadow-[0_30px_80px_-30px_rgb(5_61_46/0.35)]">
                <div class="overflow-hidden rounded-xl border border-line bg-canvas">
                    <div class="flex items-center gap-1.5 border-b border-line bg-surface px-4 py-3">
                        <span class="size-2.5 rounded-full bg-line-strong"></span><span class="size-2.5 rounded-full bg-line-strong"></span><span class="size-2.5 rounded-full bg-line-strong"></span>
                    </div>
                    <div class="grid grid-cols-[3.25rem_1fr] sm:grid-cols-[11rem_1fr]">
                        <div class="space-y-1.5 border-r border-line bg-brand-950 p-2.5 sm:p-3">
                            @foreach (['landmark', 'users', 'wallet', 'graduation-cap', 'file-chart-column'] as $i => $icon)
                                <div @class(['flex items-center gap-2.5 rounded-md px-2 py-2 text-xs', 'bg-white/10 text-white' => $i === 0, 'text-brand-200/70' => $i !== 0])>
                                    <x-ui.icon :name="$icon" class="size-4 shrink-0" />
                                    <span class="hidden h-1.5 rounded-full bg-current opacity-50 sm:block" style="width: {{ [64, 52, 58, 46, 60][$i] }}px"></span>
                                </div>
                            @endforeach
                        </div>
                        <div class="space-y-4 p-4 sm:p-6">
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ([['households', '428'], ['collected', '₹1.82L'], ['attendance', '92%'], ['pending', '3']] as [$k, $v])
                                    <div class="rounded-lg border border-line bg-surface p-3">
                                        <p class="truncate text-[11px] text-ink-subtle">{{ __('landing.preview.'.$k) }}</p>
                                        <p class="mt-1 font-display text-xl font-medium text-brand-900 sm:text-2xl">{{ $v }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <div class="grid gap-3 sm:grid-cols-5">
                                <div class="rounded-lg border border-line bg-surface p-4 sm:col-span-3">
                                    <div class="flex h-24 items-end gap-2">
                                        @foreach ([38, 52, 44, 68, 58, 80, 72, 92, 84, 100, 88, 96] as $h)
                                            <span class="flex-1 rounded-t bg-brand-600/80" style="height: {{ $h }}%"></span>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="space-y-2.5 rounded-lg border border-line bg-surface p-4 sm:col-span-2">
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-ink-subtle">{{ __('landing.preview.funds') }}</p>
                                    @foreach ([['general', 72, 'bg-brand-600'], ['zakat', 48, 'bg-gold-500'], ['building', 30, 'bg-info-700']] as [$k, $w, $c])
                                        <div>
                                            <p class="text-[11px] text-ink-muted">{{ __('landing.preview.'.$k) }}</p>
                                            <div class="mt-1 h-1.5 rounded-full bg-line"><div class="h-full rounded-full {{ $c }}" style="width: {{ $w }}%"></div></div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ---------------------------------------------------------- Value strip --}}
<section class="border-y border-line bg-surface-warm">
    <div class="mx-auto grid max-w-6xl gap-4 px-5 py-6 text-center text-sm text-ink-muted sm:grid-cols-3 sm:px-8">
        @foreach (['one', 'two', 'three'] as $k)
            <p class="flex items-center justify-center gap-2.5"><span class="size-1 rounded-full bg-gold-500"></span>{{ __('landing.strip.'.$k) }}</p>
        @endforeach
    </div>
</section>

{{-- ------------------------------------------------------------ Features --}}
<section id="features" class="mx-auto max-w-6xl px-5 py-24 sm:px-8 sm:py-32">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.features.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.features.title') }}</h2>
        <p class="mt-4 text-ink-muted">{{ __('landing.features.text') }}</p>
    </div>

    <div class="mt-16 grid gap-px overflow-hidden rounded-2xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($featureIcons as $key => $icon)
            <article class="bg-surface p-8 transition hover:bg-surface-warm">
                <span class="grid size-10 place-items-center rounded-lg bg-brand-50 text-brand-700"><x-ui.icon :name="$icon" class="size-5" /></span>
                <h3 class="mt-5 font-display text-xl font-medium text-brand-950">{{ __('landing.features.items.'.$key.'.title') }}</h3>
                <p class="mt-2 text-sm text-ink-muted">{{ __('landing.features.items.'.$key.'.text') }}</p>
            </article>
        @endforeach
    </div>
</section>

{{-- -------------------------------------------------------------- Madrasa --}}
<section id="madrasa" class="bg-brand-950 text-white">
    <div class="mx-auto grid max-w-6xl items-center gap-14 px-5 py-24 sm:px-8 sm:py-32 lg:grid-cols-2">
        <div>
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-500">{{ __('landing.madrasa.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight sm:text-4xl">{{ __('landing.madrasa.title') }}</h2>
            <p class="mt-5 max-w-lg text-brand-200/90">{{ __('landing.madrasa.text') }}</p>
            <ul class="mt-8 space-y-3.5">
                @foreach (__('landing.madrasa.points') as $point)
                    <li class="flex items-start gap-3 text-sm text-brand-100">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-gold-500/20 text-gold-500"><x-ui.icon name="check" class="size-3" /></span>
                        {{ $point }}
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-6 sm:p-8" aria-hidden="true">
            <div class="flex items-center justify-between">
                <p class="font-display text-lg">{{ __('landing.madrasa.card.title') }}</p>
                <span class="flex items-center gap-1.5 rounded-full bg-brand-500/20 px-3 py-1 text-xs text-brand-100"><x-ui.icon name="check" class="size-3" />{{ __('landing.madrasa.card.saved') }}</span>
            </div>
            <div class="mt-6 grid grid-cols-3 gap-3 text-center">
                @foreach ([['present', '27', 'text-white'], ['absent', '2', 'text-gold-500'], ['late', '1', 'text-brand-200']] as [$k, $n, $c])
                    <div class="rounded-xl bg-white/[0.05] py-4">
                        <p class="font-display text-3xl {{ $c }}">{{ $n }}</p>
                        <p class="mt-1 text-xs text-brand-200/70">{{ __('landing.madrasa.card.'.$k) }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-6 space-y-2">
                @foreach ([[78, 'bg-brand-500'], [78, 'bg-brand-500'], [78, 'bg-gold-500'], [78, 'bg-brand-500']] as $i => [$w, $c])
                    <div class="flex items-center gap-3 rounded-lg bg-white/[0.04] px-3 py-2.5">
                        <span class="size-7 rounded-full bg-white/10"></span>
                        <span class="h-2 rounded-full bg-white/15" style="width: {{ [120, 96, 140, 108][$i] }}px"></span>
                        <span class="ml-auto size-5 rounded-full opacity-80 {{ $c }}"></span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ---------------------------------------------------------------- Trust --}}
<section id="trust" class="mx-auto max-w-6xl px-5 py-24 sm:px-8 sm:py-32">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.trust.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.trust.title') }}</h2>
    </div>

    <div class="mt-16 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($trustIcons as $key => $icon)
            <div>
                <x-ui.icon :name="$icon" class="size-6 text-gold-600" />
                <h3 class="mt-4 font-display text-lg font-medium text-brand-950">{{ __('landing.trust.items.'.$key.'.title') }}</h3>
                <p class="mt-2 text-sm text-ink-muted">{{ __('landing.trust.items.'.$key.'.text') }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ---------------------------------------------------------------- Steps --}}
<section class="border-y border-line bg-surface-warm">
    <div class="mx-auto max-w-6xl px-5 py-24 sm:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.steps.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.steps.title') }}</h2>
        </div>
        <ol class="mt-14 grid gap-10 md:grid-cols-3">
            @foreach (__('landing.steps.items') as $i => $step)
                <li class="relative">
                    <span class="font-display text-5xl font-medium text-gold-200">{{ $i + 1 }}</span>
                    <h3 class="mt-3 font-display text-xl font-medium text-brand-950">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-sm text-ink-muted">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ------------------------------------------------------------------ FAQ --}}
<section id="faq" class="mx-auto max-w-3xl px-5 py-24 sm:px-8 sm:py-32">
    <h2 class="text-center font-display text-3xl font-medium tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.faq.title') }}</h2>
    <div class="mt-12 divide-y divide-line border-y border-line">
        @foreach (__('landing.faq.items') as $item)
            <details class="group py-5">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-6 font-medium text-ink [&::-webkit-details-marker]:hidden">
                    {{ $item['q'] }}
                    <span class="grid size-6 shrink-0 place-items-center rounded-full border border-line-strong text-ink-muted transition group-open:rotate-45">
                        <svg viewBox="0 0 12 12" class="size-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 1v10M1 6h10" /></svg>
                    </span>
                </summary>
                <p class="mt-3 max-w-2xl text-sm text-ink-muted">{{ $item['a'] }}</p>
            </details>
        @endforeach
    </div>
</section>

{{-- ------------------------------------------------------------------ CTA --}}
<section id="contact" class="px-5 pb-24 sm:px-8">
    <div class="relative mx-auto max-w-5xl overflow-hidden rounded-3xl bg-brand-900 px-6 py-16 text-center text-white sm:px-12 sm:py-20">
        <div class="landing-pattern pointer-events-none absolute inset-0 opacity-[0.12]" aria-hidden="true"></div>
        <div class="relative">
            <h2 class="font-display text-3xl font-medium tracking-tight sm:text-4xl">{{ __('landing.cta.title') }}</h2>
            <p class="mx-auto mt-4 max-w-md text-brand-200">{{ __('landing.cta.text') }}</p>
            <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                @if ($wa)
                    <a href="https://wa.me/{{ $wa }}" class="rounded-full bg-gold-500 px-6 py-3 text-sm font-medium text-brand-950 transition hover:bg-gold-200">{{ __('landing.cta.whatsapp') }}</a>
                @endif
                @if ($email)
                    <a href="mailto:{{ $email }}" @class(['rounded-full px-6 py-3 text-sm font-medium transition', 'border border-white/25 text-white hover:bg-white/10' => $wa, 'bg-gold-500 text-brand-950 hover:bg-gold-200' => ! $wa])>{{ __('landing.cta.email') }}</a>
                @endif
                <a href="{{ route('login') }}" class="px-4 py-3 text-sm text-brand-200 underline-offset-4 hover:underline">{{ __('landing.cta.sign_in') }}</a>
            </div>
        </div>
    </div>
</section>
</main>

<footer class="border-t border-line">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-5 py-8 text-xs text-ink-subtle sm:flex-row sm:px-8">
        <p class="flex items-center gap-2"><x-ui.icon name="landmark" class="size-4 text-brand-700" /><span class="font-display text-sm text-brand-900">{{ $name }}</span> · {{ __('landing.footer.tagline') }}</p>
        <p>© {{ now()->year }} {{ $name }}. {{ __('landing.footer.rights') }}</p>
    </div>
</footer>

@livewireScriptConfig
</body>
</html>
