<div>
    <x-ui.page-header :title="__('madrasa.exams.title')" :subtitle="__('madrasa.exams.subtitle')">
        <select wire:model.live="year" class="control w-auto" aria-label="{{ __('madrasa.years.name') }}">
            <option value="">{{ __('madrasa.exams.all_years') }}</option>
            @foreach ($this->years as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </select>
        @can('exams.manage')
            <x-ui.button :href="route('madrasa.exams.create')" wire:navigate icon="plus">{{ __('madrasa.exams.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('madrasa.exams.name') }}</x-ui.th>
                <x-ui.th class="hidden sm:table-cell">{{ __('madrasa.exams.type') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('madrasa.years.dates') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->exams as $x)
                <tr wire:key="x-{{ $x->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td>
                        <a href="{{ route('madrasa.exams.show', $x) }}" wire:navigate class="font-medium text-brand-700 hover:underline">{{ $x->name }}</a>
                        <p class="text-xs text-ink-muted">{{ $x->academicYear->name }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden sm:table-cell">{{ $x->type->label() }}</x-ui.td>
                    <x-ui.td class="hidden text-ink-muted md:table-cell">{{ $x->starts_on->translatedFormat('d M') }} – {{ $x->ends_on->translatedFormat('d M Y') }}</x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$x->status" /></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="4"><x-ui.empty-state icon="file-pen-line" :title="__('madrasa.exams.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->exams->links() }}
    </x-ui.card>
</div>
