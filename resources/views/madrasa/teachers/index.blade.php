<div>
    <x-ui.page-header :title="__('madrasa.teachers.title')" :subtitle="__('madrasa.teachers.subtitle')">
        @can('users.manage')
            <x-ui.button :href="route('admin.users.create')" wire:navigate icon="user-plus">{{ __('madrasa.teachers.add_via_users') }}</x-ui.button>
        @endcan
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <x-ui.search :placeholder="__('madrasa.teachers.search_placeholder')" />
            <select wire:model.live="status" class="control w-auto" aria-label="{{ __('common.labels.status') }}">
                <option value="">{{ __('common.labels.all_statuses') }}</option>
                @foreach (\App\Modules\Madrasa\Teachers\Enums\TeacherStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </x-ui.filter-bar>
        <x-ui.table wire:loading.class="opacity-60">
            <x-slot:head>
                <x-ui.th>{{ __('madrasa.teachers.code') }}</x-ui.th>
                <x-ui.th>{{ __('residents.fields.full_name') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('madrasa.teachers.assignments') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('madrasa.teachers.login') }}</x-ui.th>
                <x-ui.th>{{ __('common.labels.status') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->teachers as $t)
                <tr wire:key="t-{{ $t->id }}" class="hover:bg-surface-warm/60">
                    <x-ui.td><a href="{{ route('madrasa.teachers.show', $t) }}" wire:navigate class="font-mono font-medium text-brand-700 hover:underline">{{ $t->code }}</a></x-ui.td>
                    <x-ui.td>
                        <p class="font-medium text-ink">{{ $t->full_name }}</p>
                        <p class="text-xs text-ink-muted">{{ $t->mobile }}</p>
                    </x-ui.td>
                    <x-ui.td class="hidden text-ink-muted md:table-cell">{{ __('madrasa.teachers.assignment_counts', ['classes' => $t->classes_count, 'subjects' => $t->subjects_count]) }}</x-ui.td>
                    <x-ui.td class="hidden md:table-cell">
                        @if ($t->user)<span class="font-mono text-xs">{{ $t->user->username }}</span>@else<span class="text-xs text-ink-subtle">—</span>@endif
                    </x-ui.td>
                    <x-ui.td><x-ui.badge :enum="$t->status" /></x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="contact" :title="__('madrasa.teachers.empty')" /></td></tr>
            @endforelse
        </x-ui.table>
        {{ $this->teachers->links() }}
    </x-ui.card>
</div>
