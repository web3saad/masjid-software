<div class="rounded-xl border border-line bg-surface p-6 shadow-xs sm:p-8">
    <span class="grid size-10 place-items-center rounded-full bg-gold-50 text-gold-700">
        <x-ui.icon name="key-round" class="size-5" />
    </span>
    <h1 class="mt-4 text-lg font-semibold text-ink">{{ __('auth.password_change.title') }}</h1>
    <p class="mt-1 text-ink-muted">{{ __('auth.password_change.intro', ['name' => auth()->user()->name]) }}</p>

    <form wire:submit="save" class="mt-6 space-y-4" x-data="dirtyForm" novalidate>
        <x-form.field :label="__('auth.password_change.new_password')" for="password" :hint="__('auth.password_change.rules')" required>
            <x-form.password name="password" wire:model="password" autocomplete="new-password" autofocus required />
        </x-form.field>

        <x-form.field :label="__('auth.password_change.confirm_password')" for="password_confirmation" required>
            <x-form.password name="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required />
        </x-form.field>

        <x-ui.button type="submit" class="w-full" loading="save">{{ __('auth.password_change.submit') }}</x-ui.button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-xs text-ink-muted underline-offset-2 hover:text-ink hover:underline">{{ __('nav.logout') }}</button>
    </form>
</div>
