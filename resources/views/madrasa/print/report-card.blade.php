@php($fmt = [\App\Modules\Madrasa\Examinations\Services\MarksService::class, 'fmt'])
@php($e = $card->enrollment)
@php($r = $e->student->resident)
<x-layouts.print :title="__('madrasa.results.report_card')">
    <x-slot:meta>
        <p class="font-semibold text-ink">{{ $exam->name }}</p>
        <p>{{ $exam->academicYear->name }}</p>
    </x-slot:meta>

    @unless ($card->published_at)
        <p class="no-print mb-4 rounded border border-warning-700 bg-warning-50 p-2 text-center text-xs font-semibold text-warning-700">{{ __('madrasa.results.draft_card') }}</p>
    @endunless

    <table class="doc-table mb-5 text-sm">
        <tr>
            <th class="w-1/5">{{ __('residents.fields.full_name') }}</th><td class="font-semibold">{{ $r->full_name }}</td>
            <th class="w-1/5">{{ __('madrasa.students.code') }}</th><td class="font-mono">{{ $e->student->code }}</td>
        </tr>
        <tr>
            <th>{{ __('madrasa.classes.division') }}</th><td>{{ $e->division->label() }}</td>
            <th>{{ __('madrasa.students.roll') }}</th><td>{{ $e->roll_number }}</td>
        </tr>
        <tr>
            <th>{{ __('residents.fields.father_name') }}</th><td>{{ $r->father_name ?: '—' }}</td>
            <th>{{ __('residents.fields.date_of_birth') }}</th><td>{{ $r->date_of_birth?->format('d/m/Y') ?? '—' }}</td>
        </tr>
    </table>

    <table class="doc-table mb-5 text-sm">
        <thead>
            <tr>
                <th>{{ __('madrasa.subjects.subject') }}</th>
                <th class="text-right">{{ __('madrasa.subjects.max_marks') }}</th>
                <th class="text-right">{{ __('madrasa.subjects.pass_marks') }}</th>
                <th class="text-right">{{ __('madrasa.marks.marks') }}</th>
                <th class="text-center">{{ __('madrasa.grades.grade') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($subjects as $es)
                @php($m = $marks->get($es->id))
                <tr>
                    <td>{{ $es->subject->name }}</td>
                    <td class="text-right">{{ $fmt($es->max_marks) }}</td>
                    <td class="text-right">{{ $fmt($es->pass_marks) }}</td>
                    <td class="text-right font-semibold">{{ $m ? ($m->is_absent ? __('madrasa.marks.absent') : $fmt($m->marks_obtained)) : '—' }}</td>
                    <td class="text-center">{{ $m?->grade ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-semibold">
                <td>{{ __('madrasa.results.total') }}</td>
                <td class="text-right">{{ $fmt($card->total_max) }}</td>
                <td></td>
                <td class="text-right">{{ $fmt($card->total_obtained) }}</td>
                <td class="text-center">{{ $card->grade ?? '—' }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="doc-table mb-5 text-sm">
        <tr>
            <th class="w-1/5">{{ __('madrasa.results.percentage') }}</th><td>{{ $card->percentage }}%</td>
            <th class="w-1/5">{{ __('madrasa.results.result') }}</th><td class="font-semibold">{{ $card->result->label() }}</td>
        </tr>
        <tr>
            <th>{{ __('madrasa.results.rank') }}</th><td>{{ $card->rank ?? '—' }}</td>
            <th>{{ __('madrasa.attendance.title') }}</th>
            <td>{{ ($attendance->total ?? 0) ? __('madrasa.results.attendance_line', ['attended' => (int) $attendance->attended, 'total' => (int) $attendance->total]) : '—' }}</td>
        </tr>
        @if ($card->teacher_remarks)
            <tr><th>{{ __('madrasa.results.teacher_remarks') }}</th><td colspan="3">{{ $card->teacher_remarks }}</td></tr>
        @endif
        @if ($card->principal_remarks)
            <tr><th>{{ __('madrasa.results.principal_remarks') }}</th><td colspan="3">{{ $card->principal_remarks }}</td></tr>
        @endif
    </table>

    <div class="mt-16 grid grid-cols-3 gap-10 text-center text-xs text-ink-muted">
        <div class="border-t border-ink pt-1">{{ __('madrasa.teachers.class_teacher') }}</div>
        <div class="border-t border-ink pt-1">{{ __('madrasa.results.principal') }}</div>
        <div class="border-t border-ink pt-1">{{ __('madrasa.students.guardian') }}</div>
    </div>
</x-layouts.print>
