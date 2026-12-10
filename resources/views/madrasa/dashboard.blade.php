<div>
    <x-ui.page-header :title="__('dashboard.madrasa.title')"
        :subtitle="$year ? __('dashboard.madrasa.academic_year', ['year' => $year->name]) : null" />

    @unless ($year)
        <x-ui.alert tone="warning" :title="__('dashboard.madrasa.no_year_title')" class="mb-6">
            {{ __('dashboard.madrasa.no_year_text') }}
        </x-ui.alert>
    @endunless

    <div class="space-y-6">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <x-ui.stat :label="__('dashboard.madrasa.students')" :value="num($stats['students'])" :hint="__('dashboard.madrasa.enrolled_this_year', ['count' => num($stats['enrolled'])])" icon="graduation-cap" tinted tone="brand" />
            <x-ui.stat :label="__('dashboard.madrasa.teachers')" :value="num($stats['teachers'])" :hint="__('dashboard.madrasa.active')" icon="contact" tinted tone="gold" />
            <x-ui.stat :label="__('dashboard.madrasa.classes')" :value="num($stats['classes'])" :hint="__('dashboard.madrasa.divisions_count', ['count' => num($stats['divisions'])])" icon="school" tinted tone="info" />
            <x-ui.stat :label="__('dashboard.madrasa.present_today')" :value="num($stats['present'])" :hint="__('dashboard.madrasa.late_included', ['count' => num($stats['late'])])" icon="user-check" tinted tone="brand" />
            <x-ui.stat :label="__('dashboard.madrasa.absent_today')" :value="num($stats['absent'])" :hint="__('dashboard.madrasa.on_leave', ['count' => num($stats['leave'])])" icon="user-x" tinted tone="danger" />
            <x-ui.stat :label="__('dashboard.madrasa.attendance_today')" :value="$stats['percentage'] === null ? '—' : $stats['percentage'].'%'"
                :hint="__('dashboard.madrasa.divisions_marked', ['marked' => num($stats['divisions_marked_today']), 'total' => num($stats['divisions'])])" icon="clipboard-check" tinted tone="warning" />
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-ui.card :title="__('dashboard.madrasa.class_distribution')">
                @if ($distributionChart['labels'] === [])
                    <x-ui.empty-state icon="school" :title="__('dashboard.madrasa.no_enrollments')" :description="__('dashboard.madrasa.no_enrollments_hint')" />
                @else
                    <x-chart :config="$distributionChart" :label="__('dashboard.madrasa.class_distribution')" />
                @endif
            </x-ui.card>

            <x-ui.card :title="__('dashboard.madrasa.attendance_trend')">
                @if (! $hasTrend)
                    <x-ui.empty-state icon="clipboard-check" :title="__('dashboard.madrasa.no_attendance')" :description="__('dashboard.madrasa.no_attendance_hint')" />
                @else
                    <x-chart :config="$trendChart" :label="__('dashboard.madrasa.attendance_trend')" />
                @endif
            </x-ui.card>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <x-ui.card :title="__('dashboard.madrasa.not_marked_today')" :padded="false">
                @if ($notMarked->isEmpty())
                    <x-ui.empty-state compact icon="circle-check" :title="$year ? __('dashboard.madrasa.all_marked') : __('dashboard.madrasa.no_divisions')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($notMarked as $division)
                            <li class="flex items-center justify-between px-5 py-2.5">
                                <span class="font-medium text-ink">{{ $division->label() }}</span>
                                <x-ui.badge tone="warning">{{ __('dashboard.madrasa.pending') }}</x-ui.badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('dashboard.madrasa.upcoming_exams')" :padded="false">
                @if ($upcomingExams->isEmpty())
                    <x-ui.empty-state compact icon="file-pen-line" :title="__('dashboard.madrasa.no_upcoming_exams')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($upcomingExams as $exam)
                            <li class="px-5 py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate font-medium text-ink">{{ $exam->name }}</p>
                                    <x-ui.badge :enum="$exam->status" />
                                </div>
                                <p class="mt-0.5 text-xs text-ink-muted">{{ $exam->type->label() }} · {{ $exam->starts_on->translatedFormat('d M') }} – {{ $exam->ends_on->translatedFormat('d M Y') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('dashboard.madrasa.recent_results')" :padded="false">
                @if ($recentResults->isEmpty())
                    <x-ui.empty-state compact icon="award" :title="__('dashboard.madrasa.no_results')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($recentResults as $exam)
                            <li class="px-5 py-3">
                                <p class="truncate font-medium text-ink">{{ $exam->name }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted">
                                    {{ __('dashboard.madrasa.pass_rate', [
                                        'passed' => num($exam->passed_count),
                                        'total' => num($exam->report_cards_count),
                                        'percent' => $exam->report_cards_count ? round($exam->passed_count / $exam->report_cards_count * 100) : 0,
                                    ]) }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        <x-ui.card :title="__('dashboard.jamaat.recent_activity')" :padded="false">
            @if ($activity->isEmpty())
                <x-ui.empty-state compact icon="scroll-text" :title="__('dashboard.jamaat.no_activity')" />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($activity as $log)
                        <li class="flex items-start gap-3 px-5 py-3">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-gold-500" aria-hidden="true"></span>
                            <p class="flex-1 text-ink">
                                <span class="font-medium">{{ $log->user?->name ?? __('audit.system') }}</span>
                                {{ __('audit.events.'.$log->event) }}
                                <span class="text-ink-muted">{{ __('audit.subjects.'.$log->auditable_type) }} #{{ $log->auditable_id }}</span>
                            </p>
                            <span class="shrink-0 text-xs text-ink-subtle">{{ $log->created_at->diffForHumans() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</div>
