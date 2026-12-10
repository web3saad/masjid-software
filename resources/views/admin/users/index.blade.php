<div>
    <x-ui.page-header :title="__('users.title')" :subtitle="__('users.subtitle')" compact>
        <x-ui.button :href="route('admin.users.create')" wire:navigate icon="user-plus">{{ __('users.actions.create') }}</x-ui.button>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        {{-- Filters --}}
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 max-sm:grid max-sm:grid-cols-2 max-sm:gap-2">
            <div class="relative min-w-0 flex-1 max-sm:col-span-2 sm:min-w-[220px]">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-subtle" />
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('users.search_placeholder') }}"
                       class="control pl-9" aria-label="{{ __('common.actions.search') }}">
            </div>
            <select wire:model.live="role" class="control w-auto" aria-label="{{ __('users.fields.role') }}">
                <option value="">{{ __('users.filters.all_roles') }}</option>
                @foreach (\App\Core\Auth\Role::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('users.filters.all_statuses') }}</option>
                <option value="active">{{ __('common.labels.active') }}</option>
                <option value="inactive">{{ __('common.labels.inactive') }}</option>
            </select>
            @if ($search !== '' || $role !== '' || $status !== '')
                <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x">{{ __('common.actions.clear_filters') }}</x-ui.button>
            @endif
        </div>

        {{-- Phones: one simple row per user. Larger screens: the table below. --}}
        <ul class="divide-y divide-line md:hidden" wire:loading.class="opacity-60" wire:target="search,role,status,sort,clearFilters,nextPage,previousPage">
            @forelse ($this->users as $u)
                <li wire:key="um-{{ $u->id }}">
                    <a href="{{ route('admin.users.show', $u) }}" wire:navigate class="flex items-center gap-3 px-4 py-3">
                        <x-ui.avatar :initials="$u->initials()" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-medium text-ink">{{ $u->name }}</p>
                            <p class="truncate text-xs text-ink-subtle">{{ collect([$u->primaryRole()?->label(), $u->username])->filter()->implode(' · ') }}</p>
                            @unless ($u->is_active)<x-ui.badge tone="neutral" class="mt-1">{{ __('common.labels.inactive') }}</x-ui.badge>@endunless
                        </div>
                        <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-ink-subtle" />
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="users" :title="__('users.empty.title')" :description="__('users.empty.description')" /></li>
            @endforelse
        </ul>
        <x-ui.table class="max-md:hidden" wire:loading.class="opacity-60" wire:target="search,role,status,sort,clearFilters,nextPage,previousPage">
            <x-slot:head>
                <x-ui.th sortable="name" :sort-by="$sortBy" :sort-direction="$sortDirection">{{ __('users.fields.name') }}</x-ui.th>
                <x-ui.th sortable="username" :sort-by="$sortBy" :sort-direction="$sortDirection" class="hidden md:table-cell">{{ __('users.fields.username') }}</x-ui.th>
                <x-ui.th>{{ __('users.fields.role') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th sortable="last_login_at" :sort-by="$sortBy" :sort-direction="$sortDirection" class="hidden lg:table-cell">{{ __('users.fields.last_login') }}</x-ui.th>
                <x-ui.th align="right"><span class="sr-only">{{ __('common.labels.actions') }}</span></x-ui.th>
            </x-slot:head>

                @forelse ($this->users as $user)
                    <tr wire:key="user-{{ $user->id }}" class="hover:bg-surface-warm/60">
                        <x-ui.td>
                            <div class="flex items-center gap-3">
                                <x-ui.avatar :initials="$user->initials()" />
                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.show', $user) }}" wire:navigate class="block truncate font-medium text-ink hover:text-brand-700">{{ $user->name }}</a>
                                    <p class="truncate text-xs text-ink-muted md:hidden">{{ $user->username }}</p>
                                </div>
                            </div>
                        </x-ui.td>
                        <x-ui.td class="hidden text-ink-muted md:table-cell">{{ $user->username }}</x-ui.td>
                        <x-ui.td>
                            @if ($role = $user->primaryRole())
                                <x-ui.badge :enum="$role" />
                            @endif
                        </x-ui.td>
                        <x-ui.td>
                            <x-ui.badge :tone="$user->is_active ? 'success' : 'neutral'">{{ $user->is_active ? __('common.labels.active') : __('common.labels.inactive') }}</x-ui.badge>
                        </x-ui.td>
                        <x-ui.td class="hidden text-ink-muted lg:table-cell">{{ $user->last_login_at?->diffForHumans() ?? __('common.labels.never') }}</x-ui.td>
                        <x-ui.td align="right">
                            <x-ui.button variant="ghost" size="sm" :href="route('admin.users.show', $user)" wire:navigate>{{ __('common.actions.view') }}</x-ui.button>
                        </x-ui.td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-ui.empty-state icon="users" :title="__('users.empty.title')" :description="__('users.empty.description')" />
                        </td>
                    </tr>
                @endforelse
        </x-ui.table>

        {{ $this->users->links() }}
    </x-ui.card>
</div>
