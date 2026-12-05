<div>
    <x-ui.page-header :title="__('dashboard.teacher.greeting', ['name' => auth()->user()->name])"
        :subtitle="now()->translatedFormat('l, d F Y').($year ? ' · '.__('dashboard.madrasa.academic_year', ['year' => $year->name]) : '')" />

    @if (! $teacher)
        <x-ui.card>
            <x-ui.empty-state icon="contact" :title="__('dashboard.teacher.not_linked_title')" :description="__('dashboard.teacher.not_linked_text')" />
        </x-ui.card>
    @elseif (! $year)
        <x-ui.alert tone="warning" :title="__('dashboard.madrasa.no_year_title')">{{ __('dashboard.teacher.no_year_text') }}</x-ui.alert>
    @else
        <div class="space-y-6">
            {{-- Today's classes --}}
            <x-ui.card :title="__('dashboard.teacher.today_classes')" :description="__('dashboard.teacher.today_classes_hint')" :padded="false">
                @if ($divisions->isEmpty())
                    <x-ui.empty-state icon="presentation" :title="__('dashboard.teacher.no_divisions')" :description="__('dashboard.teacher.no_divisions_hint')" />
                @else
                    <div class="grid gap-px bg-line sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($divisions as $division)
                            @php($sheet = $sheets->get($division->id))
                            <div class="bg-surface p-5" wire:key="div-{{ $division->id }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-[15px] font-semibold text-ink">{{ $division->label() }}</p>
                                        <p class="text-xs text-ink-muted">{{ trans_choice('dashboard.teacher.students_count', $division->students_count, ['count' => num($division->students_count)]) }}</p>
                                    </div>
                                    @if ($division->is_class_teacher)
                                        <x-ui.badge tone="accent">{{ __('dashboard.teacher.class_teacher') }}</x-ui.badge>
                                    @endif
                                </div>

                                <div class="mt-4 flex items-center justify-between gap-2 rounded-md bg-surface-warm px-3 py-2">
                                    @if ($sheet)
                                        <span class="flex items-center gap-1.5 text-xs font-medium text-brand-700">
                                            <x-ui.icon name="circle-check" class="size-4" /> {{ __('dashboard.teacher.attendance_marked') }}
                                        </span>
                                        <span class="tabular text-xs text-ink-muted">
                                            {{ __('dashboard.teacher.present_absent', ['present' => num($sheet->present_count), 'absent' => num($sheet->absent_count)]) }}
                                        </span>
                                    @else
                                        <span class="flex items-center gap-1.5 text-xs font-medium text-warning-700">
                                            <x-ui.icon name="clock" class="size-4" /> {{ __('dashboard.teacher.attendance_pending') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <div class="grid gap-6 xl:grid-cols-3">
                {{-- Pending marks --}}
                <x-ui.card :title="__('dashboard.teacher.pending_marks')" :padded="false" class="xl:col-span-2">
                    @if ($pendingMarks === [])
                        <x-ui.empty-state compact icon="file-pen-line" :title="__('dashboard.teacher.no_pending_marks')" />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($pendingMarks as $row)
                                @php($percent = $row['total'] ? (int) round($row['entered'] / $row['total'] * 100) : 0)
                                <li class="px-5 py-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate font-medium text-ink">{{ $row['exam'] }} · {{ $row['subject'] }}</p>
                                        <span class="tabular shrink-0 text-xs text-ink-muted">{{ num($row['entered']) }}/{{ num($row['total']) }}</span>
                                    </div>
                                    <p class="text-xs text-ink-muted">{{ $row['division'] }}</p>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="h-full rounded-full bg-brand-600" style="width: {{ $percent }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                {{-- My subjects --}}
                <x-ui.card :title="__('dashboard.teacher.my_subjects')" :padded="false">
                    @if ($subjects->isEmpty())
                        <x-ui.empty-state compact icon="book-open" :title="__('dashboard.teacher.no_subjects')" />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($subjects as $assignment)
                                <li class="flex items-center justify-between gap-2 px-5 py-2.5">
                                    <span class="font-medium text-ink">{{ $assignment->subject->name }}</span>
                                    <span class="text-xs text-ink-muted">{{ $assignment->division->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                {{-- Low attendance --}}
                <x-ui.card :title="__('dashboard.teacher.low_attendance')" :description="__('dashboard.teacher.low_attendance_hint', ['threshold' => app(\App\Core\Settings\Settings::class)->get('madrasa.low_attendance_threshold')])" :padded="false">
                    @if ($lowAttendance === [])
                        <x-ui.empty-state compact icon="circle-check" :title="__('dashboard.teacher.no_low_attendance')" />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($lowAttendance as $student)
                                <li class="flex items-center justify-between gap-3 px-5 py-2.5">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-ink">{{ $student['name'] }}</p>
                                        <p class="text-xs text-ink-muted">{{ $student['division'] }}</p>
                                    </div>
                                    <x-ui.badge tone="danger">{{ $student['percentage'] }}%</x-ui.badge>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                {{-- Announcements --}}
                <x-ui.card :title="__('dashboard.teacher.announcements')" :padded="false">
                    @if ($announcements->isEmpty())
                        <x-ui.empty-state compact icon="inbox" :title="__('dashboard.teacher.no_announcements')" />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($announcements as $announcement)
                                <li class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        @if ($announcement->is_pinned)<x-ui.badge tone="accent">{{ __('dashboard.teacher.pinned') }}</x-ui.badge>@endif
                                        <p class="truncate font-medium text-ink">{{ $announcement->title }}</p>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-xs text-ink-muted">{{ $announcement->body }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
        </div>
    @endif
</div>
