<x-layouts.guest :title="__('auth.login.title')">
    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-[0_30px_80px_-40px_rgb(5_61_46/0.35)]">
        <div class="h-1.5 bg-gradient-to-r from-brand-900 via-brand-700 to-gold-500"></div>

        <div class="p-6 sm:p-8">
            <div class="text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-brand-900 text-gold-500"><x-ui.icon name="lock-keyhole" class="size-5" /></span>
                <h1 class="mt-4 font-display text-2xl font-medium tracking-tight text-brand-950">{{ __('auth.login.title') }}</h1>
                <p class="mt-1 text-ink-muted">{{ __('auth.login.subtitle') }}</p>
            </div>

            @if (session('status'))
                <x-ui.alert tone="info" class="mt-5">{{ session('status') }}</x-ui.alert>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-4" x-data="{ submitting: false }" @submit="submitting = true" novalidate>
                @csrf

                <x-form.field :label="__('auth.login.login')" for="login" required>
                    <x-form.input name="login" :value="old('login')" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus required />
                </x-form.field>

                <x-form.field :label="__('auth.login.password')" for="password" error="password" required>
                    <x-form.password name="password" autocomplete="current-password" required />
                </x-form.field>

                <button type="submit" x-bind:disabled="submitting"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-brand-900 px-6 py-3 text-sm font-medium text-white shadow-pop transition hover:bg-brand-800 disabled:opacity-60">
                    <span x-show="!submitting">{{ __('auth.login.submit') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('auth.login.signing_in') }}</span>
                    <x-ui.icon name="arrow-right" class="size-4" x-show="!submitting" />
                </button>
            </form>

            <div class="mt-5 grid gap-3 {{ Route::has('register') && config('platform.registration_open') ? 'sm:grid-cols-2' : '' }}">
                <a href="{{ route('password.request') }}"
                   class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full border border-line-strong px-3 py-2.5 text-sm font-medium text-ink transition hover:bg-surface-muted">
                    <x-ui.icon name="key-round" class="size-4 text-ink-muted" />{{ __('auth.login.forgot') }}
                </a>
                @if (Route::has('register') && config('platform.registration_open'))
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full border border-brand-700 px-3 py-2.5 text-sm font-medium text-brand-800 transition hover:bg-brand-50">
                        <x-ui.icon name="user-plus" class="size-4" />{{ __('auth.login.create') }}
                    </a>
                @endif
            </div>

            <p class="mt-6 flex items-start gap-2 border-t border-line pt-5 text-xs text-ink-muted">
                <x-ui.icon name="shield-check" class="mt-0.5 size-3.5 shrink-0 text-brand-700" />
                {{ __('auth.login.help') }}
            </p>
        </div>
    </div>

    <nav class="mt-5 flex justify-center gap-4 text-xs text-ink-subtle" aria-label="{{ __('landing.footer.legal') }}">
        <a href="{{ route('legal.terms') }}" class="hover:text-ink">{{ __('legal.terms.title') }}</a>
        <a href="{{ route('legal.privacy') }}" class="hover:text-ink">{{ __('legal.privacy.title') }}</a>
        <a href="{{ route('legal.refund') }}" class="hover:text-ink">{{ __('legal.refund.title') }}</a>
        <a href="{{ route('legal.contact') }}" class="hover:text-ink">{{ __('legal.contact.title') }}</a>
    </nav>
</x-layouts.guest>
