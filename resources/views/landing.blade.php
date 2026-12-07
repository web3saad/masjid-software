@php
    $name = config('landing.name');
    $email = config('landing.email');
    $wa = preg_replace('/\D+/', '', (string) config('landing.whatsapp'));
    $demo = $wa ? 'https://wa.me/'.$wa : ($email ? 'mailto:'.$email.'?subject='.rawurlencode($name) : '#contact');
    // Main call to action: self-service sign-up with a free trial (or a demo request when sign-up is closed).
    $start = config('platform.registration_open') ? route('register') : $demo;
    $links = ['features' => '#features', 'madrasa' => '#madrasa', 'trust' => '#trust', 'pricing' => '#pricing', 'faq' => '#faq'];
    $featureIcons = ['community' => 'users', 'accounts' => 'wallet', 'madrasa' => 'graduation-cap', 'records' => 'scroll-text', 'welfare' => 'heart-handshake', 'reports' => 'file-chart-column'];
    $trustIcons = ['funds' => 'landmark', 'approval' => 'circle-check', 'audit' => 'history', 'access' => 'lock', 'backup' => 'database', 'language' => 'languages'];
    $locales = config('app.supported_locales');
    $plan = \App\Modules\Platform\Models\Plan::query()->active()->orderBy('sort_order')->first();
    $price = $plan ? '₹'.rtrim(rtrim(number_format((float) $plan->price_monthly, 2), '0'), '.') : null;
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

<div x-data="{ open: false }" x-effect="document.body.classList.toggle('overflow-hidden', open)" @keydown.escape.window="open = false" class="contents">

