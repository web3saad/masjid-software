<x-layouts.guest :title="__('auth.login.title')">
    <div class="rounded-xl border border-line bg-surface p-6 shadow-xs sm:p-8">
        <h1 class="text-lg font-semibold text-ink">{{ __('auth.login.title') }}</h1>
        <p class="mt-1 text-ink-muted">{{ __('auth.login.subtitle') }}</p>

        @if (session('status'))
            <x-ui.alert tone="info" class="mt-5">{{ session('status') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" x-data="{ submitting: false }" @submit="submitting = true" novalidate>
            @csrf

            <x-form.field :label="__('auth.login.login')" for="login" required>
                <x-form.input name="login" :value="old('login')" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus required />
            </x-form.field>

            <x-form.field :label="__('auth.login.password')" for="password" error="password" required>
                <x-form.password name="password" autocomplete="current-password" required />
            </x-form.field>

            <x-ui.button type="submit" class="w-full" x-bind:disabled="submitting">
                <span x-show="!submitting">{{ __('auth.login.submit') }}</span>
                <span x-show="submitting" x-cloak>{{ __('auth.login.signing_in') }}</span>
            </x-ui.button>
        </form>

        <p class="mt-6 flex items-start gap-2 text-xs text-ink-muted">
            <x-ui.icon name="shield-check" class="mt-0.5 size-3.5 shrink-0 text-brand-700" />
            {{ __('auth.login.help') }}
        </p>
    </div>
</x-layouts.guest>
