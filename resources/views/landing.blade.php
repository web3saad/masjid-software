@php
    $name = config('landing.name');
    $email = config('landing.email');
    $wa = preg_replace('/\D+/', '', (string) config('landing.whatsapp'));
    $demo = $wa ? 'https://wa.me/'.$wa : ($email ? 'mailto:'.$email.'?subject='.rawurlencode($name) : '#contact');
    // Main call to action: self-service sign-up with a free trial (or a demo request when sign-up is closed).
    $start = config('platform.registration_open') ? route('register') : $demo;
    $links = ['features' => '#features', 'how' => '#how', 'madrasa' => '#madrasa', 'pricing' => '#pricing', 'faq' => '#faq'];
    $featureIcons = ['community' => 'users', 'zakat' => 'hand-coins', 'events' => 'calendar-days', 'madrasa' => 'graduation-cap', 'attendance' => 'clipboard-check', 'receipts' => 'receipt', 'families' => 'house', 'reports' => 'file-chart-column'];
    $trustIcons = ['funds' => 'landmark', 'approval' => 'circle-check', 'audit' => 'history', 'access' => 'lock', 'backup' => 'database', 'language' => 'languages'];
    $locales = config('app.supported_locales');
    $plan = \App\Modules\Platform\Models\Plan::query()->active()->orderBy('sort_order')->first();
    $price = $plan ? '₹'.rtrim(rtrim(number_format((float) $plan->price_monthly, 2), '0'), '.') : null;
    $days = config('platform.trial_days');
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
    <meta property="og:image" content="{{ asset('images/minara-hero.jpg') }}">
    <meta name="theme-color" content="#064b38">
    <x-brand.head />
    <link rel="preload" href="/fonts/dm-serif-display-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/inter-500.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" as="image" href="{{ asset('images/minara-hero.jpg') }}" fetchpriority="high">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing bg-canvas text-[15px] leading-relaxed text-ink antialiased">

<div x-data="{ open: false, scrolled: false }" x-effect="document.body.classList.toggle('overflow-hidden', open)"
     @scroll.window.passive="scrolled = window.scrollY > 8" @keydown.escape.window="open = false" class="contents">