{{-- ------------------------------------------------------------ Header --}}
<header class="sticky top-0 z-40 border-b border-line/70 bg-canvas/85 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <span class="grid size-8 place-items-center rounded-lg bg-brand-900 text-gold-500">
                <x-ui.icon name="landmark" class="size-[18px]" />
            </span>
            <span class="font-display text-lg font-semibold tracking-tight text-brand-900">{{ $name }}</span>
        </a>

        <nav class="hidden items-center gap-8 text-sm text-ink-muted md:flex" aria-label="Primary">
            @foreach ($links as $key => $href)
                <a href="{{ $href }}" class="transition hover:text-ink">{{ __('landing.nav.'.$key) }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1.5">
            <x-nav.language-switcher />
            <a href="{{ route('login') }}" class="hidden rounded-md px-3 py-2 text-sm text-ink-muted transition hover:text-ink md:block">{{ __('landing.nav.sign_in') }}</a>
            <a href="{{ $start }}" class="hidden rounded-full bg-brand-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-800 md:block">{{ __('landing.nav.demo') }}</a>
            <button type="button" @click="open = true" :aria-expanded="open" aria-controls="mobile-menu" aria-label="{{ __('landing.nav.menu') }}"
                    class="rounded-md p-2 text-ink-muted hover:bg-surface-warm md:hidden">
                <x-ui.icon name="menu" class="size-6" />
            </button>
        </div>
    </div>
</header>

{{-- Mobile menu: slides in from the right. Kept outside the header so the blur does not trap it. --}}
<div x-show="open" x-cloak @click="open = false"
     x-transition:enter="transition-opacity duration-300 ease-out" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 bg-brand-950/50 backdrop-blur-sm md:hidden" aria-hidden="true"></div>

<aside id="mobile-menu" x-show="open" x-cloak role="dialog" aria-modal="true" aria-label="{{ __('landing.nav.menu') }}"
       x-transition:enter="transform transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
       x-transition:leave="transform transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
       class="fixed inset-y-0 right-0 z-[60] flex w-[86%] max-w-sm flex-col bg-canvas shadow-2xl md:hidden">
    <div class="flex h-16 items-center justify-between border-b border-line px-5">
        <span class="flex items-center gap-2.5">
            <span class="grid size-8 place-items-center rounded-lg bg-brand-900 text-gold-500"><x-ui.icon name="landmark" class="size-[18px]" /></span>
            <span class="font-display text-lg font-semibold text-brand-900">{{ $name }}</span>
        </span>
        <button type="button" @click="open = false" aria-label="{{ __('landing.nav.close') }}" class="rounded-md p-2 text-ink-muted hover:bg-surface-warm">
            <x-ui.icon name="x" class="size-6" />
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-5 py-4">
        @foreach ($links as $key => $href)
            <a href="{{ $href }}" @click="open = false" class="flex items-center justify-between border-b border-line/70 py-4 font-display text-xl text-brand-950">
                {{ __('landing.nav.'.$key) }}
                <x-ui.icon name="arrow-right" class="size-4 text-gold-600" />
            </a>
        @endforeach

        <form method="POST" action="{{ route('locale.update') }}" class="mt-6 flex flex-wrap gap-2">
            @csrf
            @foreach ($locales as $code => $label)
                <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                        @class(['rounded-full border px-4 py-2 text-sm', 'border-brand-900 bg-brand-900 text-white' => $code === app()->getLocale(), 'border-line-strong text-ink-muted' => $code !== app()->getLocale()])>{{ $label }}</button>
            @endforeach
        </form>
    </nav>

    <div class="space-y-3 border-t border-line p-5">
        <a href="{{ $start }}" class="block rounded-full bg-brand-900 px-5 py-3 text-center text-sm font-medium text-white">{{ __('landing.nav.demo') }}</a>
        <a href="{{ route('login') }}" class="block rounded-full border border-line-strong px-5 py-3 text-center text-sm font-medium text-ink">{{ __('landing.nav.sign_in') }}</a>
    </div>
</aside>

</div>

<main>
{{-- --------------------------------------------------------------- Hero --}}
<section class="relative overflow-hidden">
    <div class="landing-pattern pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-40 top-10 size-[34rem] rounded-full bg-brand-100/70 blur-3xl" aria-hidden="true"></div>

    <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-5 pb-14 pt-8 sm:gap-14 sm:px-8 sm:pb-20 sm:pt-20 lg:grid-cols-[1.1fr_0.9fr] lg:gap-8 lg:pb-28">
        <div class="lg:text-left">
            <p class="landing-rise inline-flex items-center gap-2 rounded-full border border-gold-200 bg-gold-50 px-3.5 py-1 text-xs font-medium tracking-wide text-gold-700">
                <span class="size-1.5 rounded-full bg-gold-500"></span>{{ __('landing.hero.eyebrow') }}
            </p>

            <h1 class="landing-rise landing-rise-2 mt-5 font-display text-[2.15rem] font-medium leading-[1.12] tracking-tight text-brand-950 sm:mt-6 sm:text-5xl lg:text-[3.4rem]">
                {{ __('landing.hero.title') }}
            </h1>

            <p class="landing-rise landing-rise-3 mt-4 max-w-xl text-[15px] leading-relaxed text-ink-muted sm:mx-auto sm:mt-6 sm:text-lg lg:mx-0">
                {{ __('landing.hero.text') }}
            </p>

            <div class="landing-rise landing-rise-3 mt-7 flex flex-col gap-3 sm:mt-9 sm:flex-row sm:justify-center lg:justify-start">
                <a href="{{ $start }}" class="group inline-flex items-center justify-center gap-2 rounded-full bg-brand-900 px-7 py-4 text-[15px] font-medium text-white shadow-pop transition hover:-translate-y-0.5 hover:bg-brand-800">
                    {{ __('landing.hero.primary') }}
                    <x-ui.icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
                </a>
                <a href="#features" class="rounded-full border border-line-strong bg-surface/60 px-7 py-3.5 text-center text-sm font-medium text-ink transition hover:bg-surface">{{ __('landing.hero.secondary') }}</a>
            </div>
            @if ($price)
                <p class="landing-rise landing-rise-3 mt-5 flex items-center gap-2 text-sm font-medium text-brand-800 sm:justify-center lg:justify-start">
                    <x-ui.icon name="circle-check" class="size-4 text-gold-600" />{{ __('landing.hero.price', ['price' => $price, 'days' => config('platform.trial_days')]) }}
                </p>
            @endif
            <p class="landing-rise landing-rise-3 mt-2.5 flex items-center gap-2 text-xs tracking-wide text-ink-subtle sm:justify-center lg:justify-start">
                <x-ui.icon name="languages" class="size-4 text-gold-600" />{{ __('landing.hero.note') }}
            </p>
        </div>

        {{-- Mosque illustration with floating highlights --}}
        <div class="landing-rise landing-rise-3 relative mx-auto w-full max-w-[17rem] sm:max-w-[22rem] lg:max-w-[25rem]">
            <div class="absolute inset-x-6 -bottom-4 h-10 rounded-full bg-brand-900/25 blur-2xl" aria-hidden="true"></div>
            <x-landing.mosque class="relative w-full drop-shadow-[0_24px_40px_rgb(5_61_46/0.28)]" />

            <div class="landing-float absolute -left-3 top-[22%] flex items-center gap-2.5 rounded-xl border border-line bg-surface px-3.5 py-2.5 text-xs font-medium text-ink shadow-pop sm:-left-10">
                <span class="grid size-7 place-items-center rounded-full bg-brand-50 text-brand-700"><x-ui.icon name="scroll-text" class="size-4" /></span>
                {{ __('landing.hero.receipt') }}
            </div>
            <div class="landing-float landing-float-2 absolute -right-2 top-[52%] flex items-center gap-2.5 rounded-xl border border-line bg-surface px-3.5 py-2.5 text-xs font-medium text-ink shadow-pop sm:-right-10">
                <span class="grid size-7 place-items-center rounded-full bg-gold-50 text-gold-600"><x-ui.icon name="wallet" class="size-4" /></span>
                {{ __('landing.hero.zakat') }}
            </div>
            <div class="landing-float landing-float-3 absolute -left-1 bottom-[8%] flex items-center gap-2.5 rounded-xl border border-line bg-surface px-3.5 py-2.5 text-xs font-medium text-ink shadow-pop sm:-left-8">
                <span class="grid size-7 place-items-center rounded-full bg-brand-50 text-brand-700"><x-ui.icon name="check" class="size-4" /></span>
                {{ __('landing.hero.saved') }}
            </div>
        </div>
    </div>
</section>

{{-- ---------------------------------------------------------- Value strip --}}
<section class="border-y border-line bg-surface-warm">
    <div class="mx-auto grid max-w-6xl gap-3 px-5 py-5 text-sm text-ink-muted sm:grid-cols-3 sm:gap-4 sm:px-8 sm:py-6">
        @foreach (['one', 'two', 'three'] as $k)
            <p class="flex items-center gap-2.5 sm:justify-center"><x-ui.icon name="check" class="size-4 shrink-0 text-gold-600" />{{ __('landing.strip.'.$k) }}</p>
        @endforeach
    </div>
</section>

{{-- ------------------------------------------------------ Before / after --}}
<section class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-28">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.change.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.change.title') }}</h2>
    </div>

    <div class="mt-10 sm:mt-14 grid gap-5 md:grid-cols-2">
        <div class="rounded-2xl border border-line bg-surface p-6 sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-wider text-ink-subtle">{{ __('landing.change.before.title') }}</p>
            <ul class="mt-6 space-y-4">
                @foreach (__('landing.change.before.items') as $item)
                    <li class="flex items-start gap-3 text-ink-muted">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-danger-50 text-danger-600"><x-ui.icon name="x" class="size-3" /></span>{{ $item }}
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="rounded-2xl bg-brand-900 p-6 text-white sm:p-8 shadow-[0_24px_60px_-28px_rgb(5_61_46/0.7)]">
            <p class="text-sm font-semibold uppercase tracking-wider text-gold-500">{{ __('landing.change.after.title') }}</p>
            <ul class="mt-6 space-y-4">
                @foreach (__('landing.change.after.items') as $item)
                    <li class="flex items-start gap-3 text-brand-100">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-gold-500/20 text-gold-500"><x-ui.icon name="check" class="size-3" /></span>{{ $item }}
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

{{-- ------------------------------------------------------------ Features --}}
<section id="features" class="border-y border-line bg-surface-warm">
    <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-28">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.features.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.features.title') }}</h2>
            <p class="mt-4 text-ink-muted">{{ __('landing.features.text') }}</p>
        </div>

        <div class="mt-10 sm:mt-14 grid gap-3 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3">
            @foreach ($featureIcons as $key => $icon)
                <article class="group flex items-start gap-4 rounded-2xl border border-line bg-surface p-5 transition duration-300 hover:-translate-y-1 hover:border-brand-200 hover:shadow-pop sm:block sm:p-7">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 transition group-hover:bg-brand-900 group-hover:text-gold-500"><x-ui.icon :name="$icon" class="size-5" /></span>
                    <div>
                        <h3 class="font-display text-lg font-medium text-brand-950 sm:mt-5 sm:text-xl">{{ __('landing.features.items.'.$key.'.title') }}</h3>
                        <p class="mt-1 text-sm text-ink-muted sm:mt-2">{{ __('landing.features.items.'.$key.'.text') }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- -------------------------------------------------------------- Preview --}}
