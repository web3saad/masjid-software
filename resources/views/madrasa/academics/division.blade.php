@php($d = $this->division)
<div>
    <x-ui.page-header :title="$d->label()" :subtitle="$d->academicYear->name.' · '.$this->students->count().($d->capacity ? '/'.$d->capacity : '').' '.__('madrasa.classes.students_short')">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.classes.index', ['year' => $d->academic_year_id]) }}" wire:navigate class="hover:text-ink">{{ __('madrasa.classes.title') }}</a> /
        </x-slot:breadcrumbs>
        @if (Route::has('madrasa.students.id-cards'))
            <x-ui.button variant="secondary" icon="id-card" :href="route('madrasa.students.id-cards', ['division' => $d->id])" target="_blank">{{ __('madrasa.students.id_cards') }}</x-ui.button>
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('madrasa.students.title')" :padded="false" class="lg:col-span-2">
            @can('students.manage')
                <div class="flex flex-wrap items-center gap-2 border-b border-line px-5 py-3">
                    <div class="min-w-0 flex-1"><x-form.lookup name="student_id" method="lookupStudents" :placeholder="__('madrasa.students.enroll_placeholder')" /></div>
                    <x-ui.button size="sm" icon="user-plus" wire:click="enrollStudent" loading="enrollStudent">{{ __('madrasa.students.enroll') }}</x-ui.button>
                </div>
            @endcan
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th class="w-16">{{ __('madrasa.students.roll') }}</x-ui.th>
                    <x-ui.th>{{ __('residents.fields.full_name') }}</x-ui.th>
                    <x-ui.th class="hidden sm:table-cell">{{ __('residents.fields.gender') }}</x-ui.th>
                    <x-ui.th class="hidden sm:table-cell">{{ __('madrasa.students.code') }}</x-ui.th>
                </x-slot:head>
                @forelse ($this->students as $e)
                    <tr wire:key="e-{{ $e->id }}">
                        <x-ui.td>{{ $e->roll_number }}</x-ui.td>
                        <x-ui.td><a href="{{ route('madrasa.students.show', $e->student) }}" wire:navigate class="font-medium text-brand-700 hover:underline">{{ $e->student->resident->full_name }}</a></x-ui.td>
                        <x-ui.td class="hidden sm:table-cell">{{ $e->student->resident->gender?->label() }}</x-ui.td>
                        <x-ui.td class="hidden font-mono text-xs sm:table-cell">{{ $e->student->code }}</x-ui.td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-ui.empty-state compact icon="graduation-cap" :title="__('madrasa.students.none_in_division')" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        <x-ui.card :title="__('madrasa.teachers.title')">
            <form wire:submit="saveTeachers" class="space-y-4">
                <x-form.field :label="__('madrasa.teachers.class_teacher')" for="classTeacherId">
                    <x-form.select name="classTeacherId" wire:model="classTeacherId" :options="$this->teachers" :placeholder="'—'" />
                </x-form.field>
                @forelse ($this->subjects as $cs)
                    <x-form.field :label="$cs->subject->name" for="st-{{ $cs->subject_id }}">
                        <x-form.select name="subjectTeachers.{{ $cs->subject_id }}" id="st-{{ $cs->subject_id }}" wire:model="subjectTeachers.{{ $cs->subject_id }}" :options="$this->teachers" :placeholder="'—'" />
                    </x-form.field>
                @empty
                    <p class="text-sm text-ink-muted">{{ __('madrasa.subjects.none_for_class') }}
                        <a href="{{ route('madrasa.subjects', ['year' => $d->academic_year_id, 'class' => $d->class_id]) }}" wire:navigate class="font-semibold text-brand-700 underline">{{ __('madrasa.subjects.title') }}</a></p>
                @endforelse
                <div class="flex justify-end"><x-ui.button type="submit" size="sm" loading="saveTeachers">{{ __('common.actions.save') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</div>
