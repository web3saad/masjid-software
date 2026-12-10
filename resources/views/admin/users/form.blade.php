<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('admin.users.index') }}" wire:navigate class="hover:text-ink">{{ __('users.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <x-ui.card>
        <form wire:submit="save" class="space-y-5" x-data="dirtyForm" novalidate>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('users.fields.name')" for="name" required class="sm:col-span-2">
                    <x-form.input name="name" wire:model="name" autocomplete="off" required />
                </x-form.field>

                <x-form.field :label="__('users.fields.username')" for="username" :hint="__('users.hints.username')" required>
                    <x-form.input name="username" wire:model.blur="username" autocomplete="off" autocapitalize="none" spellcheck="false" required />
                </x-form.field>

                <x-form.field :label="__('users.fields.role')" for="role" required>
                    <x-form.select name="role" wire:model.live="role" :options="\App\Core\Auth\Role::options()" />
                </x-form.field>

                @if (! $userId)
                    <x-form.field :label="__('users.fields.password')" for="password" :hint="__('auth.password_change.rules')" required>
                        <x-form.password name="password" wire:model="password" autocomplete="new-password" required />
                    </x-form.field>

                    <x-form.field :label="__('users.fields.password_confirmation')" for="password_confirmation" required>
                        <x-form.password name="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required />
                    </x-form.field>
                @endif

                <x-form.field :label="__('users.fields.locale')" for="locale" required>
                    <x-form.select name="locale" wire:model="locale" :options="config('app.supported_locales')" />
                </x-form.field>

                @if (! $userId && $role === 'teacher')
                    <x-form.field :label="__('residents.fields.gender')" for="gender" required>
                        <x-form.select name="gender" wire:model="gender" :options="\App\Modules\Community\Enums\Gender::options()" />
                    </x-form.field>
                @endif
            </div>

            @if (! $userId && $role === 'teacher')
                <div>
                    <p class="text-sm font-medium text-ink">{{ __('users.fields.classes') }}</p>
                    <p class="mt-0.5 text-xs text-ink-muted">{{ __('users.hints.classes') }}</p>
                    @if ($this->divisions === [])
                        <p class="mt-2 text-xs text-ink-subtle">{{ __('users.hints.no_classes') }}</p>
                    @else
                        <div class="mt-2 grid gap-2 sm:grid-cols-3">
                            @foreach ($this->divisions as $id => $label)
                                <label class="flex items-center gap-2 rounded-md border border-line px-3 py-2 text-sm" wire:key="div-{{ $id }}">
                                    <input type="checkbox" wire:model="divisionIds" value="{{ $id }}" class="accent-brand-700">
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('divisionIds')<p class="mt-2 text-xs text-danger-700">{{ $message }}</p>@enderror
                </div>
            @endif

            <x-ui.alert tone="info">
                {{ $role === 'teacher' ? __('users.hints.teacher_role') : __('users.hints.admin_role') }}
            </x-ui.alert>

            @if (! $userId)
                <p class="text-xs text-ink-muted">{{ __('users.hints.password_share') }}</p>
            @endif

            <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <x-ui.button variant="secondary" :href="$userId ? route('admin.users.show', $userId) : route('admin.users.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button type="submit" loading="save">{{ $userId ? __('common.actions.save') : __('users.actions.create') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