<section class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-28">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.preview.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.preview.title') }}</h2>
        <p class="mt-4 text-ink-muted">{{ __('landing.preview.text') }}</p>
    </div>

    <div class="mx-auto mt-10 sm:mt-14 max-w-4xl text-left" aria-hidden="true">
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
</section>

{{-- -------------------------------------------------------------- Madrasa --}}
<section id="madrasa" class="bg-brand-950 text-white">
    <div class="mx-auto grid max-w-6xl items-center gap-14 px-5 py-16 sm:px-8 sm:py-28 lg:grid-cols-2">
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
                @foreach ([[120, 'bg-brand-500'], [96, 'bg-brand-500'], [140, 'bg-gold-500'], [108, 'bg-brand-500']] as [$w, $c])
                    <div class="flex items-center gap-3 rounded-lg bg-white/[0.04] px-3 py-2.5">
                        <span class="size-7 rounded-full bg-white/10"></span>
                        <span class="h-2 rounded-full bg-white/15" style="width: {{ $w }}px"></span>
                        <span class="ml-auto size-5 rounded-full opacity-80 {{ $c }}"></span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ---------------------------------------------------------------- Trust --}}
<section id="trust" class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-28">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.trust.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.trust.title') }}</h2>
    </div>

    <div class="mt-10 sm:mt-14 grid gap-x-10 gap-y-8 sm:gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($trustIcons as $key => $icon)
            <div class="flex gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full border border-gold-200 bg-gold-50 text-gold-600"><x-ui.icon :name="$icon" class="size-5" /></span>
                <div>
                    <h3 class="font-display text-lg font-medium text-brand-950">{{ __('landing.trust.items.'.$key.'.title') }}</h3>
                    <p class="mt-1.5 text-sm text-ink-muted">{{ __('landing.trust.items.'.$key.'.text') }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ---------------------------------------------------------------- Steps --}}
