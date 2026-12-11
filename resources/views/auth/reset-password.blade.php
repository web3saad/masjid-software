<x-layouts.guest :title="__('auth.reset.title')">
    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-[0_30px_80px_-40px_rgb(5_61_46/0.35)]">
        <div class="h-1.5 bg-gradient-to-r from-brand-900 via-brand-700 to-gold-500"></div>

        <div class="p-6 sm:p-8">
            <div class="text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-brand-900 text-gold-500"><x-ui.icon name="lock-keyhole" class="size-5" /></span>
                <h1 class="mt-4 font-display text-2xl font-medium tracking-tight text-brand-950">{{ __('auth.reset.title') }}</h1>
                <p class="mt-1 text-ink-muted">{{ __('auth.reset.subtitle') }}</p>
            </div>

            @error('email')
                <x-ui.alert tone="danger" class="mt-5">
                    {{ $message }}
                    <a href="{{ route('password.request') }}" class="font-medium underline underline-offset-2">{{ __('auth.reset.again') }}</a>
                </x-ui.alert>
            @enderror

            <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-4" x-data="{ submitting: false }" @submit="submitting = true" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">
                <input type="hidden" name="email" value="{{ old('email', $request->query('email')) }}">

                <x-form.field :label="__('auth.reset.password')" for="password" required :hint="__('auth.reset.hint')">
                    <x-form.password name="password" autocomplete="new-password" autofocus required />
                </x-form.field>

                <x-form.field :label="__('auth.reset.password_confirmation')" for="password_confirmation" required>
                    <x-form.password name="password_confirmation" autocomplete="new-password" required />
                </x-form.field>

                <button type="submit" x-bind:disabled="submitting"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-brand-900 px-6 py-3 text-sm font-medium text-white shadow-pop transition hover:bg-brand-800 disabled:opacity-60">
                    {{ __('auth.reset.submit') }}
                    <x-ui.icon name="arrow-right" class="size-4" />
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