{{-- ------------------------------------------------------------ Header --}}
<header class="sticky top-0 z-40 backdrop-blur transition-colors duration-300"
        :class="scrolled ? 'bg-canvas/90 shadow-[0_1px_0_0_var(--color-line)]' : 'bg-[#fdfcf9]/70'">
    <div class="relative mx-auto flex h-16 sm:h-20 max-w-6xl items-center justify-between px-5 sm:px-8">
        <span class="pointer-events-none absolute inset-x-5 bottom-0 h-px bg-line sm:inset-x-8" aria-hidden="true"></span>
        <a href="{{ route('home') }}" class="flex items-center" aria-label="{{ $name }}">
            <span class="flex items-center gap-2"><x-brand.logo mark class="h-10 sm:h-11" /><span class="leading-none"><span class="block font-display text-[1.7rem] text-brand-900 sm:text-3xl">Minara</span><span class="mt-0.5 block text-[0.7rem] text-ink-muted">by BNC</span></span></span>
        </a>

        <nav class="hidden items-center gap-8 text-sm text-ink-muted md:flex" aria-label="Primary">
            @foreach ($links as $key => $href)
                <a href="{{ $href }}" class="transition-colors hover:text-ink">{{ __('landing.nav.'.$key) }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1.5">
            <x-nav.language-switcher compact />
            <a href="{{ route('login') }}" class="hidden rounded-md px-3 py-2 text-sm text-ink-muted transition-colors hover:text-ink md:block">{{ __('landing.nav.sign_in') }}</a>
            <a href="{{ $start }}" class="hidden rounded-lg bg-brand-900 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-brand-800 md:block">{{ __('landing.nav.demo') }}</a>
            <button type="button" @click="open = true" :aria-expanded="open" aria-controls="mobile-menu" aria-label="{{ __('landing.nav.menu') }}"
                    class="rounded-md p-2 text-ink hover:bg-surface-warm md:hidden">
                <x-ui.icon name="menu" class="size-8 stroke-[1.5]" />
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
        <x-brand.logo class="h-11" />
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
                        @class(['rounded-md border px-4 py-2 text-sm', 'border-brand-900 bg-brand-900 text-white' => $code === app()->getLocale(), 'border-line-strong text-ink-muted' => $code !== app()->getLocale()])>{{ $label }}</button>
            @endforeach
        </form>
    </nav>

    <div class="space-y-3 border-t border-line p-5">
        <a href="{{ $start }}" class="block rounded-lg bg-brand-900 px-5 py-3 text-center text-sm font-medium text-white">{{ __('landing.nav.demo') }}</a>
        <a href="{{ route('login') }}" class="block rounded-lg border border-line-strong px-5 py-3 text-center text-sm font-medium text-ink">{{ __('landing.nav.sign_in') }}</a>
    </div>
</aside>

</div>

<main>
{{-- --------------------------------------------------------------- Hero --}}
@php
    $heroCards = [['community', 'users', 6.2], ['zakat', 'layers', 29.0], ['events', 'calendar', 51.4], ['madrasa', 'book-open', 74.1]];
@endphp
<section class="relative bg-gradient-to-b from-[#fdfcf9] to-canvas">
    <div class="mx-auto max-w-6xl lg:grid lg:grid-cols-[1fr_1.08fr] lg:items-center lg:gap-14 lg:px-8 lg:pb-16 lg:pt-12">
        <div class="px-5 pt-6 sm:px-8 sm:pt-12 lg:px-0 lg:pt-0">
            <p class="reveal inline-flex items-center gap-2 rounded-full border border-[#e6d3a6] bg-gradient-to-b from-[#fcf6e8] to-[#f8eed7] whitespace-nowrap px-3 py-2 text-[11px] font-medium text-ink shadow-[0_6px_14px_-8px_rgb(154_114_55/0.45)] sm:text-sm">
                <x-ui.icon name="sparkle" class="size-4 shrink-0 fill-gold-500 text-gold-500" />{{ __('landing.hero.eyebrow') }}
            </p>

            <h1 class="reveal mt-6 font-sans text-[1.65rem] font-semibold leading-[1.18] tracking-[-0.025em] text-[#172b27] min-[420px]:text-[1.85rem] sm:text-5xl lg:text-[3.2rem] lg:leading-[1.1] lg:text-balance" data-delay="1">
                {{ __('landing.hero.title') }} <span class="text-gold-500">{{ __('landing.hero.title_accent') }}</span>
            </h1>

            <p class="reveal mt-4 max-w-xl text-[13.2px] tracking-normal leading-[1.6] text-ink-muted sm:text-lg" data-delay="2">
                {{ __('landing.hero.text') }}
            </p>

            <div class="reveal mt-7 grid grid-cols-[1.27fr_1fr] gap-3 sm:flex sm:gap-4" data-delay="3">
                <a href="{{ $start }}" class="group inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-b from-[#0b6a4f] to-brand-900 whitespace-nowrap px-2 py-3 text-[14px] font-medium text-white shadow-[0_12px_22px_-10px_rgb(6_75_56/0.65)] transition duration-200 hover:brightness-110 active:scale-[0.99] sm:px-7 sm:text-[15px]">
                    {{ __('landing.hero.primary') }}
                    <x-ui.icon name="arrow-right" class="size-4 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5" />
                </a>
                <a href="#how" class="inline-flex items-center justify-center gap-2 rounded-xl border border-line-strong bg-white/70 whitespace-nowrap px-2 py-3 text-[14px] font-medium text-ink shadow-xs transition duration-200 hover:border-brand-700 active:scale-[0.99] sm:px-7 sm:text-[15px]">
                    <x-ui.icon name="circle-play" class="size-5 shrink-0 stroke-[1.5]" />{{ __('landing.hero.secondary') }}
                </a>
            </div>

            <ul class="reveal mt-7 flex items-center justify-between gap-2 whitespace-nowrap text-[11px] leading-snug text-ink sm:justify-start sm:gap-8 sm:text-sm" data-delay="3">
                <li class="flex items-center gap-1 sm:gap-2"><x-ui.icon name="calendar-check" class="size-[0.95rem] shrink-0 sm:size-5 stroke-[1.5] text-gold-500" />{{ __('landing.hero.trust.free', ['days' => $days]) }}</li>
                @if ($price)
                    <li class="flex items-center gap-1 sm:gap-2"><x-ui.icon name="credit-card" class="size-[0.95rem] shrink-0 sm:size-5 stroke-[1.5] text-gold-500" />{{ __('landing.hero.trust.from', ['price' => $price]) }}</li>
                @endif
                <li class="flex items-center gap-1 sm:gap-2"><x-ui.icon name="globe" class="size-[0.95rem] shrink-0 sm:size-5 stroke-[1.5] text-gold-500" />
                    <span><span class="block">{{ __('landing.hero.trust.langs_label') }}</span><span class="block text-[8.3px] sm:text-[13px]">{{ __('landing.hero.trust.langs') }}</span></span>
                </li>
            </ul>
        </div>

        {{-- Mosque photograph. The four tools sit on it at fixed positions that scale with the picture. --}}
        <div class="mt-8 lg:mt-0">
            <div class="relative overflow-hidden lg:rounded-xl lg:border lg:border-line" style="container-type: inline-size">
                <img src="{{ asset('images/minara-hero.jpg') }}" width="893" height="706" fetchpriority="high" decoding="async"
                     alt="{{ __('landing.hero.image') }}" class="block h-auto w-full">
                <div class="pointer-events-none absolute inset-x-0 top-0 h-[18%] bg-gradient-to-b from-[#fdfcf9] via-[#fdfcf9]/60 to-transparent lg:hidden" aria-hidden="true"></div>
                <ul>
                    @foreach ($heroCards as [$key, $icon, $left])
                        <li class="absolute" style="left: {{ $left - 0.5 }}%; top: 67.6%; width: 21.5%; height: 26.2%">
                            <a href="#features" class="flex h-full flex-col items-center justify-center rounded-[4.6cqw] bg-[#f5f4ee] px-[1.5cqw] text-center font-medium leading-[1.25] text-[#172b27] shadow-[0_1.5cqw_4cqw_-2cqw_rgb(7_60_48/0.25)] transition duration-200 hover:-translate-y-0.5"
                               style="font-size: max(10.5px, 2.35cqw); gap: max(6px, 1.6cqw)">
                                <x-ui.icon :name="$icon" class="shrink-0 stroke-[1.5] text-brand-900" style="width: max(20px, 4.3cqw); height: max(20px, 4.3cqw)" />
                                <span>{{ __('landing.features.items.'.$key.'.title') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    {{-- Trusted-by strip: rounded sheet rising under the photo on phones --}}
    <div class="relative z-10 -mt-5 rounded-t-[1.75rem] bg-[#f6f5f3] shadow-[0_-10px_30px_-18px_rgb(7_60_48/0.3)] lg:mt-0 lg:rounded-none lg:border-y lg:border-line lg:bg-surface-warm lg:shadow-none">
        <div class="mx-auto flex max-w-6xl items-center justify-center gap-4 px-6 py-4 sm:px-8">
            <img src="{{ asset('images/minara-avatars.png') }}" width="176" height="76" alt="" loading="lazy" class="h-[3.1rem] w-auto shrink-0">
            <span class="h-9 w-px shrink-0 bg-line-strong" aria-hidden="true"></span>
            <p class="max-w-[14rem] text-[15px] font-medium leading-snug text-ink sm:max-w-none">{{ __('landing.hero.trust.committees') }}</p>
        </div>
    </div>
</section>

{{-- ------------------------------------------------------ Key benefits --}}
<section class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
    <div class="reveal mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.change.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.change.title') }}</h2>
    </div>

    <div class="mt-10 grid gap-4 sm:mt-14 md:grid-cols-2 md:gap-6">
        <div class="reveal rounded-lg border border-line bg-surface p-6 sm:p-8">
            <p class="text-sm font-semibold text-ink-subtle">{{ __('landing.change.before.title') }}</p>
            <ul class="mt-6 space-y-4">
                @foreach (__('landing.change.before.items') as $item)
                    <li class="flex items-start gap-3 text-ink-muted">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-danger-50 text-danger-600"><x-ui.icon name="x" class="size-3" /></span>{{ $item }}
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="reveal rounded-lg bg-brand-900 p-6 text-white sm:p-8" data-delay="1">
            <p class="text-sm font-semibold text-gold-500">{{ __('landing.change.after.title') }}</p>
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
    <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.features.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.features.title') }}</h2>
            <p class="mt-4 text-ink-muted">{{ __('landing.features.text') }}</p>
        </div>

        <div class="mt-10 grid gap-3 sm:mt-14 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
            @foreach ($featureIcons as $key => $icon)
                <article class="reveal group flex items-start gap-4 rounded-lg border border-line bg-surface p-5 transition duration-300 hover:border-brand-200 hover:shadow-pop sm:block" data-delay="{{ $loop->index % 4 }}">
                    <span class="grid size-10 shrink-0 place-items-center rounded-md bg-brand-50 text-brand-800 transition-colors duration-300 group-hover:bg-brand-900 group-hover:text-gold-500"><x-ui.icon :name="$icon" class="size-5" /></span>
                    <div>
                        <h3 class="font-display text-lg font-normal text-brand-950 sm:mt-5">{{ __('landing.features.items.'.$key.'.title') }}</h3>
                        <p class="mt-1.5 text-sm text-ink-muted">{{ __('landing.features.items.'.$key.'.text') }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- -------------------------------------------------------------- Preview --}}
<section class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
    <div class="reveal mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.preview.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.preview.title') }}</h2>
        <p class="mt-4 text-ink-muted">{{ __('landing.preview.text') }}</p>
    </div>

    <div class="reveal mx-auto mt-10 max-w-4xl text-left sm:mt-14" aria-hidden="true">
        <div class="rounded-lg border border-line bg-surface p-1.5 shadow-[0_30px_80px_-40px_rgb(7_60_48/0.4)] sm:p-2">
            <div class="overflow-hidden rounded-md border border-line bg-canvas">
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
                                <div class="rounded-md border border-line bg-surface p-3">
                                    <p class="truncate text-[11px] text-ink-subtle">{{ __('landing.preview.'.$k) }}</p>
                                    <p class="mt-1 font-display text-xl text-brand-900 sm:text-2xl">{{ $v }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="grid gap-3 sm:grid-cols-5">
                            <div class="rounded-md border border-line bg-surface p-4 sm:col-span-3">
                                <div class="flex h-24 items-end gap-2">
                                    @foreach ([38, 52, 44, 68, 58, 80, 72, 92, 84, 100, 88, 96] as $h)
                                        <span class="flex-1 rounded-t bg-brand-600/80" style="height: {{ $h }}%"></span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="space-y-2.5 rounded-md border border-line bg-surface p-4 sm:col-span-2">
                                <p class="text-[11px] font-medium text-ink-subtle">{{ __('landing.preview.funds') }}</p>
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
        <p class="mt-3 text-center text-xs text-ink-subtle">{{ __('landing.preview.sample') }}</p>
    </div>
</section>

{{-- ---------------------------------------------------------------- Steps --}}
<section id="how" class="border-y border-line bg-surface-warm">
    <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.steps.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.steps.title') }}</h2>
        </div>
        <ol class="mt-10 grid gap-3 sm:mt-14 sm:gap-4 md:grid-cols-3">
            @foreach (__('landing.steps.items') as $i => $step)
                <li class="reveal flex items-start gap-4 rounded-lg border border-line bg-surface p-5 sm:block sm:p-7" data-delay="{{ $i }}">
                    <span class="grid size-10 shrink-0 place-items-center rounded-md bg-brand-900 font-display text-lg text-gold-500">{{ $i + 1 }}</span>
                    <div>
                        <h3 class="font-display text-lg font-normal text-brand-950 sm:mt-5 sm:text-xl">{{ $step['title'] }}</h3>
                        <p class="mt-1.5 text-sm text-ink-muted sm:mt-2">{{ $step['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ---------------------------------------------------------------- Trust --}}
<section id="trust" class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
    <div class="reveal mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.trust.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.trust.title') }}</h2>
    </div>

    <div class="mt-10 grid gap-x-10 gap-y-8 sm:mt-14 sm:grid-cols-2 sm:gap-y-12 lg:grid-cols-3">
        @foreach ($trustIcons as $key => $icon)
            <div class="reveal flex gap-4" data-delay="{{ $loop->index % 3 }}">
                <span class="grid size-10 shrink-0 place-items-center rounded-md border border-gold-200 bg-gold-50 text-gold-600"><x-ui.icon :name="$icon" class="size-5" /></span>
                <div>
                    <h3 class="font-display text-lg font-normal text-brand-950">{{ __('landing.trust.items.'.$key.'.title') }}</h3>
                    <p class="mt-1.5 text-sm text-ink-muted">{{ __('landing.trust.items.'.$key.'.text') }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- -------------------------------------------------------------- Madrasa --}}
<section id="madrasa" class="bg-brand-950 text-white">
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-2 lg:gap-16">
        <div class="reveal">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-500">{{ __('landing.madrasa.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight sm:text-4xl">{{ __('landing.madrasa.title') }}</h2>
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

        <div class="reveal rounded-lg border border-white/10 bg-white/[0.04] p-6 sm:p-8" aria-hidden="true" data-delay="1">
            <div class="flex items-center justify-between gap-3">
                <p class="font-display text-lg">{{ __('landing.madrasa.card.title') }}</p>
                <span class="flex items-center gap-1.5 rounded-full bg-brand-500/20 px-3 py-1 text-xs text-brand-100"><x-ui.icon name="check" class="size-3" />{{ __('landing.madrasa.card.saved') }}</span>
            </div>
            <div class="mt-6 grid grid-cols-3 gap-3 text-center">
                @foreach ([['present', '27', 'text-white'], ['absent', '2', 'text-gold-500'], ['late', '1', 'text-brand-200']] as [$k, $n, $c])
                    <div class="rounded-md bg-white/[0.05] py-4">
                        <p class="font-display text-3xl {{ $c }}">{{ $n }}</p>
                        <p class="mt-1 text-xs text-brand-200/70">{{ __('landing.madrasa.card.'.$k) }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-6 space-y-2">
                @foreach ([[120, 'bg-brand-500'], [96, 'bg-brand-500'], [140, 'bg-gold-500'], [108, 'bg-brand-500']] as [$w, $c])
                    <div class="flex items-center gap-3 rounded-md bg-white/[0.04] px-3 py-2.5">
                        <span class="size-7 rounded-full bg-white/10"></span>
                        <span class="h-2 rounded-full bg-white/15" style="width: {{ $w }}px"></span>
                        <span class="ml-auto size-5 rounded-full opacity-80 {{ $c }}"></span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ------------------------------------------------------------ Languages --}}
<section class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
    <div class="reveal mx-auto max-w-2xl text-center">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.languages.eyebrow') }}</p>
        <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.languages.title') }}</h2>
        <p class="mt-4 text-ink-muted">{{ __('landing.languages.text') }}</p>
    </div>

    <div class="mt-10 grid gap-3 sm:mt-14 sm:grid-cols-3 sm:gap-4">
        @foreach ($locales as $code => $label)
            <div class="reveal rounded-lg border border-line bg-surface p-6" lang="{{ $code }}" data-delay="{{ $loop->index }}">
                <p class="font-display text-2xl text-brand-950">{{ $label }}</p>
                <ul class="mt-4 space-y-2.5 border-t border-line pt-4 text-sm text-ink-muted">
                    <li class="flex items-center gap-2.5"><x-ui.icon name="house" class="size-4 shrink-0 text-gold-600" />{{ __('landing.preview.households', [], $code) }}</li>
                    <li class="flex items-center gap-2.5"><x-ui.icon name="receipt" class="size-4 shrink-0 text-gold-600" />{{ __('landing.features.items.receipts.title', [], $code) }}</li>
                    <li class="flex items-center gap-2.5"><x-ui.icon name="clipboard-check" class="size-4 shrink-0 text-gold-600" />{{ __('landing.features.items.attendance.title', [], $code) }}</li>
                </ul>
            </div>
        @endforeach
    </div>
</section>

{{-- --------------------------------------------------------------- Pricing --}}
@if ($price)
<section id="pricing" class="border-y border-line bg-surface-warm">
    <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
        <div class="reveal mx-auto max-w-2xl text-center">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-600">{{ __('landing.pricing.eyebrow') }}</p>
            <h2 class="mt-4 font-display text-3xl font-normal leading-tight tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.pricing.title') }}</h2>
            <p class="mt-4 text-ink-muted">{{ __('landing.pricing.text') }}</p>
        </div>

        <div class="reveal relative mx-auto mt-10 max-w-md overflow-hidden rounded-lg border border-brand-200 bg-surface shadow-[0_30px_80px_-44px_rgb(7_60_48/0.5)] sm:mt-14">
            <div class="bg-brand-900 px-7 py-8 text-center text-white">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-500/20 px-3 py-1 text-xs font-medium text-gold-200"><span class="size-1.5 rounded-full bg-gold-500"></span>{{ __('landing.pricing.badge', ['days' => $days]) }}</span>
                <p class="mt-5 font-display text-6xl tracking-tight">{{ $price }}<span class="ml-1 font-sans text-base font-normal text-brand-200">/ {{ __('landing.pricing.per') }}</span></p>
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
                <a href="{{ $start }}" class="mt-7 flex items-center justify-center gap-2 rounded-lg bg-brand-900 px-7 py-3.5 text-[15px] font-medium text-white shadow-pop transition-colors duration-200 hover:bg-brand-800">
                    {{ __('landing.cta.trial') }}<x-ui.icon name="arrow-right" class="size-4" />
                </a>
                <p class="mt-4 text-center text-xs text-ink-subtle">{{ __('landing.pricing.note') }}</p>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ------------------------------------------------------------------ FAQ --}}
<section id="faq" class="mx-auto max-w-3xl px-5 py-16 sm:px-8 sm:py-24">
    <h2 class="reveal text-center font-display text-3xl font-normal tracking-tight text-brand-950 sm:text-4xl">{{ __('landing.faq.title') }}</h2>
    <div class="reveal mt-12 divide-y divide-line border-y border-line">
        @foreach (__('landing.faq.items') as $item)
            <details class="group py-5">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-6 font-medium text-ink [&::-webkit-details-marker]:hidden">
                    {{ $item['q'] }}
                    <span class="grid size-7 shrink-0 place-items-center rounded-full border border-line-strong text-ink-muted transition duration-200 group-open:rotate-45 group-open:border-brand-900 group-open:bg-brand-900 group-open:text-white">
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
    <div class="reveal relative mx-auto max-w-5xl overflow-hidden rounded-lg bg-brand-900 px-6 py-12 text-center text-white sm:px-12 sm:py-16">
        <div class="landing-pattern pointer-events-none absolute inset-0 opacity-[0.12]" aria-hidden="true"></div>
        <div class="relative">
            <h2 class="mx-auto max-w-2xl font-display text-3xl font-normal tracking-tight sm:text-4xl">{{ __('landing.cta.title') }}</h2>
            <p class="mx-auto mt-4 max-w-md text-brand-200">{{ __('landing.cta.text') }}</p>
            <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ $start }}" class="w-full rounded-lg bg-gold-500 px-7 py-3.5 text-center text-sm font-medium text-brand-950 transition-colors duration-200 hover:bg-gold-200 sm:w-auto">{{ __('landing.cta.trial') }}</a>
                @if ($wa)
                    <a href="https://wa.me/{{ $wa }}" class="w-full rounded-lg border border-white/25 px-7 py-3.5 text-center text-sm font-medium text-white transition-colors duration-200 hover:bg-white/10 sm:w-auto">{{ __('landing.cta.whatsapp') }}</a>
                @endif
                @if ($email)
                    <a href="mailto:{{ $email }}" class="w-full rounded-lg border border-white/25 px-7 py-3.5 text-center text-sm font-medium text-white transition-colors duration-200 hover:bg-white/10 sm:w-auto">{{ __('landing.cta.email') }}</a>
                @endif
                <a href="{{ route('login') }}" class="px-4 py-3 text-sm text-brand-200 underline-offset-4 hover:underline">{{ __('landing.cta.sign_in') }}</a>
            </div>
        </div>
    </div>