<section class="border-y border-line bg-surface-warm">
    <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.steps.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.steps.title') }}</h2>
        </div>
        <ol class="mt-10 sm:mt-14 grid gap-3 sm:gap-5 md:grid-cols-3">
            @foreach (__('landing.steps.items') as $i => $step)
                <li class="flex items-start gap-4 rounded-2xl border border-line bg-surface p-5 sm:block sm:p-7">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-900 font-display text-lg text-gold-500">{{ $i + 1 }}</span>
                    <div>
                        <h3 class="font-display text-lg font-medium text-brand-950 sm:mt-5 sm:text-xl">{{ $step['title'] }}</h3>
                        <p class="mt-1 text-sm text-ink-muted sm:mt-2">{{ $step['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- --------------------------------------------------------------- Pricing --}}
@if ($price)
<section id="pricing" class="border-y border-line bg-surface-warm">
    <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.pricing.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-medium leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.pricing.title') }}</h2>
            <p class="mt-4 text-ink-muted">{{ __('landing.pricing.text') }}</p>
        </div>

        <div class="relative mx-auto mt-10 max-w-md overflow-hidden rounded-3xl border border-brand-200 bg-surface shadow-[0_30px_80px_-40px_rgb(5_61_46/0.45)] sm:mt-14">
            <div class="bg-brand-900 px-7 py-8 text-center text-white">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-500/20 px-3 py-1 text-xs font-medium text-gold-200"><span class="size-1.5 rounded-full bg-gold-500"></span>{{ __('landing.pricing.badge', ['days' => config('platform.trial_days')]) }}</span>
                <p class="mt-5 font-display text-6xl font-medium tracking-tight">{{ $price }}<span class="ml-1 font-sans text-base font-normal text-brand-200">/ {{ __('landing.pricing.per') }}</span></p>
                <p class="mt-2 text-sm text-brand-200">{{ __('landing.pricing.sub') }}</p>
            </div>
            <div class="px-7 py-7">
                <ul class="space-y-3.5">
                    @foreach (__('landing.pricing.items') as $item)
                        <li class="flex items-start gap-3 text-sm text-ink">
                            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700"><x-ui.icon name="check" class="size-3" /></span>{{ $item }}
                        </li>
                    @endforeach
                </ul>
                <a href="{{ $start }}" class="mt-7 flex items-center justify-center gap-2 rounded-full bg-brand-900 px-7 py-4 text-[15px] font-medium text-white shadow-pop transition hover:bg-brand-800">
                    {{ __('landing.cta.trial') }}<x-ui.icon name="arrow-right" class="size-4" />
                </a>
                <p class="mt-4 text-center text-xs text-ink-subtle">{{ __('landing.pricing.note') }}</p>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ------------------------------------------------------------------ FAQ --}}
<section id="faq" class="mx-auto max-w-3xl px-5 py-16 sm:px-8 sm:py-28">
    <h2 class="text-center font-display text-3xl font-medium tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.faq.title') }}</h2>
    <div class="mt-12 divide-y divide-line border-y border-line">
        @foreach (__('landing.faq.items') as $item)
            <details class="group py-5">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-6 font-medium text-ink [&::-webkit-details-marker]:hidden">
                    {{ $item['q'] }}
                    <span class="grid size-7 shrink-0 place-items-center rounded-full border border-line-strong text-ink-muted transition group-open:rotate-45 group-open:border-brand-900 group-open:bg-brand-900 group-open:text-white">
                        <svg viewBox="0 0 12 12" class="size-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 1v10M1 6h10" /></svg>
                    </span>
                </summary>
                <p class="mt-3 max-w-2xl text-sm text-ink-muted">{{ $item['a'] }}</p>
            </details>
        @endforeach
    </div>
</section>

{{-- ------------------------------------------------------------------ CTA --}}
<section id="contact" class="px-5 pb-16 sm:px-8 sm:pb-24">
    <div class="relative mx-auto max-w-5xl overflow-hidden rounded-3xl bg-brand-900 px-6 py-12 text-center text-white sm:px-12 sm:py-20">
        <div class="landing-pattern pointer-events-none absolute inset-0 opacity-[0.12]" aria-hidden="true"></div>
        <div class="relative">
            <h2 class="mx-auto max-w-2xl font-display text-3xl font-medium tracking-tight sm:text-4xl">{{ __('landing.cta.title') }}</h2>
            <p class="mx-auto mt-4 max-w-md text-brand-200">{{ __('landing.cta.text') }}</p>
            <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ $start }}" class="w-full rounded-full bg-gold-500 px-7 py-4 text-center sm:w-auto sm:py-3.5 text-sm font-medium text-brand-950 transition hover:bg-gold-200">{{ __('landing.cta.trial') }}</a>
                @if ($wa)
                    <a href="https://wa.me/{{ $wa }}" class="w-full rounded-full border border-white/25 px-7 py-3.5 text-center text-sm sm:w-auto font-medium text-white transition hover:bg-white/10">{{ __('landing.cta.whatsapp') }}</a>
                @endif
                @if ($email)
                    <a href="mailto:{{ $email }}" class="w-full rounded-full border border-white/25 px-7 py-3.5 text-center text-sm sm:w-auto font-medium text-white transition hover:bg-white/10">{{ __('landing.cta.email') }}</a>
                @endif
                <a href="{{ route('login') }}" class="px-4 py-3 text-sm text-brand-200 underline-offset-4 hover:underline">{{ __('landing.cta.sign_in') }}</a>
            </div>
        </div>
    </div>
