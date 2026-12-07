<div>
    <x-ui.page-header :title="__('madrasa.students.title')" :subtitle="__('madrasa.students.subtitle')">
        @can('students.manage')
            <x-ui.button variant="secondary" icon="arrow-up-right" :href="route('madrasa.students.promotions')" wire:navigate>{{ __('madrasa.promotions.title') }}</x-ui.button>
            <x-ui.button :href="route('madrasa.students.create')" wire:navigate icon="user-plus">{{ __('madrasa.students.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('madrasa.students.search_placeholder')" />
            <select wire:model.live="division" class="control w-auto" aria-label="{{ __('madrasa.classes.division') }}">
                <option value="">{{ __('madrasa.students.all_divisions') }}</option>
                @foreach ($this->divisions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                @foreach (\App\Modules\Madrasa\Students\Enums\StudentStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </x-ui.filter-bar>
        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('madrasa.students.code') }}</x-ui.th>
                <x-ui.th>{{ __('residents.fields.full_name') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('madrasa.classes.division') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('madrasa.students.roll') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->students as $s)
                <tr wire:key="s-{{ $s->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td>
                        <a href="{{ route('madrasa.students.show', $s) }}" wire:navigate class="font-mono font-medium text-brand-700 hover:underline">{{ $s->code }}</a>
                        <p class="text-xs text-ink-muted">{{ $s->admission_no }}</p>
                    </x-ui.td>
                    <x-ui.td>
                        <p class="font-medium text-ink">{{ $s->resident->full_name }}</p>
                        <p class="text-xs text-ink-muted">{{ $s->resident->gender?->label() }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden md:table-cell">{{ $s->currentEnrollment?->division?->label() ?? '—' }}</x-ui.td>
                    <x-ui.td class="hidden md:table-cell">{{ $s->currentEnrollment?->roll_number ?? '—' }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$s->status" /></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="graduation-cap" :title="__('madrasa.students.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->students->links() }}
    </x-ui.card>
</div>
