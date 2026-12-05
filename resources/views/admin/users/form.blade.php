<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('admin.users.index') }}" wire:navigate class="hover:text-ink">{{ __('users.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    @if ($temporaryPassword)
        {{-- Shown exactly once, right after the account is created. --}}
        <x-ui.card>
            <div class="flex gap-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700">
                    <x-ui.icon name="circle-check" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[15px] font-semibold text-ink">{{ __('users.created.title', ['name' => $name]) }}</h2>
                    <p class="mt-1 text-ink-muted">{{ __('users.created.text') }}</p>

                    <dl class="mt-4 grid gap-3 rounded-lg border border-line bg-surface-warm p-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-ink-muted">{{ __('users.fields.username') }}</dt>
                            <dd class="mt-0.5 font-mono text-sm font-semibold text-ink">{{ $username }}</dd>
                        </div>
                        <div x-data="copyable(@js($temporaryPassword))">
                            <dt class="text-xs text-ink-muted">{{ __('users.fields.temporary_password') }}</dt>
                            <dd class="mt-0.5 flex items-center gap-2">
                                <span class="font-mono text-sm font-semibold tracking-wider text-ink">{{ $temporaryPassword }}</span>
                                <button type="button" @click="copy()" class="rounded p-1 text-ink-subtle hover:text-ink" aria-label="{{ __('common.actions.copy') }}">
                                    <x-ui.icon name="copy" class="size-4" x-show="!copied" />
                                    <x-ui.icon name="check" class="size-4 text-brand-700" x-show="copied" x-cloak />
                                </button>
                            </dd>
                        </div>
                    </dl>

                    <x-ui.alert tone="warning" class="mt-4">{{ __('users.created.warning') }}</x-ui.alert>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <x-ui.button :href="route('admin.users.show', $createdUserId)" wire:navigate>{{ __('users.actions.view_account') }}</x-ui.button>
                        <x-ui.button variant="secondary" :href="route('admin.users.create')">{{ __('users.actions.create_another') }}</x-ui.button>
                    </div>
                </div>
            </div>
        </x-ui.card>
    @else
        <x-ui.card>
            <form wire:submit="save" class="space-y-5" x-data="dirtyForm" novalidate>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.field :label="__('users.fields.name')" for="name" required class="sm:col-span-2">
                        <x-form.input name="name" wire:model="name" autocomplete="off" required />
                    </x-form.field>

                    <x-form.field :label="__('users.fields.username')" for="username" :hint="__('users.hints.username')" required>
                        <x-form.input name="username" wire:model.blur="username" autocomplete="off" autocapitalize="none" spellcheck="false" required />
                    </x-form.field>

                    <x-form.field :label="__('users.fields.email')" for="email" :hint="__('users.hints.email')">
                        <x-form.input name="email" type="email" wire:model="email" autocomplete="off" />
                    </x-form.field>

                    <x-form.field :label="__('users.fields.role')" for="role" required>
                        <x-form.select name="role" wire:model="role" :options="\App\Core\Auth\Role::options()" />
                    </x-form.field>

                    <x-form.field :label="__('users.fields.locale')" for="locale" required>
                        <x-form.select name="locale" wire:model="locale" :options="config('app.supported_locales')" />
                    </x-form.field>
                </div>

                <x-ui.alert tone="info">
                    {{ $role === 'teacher' ? __('users.hints.teacher_role') : __('users.hints.admin_role') }}
                </x-ui.alert>

                @if (! $userId)
                    <p class="text-xs text-ink-muted">{{ __('users.hints.temporary_password') }}</p>
                @endif

                <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                    <x-ui.button variant="secondary" :href="$userId ? route('admin.users.show', $userId) : route('admin.users.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" loading="save">{{ $userId ? __('common.actions.save') : __('users.actions.create') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif
</div>