</section>
</main>

<footer class="border-t border-line pb-20 md:pb-0">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-5 py-8 text-center text-xs text-ink-subtle sm:flex-row sm:px-8">
        <p class="flex items-center gap-2"><x-ui.icon name="landmark" class="size-4 text-brand-700" /><span class="font-display text-sm text-brand-900">{{ $name }}</span> · {{ __('landing.footer.tagline') }}</p>
        <p>© {{ now()->year }} {{ $name }}. {{ __('landing.footer.rights') }}</p>
    </div>
</footer>

{{-- Phones: a sticky call to action once the hero has scrolled away --}}
<div x-data="{ show: false }" @scroll.window.passive="show = window.scrollY > 520" x-show="show" x-cloak
     x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
     class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-canvas/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 shadow-[0_-8px_30px_-12px_rgb(5_61_46/0.25)] backdrop-blur md:hidden">
    <a href="{{ $start }}" class="flex items-center justify-center gap-2 rounded-full bg-brand-900 px-6 py-3.5 text-[15px] font-medium text-white">
        {{ __('landing.cta.trial') }}@if ($price)<span class="text-brand-200">· {{ __('landing.hero.price', ['price' => $price, 'days' => config('platform.trial_days')]) }}</span>@endif
    </a>
</div>

@livewireScriptConfig
</body>
</html>
