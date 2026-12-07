<div>
    <x-ui.page-header :title="__('nav.madrasa.my_classes')" :subtitle="$year?->name" />

    @if (! $teacher)
        <x-ui.card><x-ui.empty-state icon="contact" :title="__('madrasa.teaching.no_profile')" /></x-ui.card>
    @elseif ($divisions->isEmpty())
        <x-ui.card><x-ui.empty-state icon="school" :title="__('madrasa.teachers.no_assignments')" /></x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($divisions as $d)
                <x-ui.card wire:key="mc-{{ $d->id }}">
                    <div class="mb-3 flex items-start justify-between gap-2">
                        <div>
                            <p class="text-base font-semibold text-ink">{{ $d->label() }}</p>
                            <p class="text-xs text-ink-muted">{{ $d->students_count }} {{ __('madrasa.classes.students_short') }}
                                @if ($d->is_class_teacher) · {{ __('madrasa.teachers.class_teacher') }}@endif</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @can('attendance.mark')
                            <x-ui.button size="sm" icon="clipboard-check" :href="route('madrasa.attendance.sheet', ['division' => $d, 'date' => now()->toDateString()])" wire:navigate>{{ __('madrasa.teaching.take_attendance') }}</x-ui.button>
                        @endcan
                        <x-ui.button size="sm" variant="secondary" icon="graduation-cap" :href="route('madrasa.students.index', ['division' => $d->id])" wire:navigate>{{ __('madrasa.students.title') }}</x-ui.button>
                    </div>
                    @php($mine = $subjects->get($d->id, collect()))
                    @if ($mine->isNotEmpty())
                        <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-ink-subtle">{{ __('madrasa.subjects.title') }}</p>
                        <ul class="mt-1 space-y-1 text-sm">
                            @foreach ($mine as $a)
                                <li class="flex flex-wrap items-center justify-between gap-2">
                                    <span>{{ $a->subject->name }}</span>
                                    @can('marks.enter')
                                        <span class="flex flex-wrap gap-2">
                                            @foreach ($exams as $x)
                                                <a href="{{ route('madrasa.marks.entry', ['exam' => $x, 'division' => $d, 'subject' => $a->subject_id]) }}" wire:navigate class="text-xs font-semibold text-brand-700 hover:underline">{{ __('madrasa.teaching.enter_marks', ['exam' => $x->name]) }}</a>
                                            @endforeach
                                        </span>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
