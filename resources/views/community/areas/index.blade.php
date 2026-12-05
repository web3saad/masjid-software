<div class="mx-auto max-w-4xl">
    <x-ui.page-header :title="__('areas.title')" :subtitle="__('areas.subtitle')">
        <x-slot:breadcrumbs>
            <a href="{{ route('jamaat.households.index') }}" wire:navigate class="hover:text-ink">{{ __('households.title') }}</a> /
        </x-slot:breadcrumbs>
        @can('households.manage')
            <x-ui.button icon="plus" wire:click="create">{{ __('areas.actions.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.table>
            <x-slot:head>
                <x-ui.th>{{ __('areas.fields.name') }}</x-ui.th>
                <x-ui.th>{{ __('areas.fields.code') }}</x-ui.th>
                <x-ui.th align="right">{{ __('households.title') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th align="right"><span class="sr-only">{{ __('common.labels.actions') }}</span></x-ui.th>
            </x-slot:head>
            @forelse ($this->areas as $area)
                <tr wire:key="area-{{ $area->id }}">
                    <x-ui.td class="font-medium text-ink">{{ $area->name }}</x-ui.td>
                    <x-ui.td class="text-ink-muted">{{ $area->code ?? '—' }}</x-ui.td>
                    <x-ui.td align="right">{{ $area->households_count }}</x-ui.td>
                    <x-ui.td><x-ui.badge :tone="$area->is_active ? 'success' : 'neutral'">{{ $area->is_active ? __('common.labels.active') : __('common.labels.inactive') }}</x-ui.badge></x-ui.td>
                    <x-ui.td align="right">
                        @can('households.manage')
                            <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $area->id }})">{{ __('common.actions.edit') }}</x-ui.button>
                        @endcan
                    </x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="map-pin" :title="__('areas.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    <x-ui.modal wire:model="showForm" :title="$editingId ? __('areas.actions.edit') : __('areas.actions.create')">
        <div class="space-y-4">
            <x-form.field :label="__('areas.fields.name_en')" for="name_en" required>
                <x-form.input name="name_en" wire:model="name_en" />
            </x-form.field>
            <x-form.field :label="__('areas.fields.name_kn')" for="name_kn">
                <x-form.input name="name_kn" wire:model="name_kn" lang="kn" />
            </x-form.field>
            <x-form.field :label="__('areas.fields.name_ml')" for="name_ml">
                <x-form.input name="name_ml" wire:model="name_ml" lang="ml" />
            </x-form.field>
            <div class="grid grid-cols-2 gap-4">
                <x-form.field :label="__('areas.fields.code')" for="code">
                    <x-form.input name="code" wire:model="code" />
                </x-form.field>
                <x-form.field :label="__('areas.fields.sort_order')" for="sort_order">
                    <x-form.input name="sort_order" type="number" min="0" wire:model="sort_order" />
                </x-form.field>
            </div>
            <x-form.checkbox name="is_active" wire:model="is_active" :label="__('common.labels.active')" />
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('showForm', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="save" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
