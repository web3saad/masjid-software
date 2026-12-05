<x-layouts.guest :title="__('auth.confirm.title')">
    <div class="rounded-xl border border-line bg-surface p-6 shadow-xs sm:p-8">
        <span class="grid size-10 place-items-center rounded-full bg-gold-50 text-gold-700">
            <x-ui.icon name="lock" class="size-5" />
        </span>
        <h1 class="mt-4 text-lg font-semibold text-ink">{{ __('auth.confirm.title') }}</h1>
        <p class="mt-1 text-ink-muted">{{ __('auth.confirm.text') }}</p>

        <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf
            <x-form.field :label="__('auth.login.password')" for="password" required>
                <x-form.password name="password" autocomplete="current-password" autofocus required />
            </x-form.field>

            <div class="flex items-center justify-between gap-2">
                <x-ui.button variant="ghost" :href="url()->previous()">{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('auth.confirm.submit') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.guest>
