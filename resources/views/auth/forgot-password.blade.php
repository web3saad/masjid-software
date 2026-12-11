<x-layouts.guest :title="__('auth.forgot.title')">
    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-[0_30px_80px_-40px_rgb(5_61_46/0.35)]">
        <div class="h-1.5 bg-gradient-to-r from-brand-900 via-brand-700 to-gold-500"></div>

        <div class="p-6 sm:p-8">
            <div class="text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-brand-900 text-gold-500"><x-ui.icon name="key-round" class="size-5" /></span>
                <h1 class="mt-4 font-display text-2xl font-medium tracking-tight text-brand-950">{{ __('auth.forgot.title') }}</h1>
                <p class="mt-1 text-ink-muted">{{ __('auth.forgot.subtitle') }}</p>
            </div>

            @if (session('status'))
                <x-ui.alert tone="success" class="mt-5">{{ session('status') }}</x-ui.alert>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-4" x-data="{ submitting: false }" @submit="submitting = true" novalidate>
                @csrf

                <x-form.field :label="__('auth.forgot.email')" for="email" required>
                    <x-form.input name="email" type="email" :value="old('email')" autocomplete="email" autocapitalize="none" spellcheck="false" autofocus required />
                </x-form.field>

                <button type="submit" x-bind:disabled="submitting"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-brand-900 px-6 py-3 text-sm font-medium text-white shadow-pop transition hover:bg-brand-800 disabled:opacity-60">
                    {{ __('auth.forgot.submit') }}
                    <x-ui.icon name="mail" class="size-4" />
                </button>
            </form>

            <details class="mt-6 rounded-xl bg-surface-muted p-4 text-sm">
                <summary class="cursor-pointer font-medium text-ink">{{ __('auth.forgot.no_email') }}</summary>
                <ol class="mt-4 space-y-3">
                    @foreach (__('auth.forgot.steps') as $i => $step)
                        <li class="flex items-start gap-3 text-ink">
                            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-900 text-xs font-medium text-gold-500">{{ $i + 1 }}</span>
                            <span class="pt-0.5">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-4 text-xs text-ink-muted">{{ __('auth.forgot.admin_note') }}</p>
            </details>

            <a href="{{ route('login') }}"
               class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-full border border-line-strong px-6 py-3 text-sm font-medium text-ink transition hover:bg-surface-muted">
                <x-ui.icon name="arrow-left" class="size-4" />{{ __('auth.forgot.back') }}
            </a>
        </div>
    </div>
</x-layouts.guest>
