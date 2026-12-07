<div>
    <x-ui.page-header :title="__('madrasa.academics_title')" :subtitle="__('madrasa.years.subtitle')">
        <x-ui.button icon="plus" wire:click="openCreate">{{ __('madrasa.years.create') }}</x-ui.button>
    </x-ui.page-header>

    @include('madrasa.academics.tabs')

    <x-ui.card :padded="false">
        <x-ui.table>
            <x-slot:head>
                <x-ui.th>{{ __('madrasa.years.name') }}</x-ui.th>
                <x-ui.th>{{ __('madrasa.years.dates') }}</x-ui.th>
                <x-ui.th align="right">{{ __('madrasa.classes.divisions') }}</x-ui.th>
                <x-ui.th align="right">{{ __('madrasa.students.title') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
                <x-ui.th align="right"></x-ui.th>
            </x-slot:head>
            @forelse ($this->years as $y)
                <tr wire:key="y-{{ $y->id }}">
                    <x-ui.td class="font-medium">{{ $y->name }} @if ($y->is_current)<x-ui.badge tone="success">{{ __('madrasa.years.current') }}</x-ui.badge>@endif</x-ui.td>
                    <x-ui.td class="whitespace-nowrap text-ink-muted">{{ $y->starts_on->translatedFormat('d M Y') }} – {{ $y->ends_on->translatedFormat('d M Y') }}</x-ui.td>
                    <x-ui.td align="right">{{ $y->divisions_count }}</x-ui.td>
                    <x-ui.td align="right">{{ $y->enrollments_count }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$y->status" /></x-ui.td>
                    <x-ui.td align="right" class="whitespace-nowrap">
                        @if ($y->status->value !== 'closed')
                            <x-ui.button size="sm" variant="ghost" icon="copy" wire:click="openRollOver({{ $y->id }})">{{ __('madrasa.years.roll_over') }}</x-ui.button>
                            @unless ($y->is_current)
                                <x-ui.button size="sm" variant="ghost" icon="star" wire:click="makeCurrent({{ $y->id }})">{{ __('madrasa.years.make_current') }}</x-ui.button>
                            @endunless
                            <x-ui.confirm action="close" :params="[$y->id]" size="sm" button-variant="ghost" icon="lock" tone="warning" :title="__('madrasa.years.close_title', ['year' => $y->name])" :message="__('madrasa.years.close_text')">{{ __('accounting.years.close') }}</x-ui.confirm>
                        @endif
                    </x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="calendar-range" :title="__('madrasa.years.empty')" :description="__('madrasa.years.empty_help')" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    <x-ui.modal wire:model="creating" :title="__('madrasa.years.create')">
        <div class="space-y-4">
            <x-form.field :label="__('madrasa.years.name')" for="name" required :hint="__('madrasa.years.name_hint')">
                <x-form.input name="name" wire:model="name" />
            </x-form.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field :label="__('madrasa.years.starts_on')" for="starts_on" required>
                    <x-form.input name="starts_on" type="date" wire:model="starts_on" />
                </x-form.field>
                <x-form.field :label="__('madrasa.years.ends_on')" for="ends_on" required>
                    <x-form.input name="ends_on" type="date" wire:model="ends_on" />
                </x-form.field>
            </div>
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('creating', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="create" loading="create">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal wire:model="rollingInto" :title="__('madrasa.years.roll_over')">
        <p class="mb-4 text-sm text-ink-muted">{{ __('madrasa.years.roll_over_help') }}</p>
        <x-form.field :label="__('madrasa.years.copy_from')" for="rollFrom" required>
            <x-form.select name="rollFrom" wire:model="rollFrom" :options="$this->years->reject(fn ($y) => $y->id === (int) $rollingInto)->pluck('name', 'id')->all()" :placeholder="__('common.labels.select')" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('rollingInto', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="rollOver" loading="rollOver">{{ __('madrasa.years.roll_over') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
