<div>
    <x-ui.page-header :title="__('residents.title')" :subtitle="__('residents.subtitle')">
        <x-ui.button variant="secondary" icon="download" wire:click="export" loading="export">{{ __('common.actions.export_csv') }}</x-ui.button>
        @can('residents.manage')
            <x-ui.button :href="route('jamaat.residents.create')" wire:navigate icon="user-plus">{{ __('residents.actions.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        {{-- Search on its own line, then three short filters side by side (they stay in one row on a phone). --}}
        <div class="space-y-2 border-b border-line px-4 py-3">
            <x-ui.search :placeholder="__('residents.search_placeholder')" class="min-w-0" />
            <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap sm:items-center">
                <select wire:model.live="area" class="control w-full min-w-0 sm:w-auto" aria-label="{{ __('households.fields.area') }}">
                    <option value="">{{ __('households.filters.all_areas') }}</option>
                    @foreach ($this->areas as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
                <select wire:model.live="status" class="control w-full min-w-0 sm:w-auto" aria-label="{{ __('common.labels.status') }}">
                    <option value="">{{ __('common.labels.all_statuses') }}</option>
                    @foreach (\App\Modules\Community\Enums\ResidentStatus::options() as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <select wire:model.live="member" class="control w-full min-w-0 sm:w-auto" aria-label="{{ __('residents.fields.is_member') }}">
                    <option value="">{{ __('residents.filters.type_all') }}</option>
                    <option value="yes">{{ __('residents.filters.type_members') }}</option>
                    <option value="no">{{ __('residents.filters.type_others') }}</option>
                </select>
                @if ($search !== '' || $area !== '' || $gender !== '' || $status !== 'active' || $member !== '' || $ageMin !== '' || $ageMax !== '')
                    <x-ui.button variant="ghost" size="sm" wire:click="clearFilters" icon="x" class="col-span-3 justify-self-start">{{ __('common.actions.clear_filters') }}</x-ui.button>
                @endif
            </div>
        </div>

        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th sortable="full_name" :sort-by="$sortBy" :sort-direction="$sortDirection">{{ __('residents.fields.full_name') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('residents.fields.household') }}</x-ui.th>
                <x-ui.th>{{ __('residents.fields.gender') }}</x-ui.th>
                <x-ui.th sortable="date_of_birth" :sort-by="$sortBy" :sort-direction="$sortDirection" class="hidden sm:table-cell">{{ __('residents.fields.age') }}</x-ui.th>
                <x-ui.th class="hidden lg:table-cell">{{ __('residents.fields.mobile') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->residents as $resident)
                <tr wire:key="r-{{ $resident->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td>
                        <a href="{{ route('jamaat.residents.show', $resident) }}" wire:navigate class="font-medium text-ink hover:text-brand-700">{{ $resident->displayName() }}</a>
                        <p class="text-xs text-ink-muted">{{ $resident->code }}@if ($resident->father_name) · {{ __('residents.child_of', ['name' => $resident->father_name]) }}@endif</p>
                    </x-ui.td>
                    <x-ui.td class="hidden md:table-cell">
                        @if ($resident->household)
                            <a href="{{ route('jamaat.households.show', $resident->household) }}" wire:navigate class="font-mono text-xs text-brand-700 hover:underline">{{ $resident->household->code }}</a>
                        @else
                            <x-ui.badge>{{ __('residents.non_member') }}</x-ui.badge>
                        @endif
                    </x-ui.td>
                    <x-ui.td>{{ $resident->gender->label() }}</x-ui.td>
                    <x-ui.td class="hidden sm:table-cell">{{ $resident->age() ?? '—' }}</x-ui.td>
                    <x-ui.td class="hidden text-ink-muted lg:table-cell">{{ $resident->mobile ?? '—' }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$resident->status" /></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="users" :title="__('residents.empty.title')" :description="__('residents.empty.description')" /></td></tr>
            @endforelse
        </x-ui.table>

        {{ $this->residents->links() }}
    </x-ui.card>
</div>
