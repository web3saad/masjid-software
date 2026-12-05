@php($user = $this->user)
@php($isSelf = $user->is(auth()->user()))
<div>
    <x-ui.page-header :title="$user->name" :subtitle="'@'.$user->username">
        <x-slot:breadcrumbs>
            <a href="{{ route('admin.users.index') }}" wire:navigate class="hover:text-ink">{{ __('users.title') }}</a> /
        </x-slot:breadcrumbs>

        <x-ui.button variant="secondary" icon="pencil" :href="route('admin.users.edit', $user)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
    </x-ui.page-header>

    @if ($temporaryPassword)
        <x-ui.alert tone="success" :title="__('users.reset.done_title')" class="mb-6">
            <div x-data="copyable(@js($temporaryPassword))" class="flex flex-wrap items-center gap-2">
                <span>{{ __('users.fields.temporary_password') }}:</span>
                <span class="font-mono font-semibold tracking-wider">{{ $temporaryPassword }}</span>
                <button type="button" @click="copy()" class="rounded p-1 hover:bg-brand-100" aria-label="{{ __('common.actions.copy') }}">
                    <x-ui.icon name="copy" class="size-4" x-show="!copied" />
                    <x-ui.icon name="check" class="size-4" x-show="copied" x-cloak />
                </button>
            </div>
            <p class="mt-1">{{ __('users.reset.done_text') }}</p>
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Account --}}
            <x-ui.card :title="__('users.sections.account')">
                <dl class="divide-y divide-line">
                    <x-ui.description :label="__('users.fields.role')">
                        @if ($role = $user->primaryRole())<x-ui.badge :enum="$role" />@endif
                    </x-ui.description>
                    <x-ui.description :label="__('common.labels.status')">
                        <x-ui.badge :tone="$user->is_active ? 'success' : 'neutral'">{{ $user->is_active ? __('common.labels.active') : __('common.labels.inactive') }}</x-ui.badge>
                        @if (! $user->is_active && $user->deactivated_at)
                            <span class="ml-2 text-xs text-ink-muted">{{ __('users.deactivated_on', ['date' => $user->deactivated_at->translatedFormat('d M Y'), 'by' => $user->deactivatedBy?->name ?? '—']) }}</span>
                        @endif
                    </x-ui.description>
                    <x-ui.description :label="__('users.fields.email')">{{ $user->email ?? '—' }}</x-ui.description>
                    <x-ui.description :label="__('users.fields.locale')">{{ config('app.supported_locales')[$user->locale] ?? $user->locale }}</x-ui.description>
                    <x-ui.description :label="__('users.fields.last_login')">
                        {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, h:i A') : __('common.labels.never') }}
                    </x-ui.description>
                    <x-ui.description :label="__('users.fields.password_status')">
                        @if ($user->must_change_password)
                            <x-ui.badge tone="warning">{{ __('users.password_pending_change') }}</x-ui.badge>
                        @else
                            {{ $user->password_changed_at ? __('users.password_changed_on', ['date' => $user->password_changed_at->translatedFormat('d M Y')]) : '—' }}
                        @endif
                    </x-ui.description>
                    <x-ui.description :label="__('common.labels.created_at')">{{ $user->created_at->translatedFormat('d M Y') }}</x-ui.description>
                </dl>
            </x-ui.card>

            {{-- Permissions --}}
            <x-ui.card :title="__('users.sections.permissions')" :description="__('users.sections.permissions_help')">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ __('users.permissions.from_role') }}</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @forelse ($this->rolePermissions as $permission)
                        <x-ui.badge>{{ \App\Core\Auth\PermissionCatalogue::label($permission) }}</x-ui.badge>
                    @empty
                        <span class="text-ink-muted">—</span>
                    @endforelse
                </div>

                @if ($this->grantablePermissions !== [])
                    <form wire:submit="savePermissions" class="mt-6 border-t border-line pt-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ __('users.permissions.extra') }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ __('users.permissions.extra_help') }}</p>
                        <div class="mt-3 grid gap-1 sm:grid-cols-2">
                            @foreach ($this->grantablePermissions as $permission)
                                <x-form.checkbox name="extraPermissions[]" :value="$permission" wire:model="extraPermissions"
                                    :label="\App\Core\Auth\PermissionCatalogue::label($permission)" />
                            @endforeach
                        </div>
                        <div class="mt-4 flex justify-end">
                            <x-ui.button type="submit" variant="secondary" icon="shield-check" loading="savePermissions">{{ __('users.actions.save_permissions') }}</x-ui.button>
                        </div>
                    </form>
                @elseif ($user->isAdmin())
                    <p class="mt-5 border-t border-line pt-4 text-xs text-ink-muted">{{ __('users.permissions.admin_has_all') }}</p>
                @endif
            </x-ui.card>

            {{-- Login history --}}
            <x-ui.card :title="__('users.sections.login_history')" :padded="false">
                @if ($this->loginHistory->isEmpty())
                    <x-ui.empty-state compact icon="clock" :title="__('users.empty.login_history')" />
                @else
                    <x-ui.table>
                        <x-slot:head>
                            <x-ui.th>{{ __('users.history.event') }}</x-ui.th>
                            <x-ui.th>{{ __('common.labels.date') }}</x-ui.th>
                            <x-ui.th class="hidden sm:table-cell">{{ __('users.history.ip') }}</x-ui.th>
                        </x-slot:head>
                        @foreach ($this->loginHistory as $entry)
                            <tr wire:key="lh-{{ $entry->id }}">
                                <x-ui.td><x-ui.badge :enum="$entry->event" /></x-ui.td>
                                <x-ui.td class="text-ink-muted">{{ $entry->created_at->translatedFormat('d M Y, h:i A') }}</x-ui.td>
                                <x-ui.td class="hidden font-mono text-xs text-ink-muted sm:table-cell">{{ $entry->ip_address }}</x-ui.td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            {{-- Actions --}}
            <x-ui.card :title="__('users.sections.actions')">
                <div class="space-y-3">
                    @unless ($isSelf)
                        <div>
                            <x-ui.confirm action="resetPassword" icon="key-round" tone="warning" class="w-full"
                                :title="__('users.reset.confirm_title')" :message="__('users.reset.confirm_text', ['name' => $user->name])"
                                :confirm-label="__('users.actions.reset_password')">
                                {{ __('users.actions.reset_password') }}
                            </x-ui.confirm>
                        </div>

                        <div>
                            @if ($user->is_active)
                                <x-ui.confirm action="deactivate" icon="ban" class="w-full"
                                    :title="__('users.deactivate.confirm_title')" :message="__('users.deactivate.confirm_text', ['name' => $user->name])"
                                    :confirm-label="__('users.actions.deactivate')">
                                    {{ __('users.actions.deactivate') }}
                                </x-ui.confirm>
                            @else
                                <x-ui.confirm action="activate" icon="power" tone="success" class="w-full"
                                    :title="__('users.activate.confirm_title')" :message="__('users.activate.confirm_text', ['name' => $user->name])"
                                    :confirm-label="__('users.actions.activate')">
                                    {{ __('users.actions.activate') }}
                                </x-ui.confirm>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-ink-muted">{{ __('users.self_actions_hint') }}</p>
                        <x-ui.button variant="secondary" :href="route('profile')" wire:navigate icon="user" class="w-full">{{ __('nav.profile') }}</x-ui.button>
                    @endunless
                </div>
            </x-ui.card>

            {{-- Sessions --}}
            <x-ui.card :title="__('users.sections.sessions')" :padded="false">
                @if ($this->sessions === [])
                    <x-ui.empty-state compact icon="monitor-smartphone" :title="__('users.empty.sessions')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($this->sessions as $session)
                            <li class="px-5 py-3">
                                <p class="font-medium text-ink">{{ $session['agent'] }}</p>
                                <p class="text-xs text-ink-muted">{{ $session['ip'] ?? '—' }} · {{ __('profile.last_active', ['time' => $session['last_active']->diffForHumans()]) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    @unless ($isSelf)
                        <div class="border-t border-line px-5 py-3">
                            <x-ui.confirm action="endSessions" icon="log-out" button-variant="ghost" size="sm"
                                :title="__('users.sessions.confirm_title')" :message="__('users.sessions.confirm_text', ['name' => $user->name])"
                                :confirm-label="__('users.actions.end_sessions')">
                                {{ __('users.actions.end_sessions') }}
                            </x-ui.confirm>
                        </div>
                    @endunless
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
