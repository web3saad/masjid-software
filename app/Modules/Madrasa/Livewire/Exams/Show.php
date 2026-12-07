<?php

namespace App\Modules\Madrasa\Livewire\Exams;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Services\ExaminationService;
use App\Modules\Madrasa\Examinations\Services\ResultService;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One examination: marks progress per division and subject, status actions, publishing. */
class Show extends Component
{
    use HasToasts;

    #[Locked]
    public int $examId;

    /** false | publish | unpublish */
    public mixed $dialog = false;

    public string $password = '';

    public string $reason = '';

    public function mount(Examination $exam): void
    {
        abort_unless(auth()->user()->canAny(['exams.manage', 'marks.enter']), 403);
        $this->examId = $exam->id;
    }

    #[Computed]
    public function exam(): Examination
    {
        return Examination::with(['academicYear', 'gradeScale', 'publisher:id,name'])->findOrFail($this->examId);
    }

    /** Divisions × subjects with marks progress; teachers see only what they teach. */
    #[Computed]
    public function grid(): array
    {
        $exam = $this->exam;
        $user = auth()->user();
        $all = $user->can('exams.manage');
        $mine = $all ? null : TeacherSubjectAssignment::query()->where('teacher_id', $user->teacher?->id ?? 0)
            ->get(['division_id', 'subject_id'])->map(fn ($a) => $a->division_id.':'.$a->subject_id)->all();

        $subjects = $exam->examinationSubjects()->with('subject')->get()->groupBy('class_id');
        $divisions = app(ExaminationService::class)->divisions($exam);

        $students = DB::table('student_enrollments')->whereIn('division_id', $divisions->pluck('id'))
            ->where('status', EnrollmentStatus::Active->value)->selectRaw('division_id, COUNT(*) AS n')->groupBy('division_id')->pluck('n', 'division_id');

        $progress = DB::table('marks')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'marks.student_enrollment_id')
            ->whereIn('marks.examination_subject_id', $subjects->flatten()->pluck('id'))
            ->where('student_enrollments.status', EnrollmentStatus::Active->value)
            ->selectRaw("marks.examination_subject_id AS es, student_enrollments.division_id AS division, COUNT(*) AS entered, SUM(marks.status = 'submitted') AS submitted")
            ->groupBy('marks.examination_subject_id', 'student_enrollments.division_id')
            ->get()->keyBy(fn ($r) => $r->es.':'.$r->division);

        $cards = DB::table('report_cards')->join('student_enrollments', 'student_enrollments.id', '=', 'report_cards.student_enrollment_id')
            ->where('report_cards.examination_id', $exam->id)->selectRaw('student_enrollments.division_id AS division, COUNT(*) AS n')
            ->groupBy('student_enrollments.division_id')->pluck('n', 'division');

        $rows = [];

        foreach ($divisions as $d) {
            $cells = [];

            foreach ($subjects->get($d->class_id, collect()) as $es) {
                if ($mine !== null && ! in_array($d->id.':'.$es->subject_id, $mine, true)) {
                    continue;
                }

                $p = $progress->get($es->id.':'.$d->id);
                $total = (int) ($students[$d->id] ?? 0);
                $state = ! $p ? 'none' : ((int) $p->submitted === $total && $total > 0 ? 'submitted' : 'draft');
                $cells[] = ['es' => $es, 'state' => $state, 'entered' => (int) ($p->entered ?? 0), 'total' => $total];
            }

            if ($cells !== []) {
                $rows[] = ['division' => $d, 'cells' => $cells, 'computed' => (int) ($cards[$d->id] ?? 0), 'students' => (int) ($students[$d->id] ?? 0)];
            }
        }

        return $rows;
    }

    public function moveTo(string $to, ExaminationService $service): void
    {
        Gate::authorize('exams.manage');

        try {
            $service->transition($this->exam, ExamStatus::from($to));
            unset($this->exam);
            $this->toast(__('madrasa.exams.status_changed'));
        } catch (BusinessRuleException|\ValueError $e) {
            $this->toast($e instanceof BusinessRuleException ? $e->getMessage() : __('madrasa.exams.errors.transition'), 'danger');
        }
    }

    public function open(string $dialog): void
    {
        Gate::authorize('results.publish');
        $this->reset('password', 'reason');
        $this->resetErrorBag();
        $this->dialog = in_array($dialog, ['publish', 'unpublish'], true) ? $dialog : false;
    }

    public function publish(ResultService $results): void
    {
        $this->confirmPassword();

        try {
            $results->publish($this->exam, auth()->user());
        } catch (BusinessRuleException $e) {
            $this->addError('password', $e->getMessage());

            return;
        }

        $this->done(__('madrasa.results.published'));
    }

    public function unpublish(ResultService $results): void
    {
        $this->confirmPassword();
        $this->validate(['reason' => ['required', 'string', 'max:255']]);
        $results->unpublish($this->exam, $this->reason);
        $this->done(__('madrasa.results.unpublished'));
    }

    private function confirmPassword(): void
    {
        Gate::authorize('results.publish');
        $this->resetErrorBag();

        if (! Hash::check($this->password, auth()->user()->password)) {
            throw ValidationException::withMessages(['password' => __('auth.password')]);
        }
    }

    private function done(string $message): void
    {
        $this->dialog = false;
        $this->reset('password', 'reason');
        unset($this->exam, $this->grid);
        $this->toast($message);
    }

    public function render(ExaminationService $service)
    {
        return view('madrasa.exams.show', ['next' => $service->nextStatuses($this->exam)])->title($this->exam->name);
    }
}