</section>
</main>

{{-- ---------------------------------------------------------------- Footer --}}
<footer class="border-t border-line bg-surface pb-24 md:pb-0">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-12 sm:px-8 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div>
            <x-brand.logo class="h-12" />
            <p class="mt-4 max-w-xs text-sm text-ink-muted">{{ __('landing.footer.tagline') }}</p>
        </div>
        <nav aria-label="{{ __('landing.footer.product') }}">
            <p class="text-sm font-semibold text-ink">{{ __('landing.footer.product') }}</p>
            <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                @foreach (['features', 'how', 'pricing', 'faq'] as $key)
                    <li><a href="{{ $links[$key] }}" class="transition-colors hover:text-ink">{{ __('landing.nav.'.$key) }}</a></li>
                @endforeach
            </ul>
        </nav>
        <nav aria-label="{{ __('landing.footer.account') }}">
            <p class="text-sm font-semibold text-ink">{{ __('landing.footer.account') }}</p>
            <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                <li><a href="{{ route('login') }}" class="transition-colors hover:text-ink">{{ __('landing.nav.sign_in') }}</a></li>
                <li><a href="{{ $start }}" class="transition-colors hover:text-ink">{{ __('landing.nav.demo') }}</a></li>
                @if ($wa)
                    <li><a href="https://wa.me/{{ $wa }}" class="transition-colors hover:text-ink">{{ __('landing.cta.whatsapp') }}</a></li>
                @endif
                @if ($email)
                    <li><a href="mailto:{{ $email }}" class="transition-colors hover:text-ink">{{ __('landing.cta.email') }}</a></li>
                @endif
            </ul>
        </nav>
        <nav aria-label="{{ __('landing.footer.legal') }}">
            <p class="text-sm font-semibold text-ink">{{ __('landing.footer.legal') }}</p>
            <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                <li><a href="{{ route('legal.terms') }}" class="transition-colors hover:text-ink">{{ __('legal.terms.title') }}</a></li>
                <li><a href="{{ route('legal.privacy') }}" class="transition-colors hover:text-ink">{{ __('legal.privacy.title') }}</a></li>
                <li><a href="{{ route('legal.refund') }}" class="transition-colors hover:text-ink">{{ __('legal.refund.title') }}</a></li>
                <li><a href="{{ route('legal.contact') }}" class="transition-colors hover:text-ink">{{ __('legal.contact.title') }}</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-5 py-5 text-xs text-ink-subtle sm:flex-row sm:px-8">
            <p>© {{ now()->year }} {{ $name }}. {{ __('landing.footer.rights') }}</p>
            <p class="flex items-center gap-2"><x-brand.logo mark class="h-5" />{{ __('landing.footer.by') }}</p>
        </div>
    </div>
</footer>

{{-- Phones: a sticky call to action once the hero has scrolled away --}}
<div x-data="{ show: false }" @scroll.window.passive="show = window.scrollY > 640" x-show="show" x-cloak
     x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
     class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-canvas/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur md:hidden">
    <a href="{{ $start }}" class="flex items-center justify-center gap-2 rounded-lg bg-brand-900 px-6 py-3.5 text-[15px] font-medium text-white">
        {{ __('landing.cta.trial') }}@if ($price)<span class="text-brand-200">· {{ __('landing.hero.price', ['price' => $price, 'days' => $days]) }}</span>@endif
    </a>
</div>

<script>
    // Gentle reveal on scroll. Content is already visible without JavaScript or with reduced motion.
    (function () {
        var items = document.querySelectorAll('.reveal');
        if (! ('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            items.forEach(function (el) { el.classList.add('is-in'); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
        items.forEach(function (el) { io.observe(el); });
    })();
</script>

@livewireScriptConfig
</body>
</html>
