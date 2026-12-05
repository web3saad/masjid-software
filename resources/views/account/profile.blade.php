<div>
    <x-ui.page-header :title="__('profile.title')" :subtitle="__('profile.subtitle')" />

    <div class="grid gap-6 xl:grid-cols-2">
        {{-- Details & language --}}
        <x-ui.card :title="__('profile.sections.details')" :description="__('profile.sections.details_help')">
            <form wire:submit="saveProfile" class="space-y-4" x-data="dirtyForm" novalidate>
                <x-form.field :label="__('users.fields.name')" for="name" required>
                    <x-form.input name="name" wire:model="name" autocomplete="name" required />
                </x-form.field>

                <x-form.field :label="__('users.fields.username')" for="username" :hint="__('profile.username_hint')">
                    <x-form.input name="username" :value="auth()->user()->username" disabled />
                </x-form.field>

                <x-form.field :label="__('users.fields.email')" for="email" :hint="__('users.hints.email')">
                    <x-form.input name="email" type="email" wire:model="email" autocomplete="email" />
                </x-form.field>

                <x-form.field :label="__('users.fields.locale')" for="locale" required>
                    <x-form.select name="locale" wire:model="locale" :options="config('app.supported_locales')" />
                </x-form.field>

                <div class="flex justify-end">
                    <x-ui.button type="submit" loading="saveProfile">{{ __('common.actions.save') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Password --}}
        <x-ui.card :title="__('profile.sections.password')" :description="__('profile.sections.password_help')">
            <form wire:submit="changePassword" class="space-y-4" x-data="dirtyForm" novalidate>
                <x-form.field :label="__('profile.fields.current_password')" for="current_password" required>
                    <x-form.password name="current_password" wire:model="current_password" autocomplete="current-password" required />
                </x-form.field>

                <x-form.field :label="__('auth.password_change.new_password')" for="password" :hint="__('auth.password_change.rules')" required>
                    <x-form.password name="password" wire:model="password" autocomplete="new-password" required />
                </x-form.field>

                <x-form.field :label="__('auth.password_change.confirm_password')" for="password_confirmation" required>
                    <x-form.password name="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required />
                </x-form.field>

                <div class="flex justify-end">
                    <x-ui.button type="submit" loading="changePassword" icon="key-round">{{ __('profile.actions.change_password') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Sessions --}}
        <x-ui.card :title="__('profile.sections.sessions')" :description="__('profile.sections.sessions_help')" :padded="false" class="xl:col-span-2">
            <ul class="divide-y divide-line">
                @foreach ($this->sessions as $session)
                    <li class="flex items-center gap-3 px-5 py-3">
                        <span class="grid size-8 place-items-center rounded-md bg-surface-warm text-ink-muted">
                            <x-ui.icon name="monitor-smartphone" class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-ink">{{ $session['agent'] }}</p>
                            <p class="text-xs text-ink-muted">{{ $session['ip'] ?? '—' }} · {{ __('profile.last_active', ['time' => $session['last_active']->diffForHumans()]) }}</p>
                        </div>
                        @if ($session['current'])
                            <x-ui.badge tone="success">{{ __('profile.this_device') }}</x-ui.badge>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if (count($this->sessions) > 1)
                <form wire:submit="logoutOtherSessions" class="flex flex-wrap items-end gap-3 border-t border-line bg-surface-warm px-5 py-4" novalidate>
                    <x-form.field :label="__('profile.fields.confirm_with_password')" for="sessions_password" class="min-w-[220px] flex-1">
                        <x-form.password name="sessions_password" wire:model="sessions_password" autocomplete="current-password" />
                    </x-form.field>
                    <x-ui.button type="submit" variant="secondary" icon="log-out" loading="logoutOtherSessions">{{ __('profile.actions.logout_others') }}</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</div>
