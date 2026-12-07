<div>
    <x-ui.page-header :title="__('console.plans.title')" :subtitle="__('console.plans.subtitle')">
        <x-ui.button wire:click="create" icon="plus">{{ __('console.plans.create') }}</x-ui.button>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.table>
            <x-slot:head>
                <x-ui.th>{{ __('console.plans.fields.name') }}</x-ui.th>
                <x-ui.th align="right">{{ __('console.plans.fields.price_monthly') }}</x-ui.th>
                <x-ui.th class="hidden sm:table-cell">{{ __('console.plans.masjids') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th align="right"><span class="sr-only">{{ __('common.labels.actions') }}</span></x-ui.th>
            </x-slot:head>
            @forelse ($plans as $plan)
                <tr>
                    <x-ui.td>
                        <p class="font-medium text-ink">{{ $plan->name }}</p>
                        @if ($plan->description)<p class="text-xs text-ink-muted">{{ $plan->description }}</p>@endif
                    </x-ui.td>
                    <x-ui.td align="right" class="tabular">{{ money($plan->price_monthly) }}</x-ui.td>
                    <x-ui.td class="hidden sm:table-cell tabular">{{ num($plan->masjids_count) }}</x-ui.td>
                    <x-ui.td><x-ui.badge :tone="$plan->is_active ? 'success' : 'neutral'">{{ $plan->is_active ? __('console.plans.offered') : __('console.plans.hidden') }}</x-ui.badge></x-ui.td>
                    <x-ui.td align="right"><x-ui.button size="sm" variant="ghost" icon="pencil" wire:click="edit({{ $plan->id }})">{{ __('common.actions.edit') }}</x-ui.button></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="wallet" :title="__('console.plans.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    <x-ui.modal wire:model="dialog" :title="$editingId ? __('console.plans.edit') : __('console.plans.create')">
        <form wire:submit="save" id="plan-form" class="space-y-4" novalidate>
            <x-form.field :label="__('console.plans.fields.name')" for="form.name" required>
                <x-form.input name="form.name" wire:model="form.name" />
            </x-form.field>
            <x-form.field :label="__('console.plans.fields.price_monthly')" for="form.price_monthly" required>
                <x-form.input name="form.price_monthly" type="number" step="1" min="0" wire:model="form.price_monthly" />
            </x-form.field>
            <x-form.field :label="__('console.plans.fields.description')" for="form.description">
                <x-form.input name="form.description" wire:model="form.description" />
            </x-form.field>
            <x-form.field :label="__('console.plans.fields.sort_order')" for="form.sort_order" required>
                <x-form.input name="form.sort_order" type="number" min="0" wire:model="form.sort_order" />
            </x-form.field>
            <x-form.checkbox name="form.is_active" wire:model="form.is_active" :label="__('console.plans.offer_on_signup')" />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="plan-form" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
