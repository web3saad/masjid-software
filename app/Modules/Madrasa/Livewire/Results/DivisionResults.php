<?php

namespace App\Modules\Madrasa\Livewire\Results;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Examinations\Models\ReportCard;
use App\Modules\Madrasa\Examinations\Services\ResultService;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Teaching\TeacherScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Class mark sheet with totals, grades and ranks; remarks are edited inline before publishing. */
class DivisionResults extends Component
{
    use HasToasts;

    #[Locked]
    public int $examId;

    #[Locked]
    public int $divisionId;

    /** report card id => remark */
    public array $teacherRemarks = [];

    public array $principalRemarks = [];

    public function mount(Examination $exam, Division $division): void
    {
        Gate::authorize('madrasa.reports');
        abort_unless($division->academic_year_id === $exam->academic_year_id, 404);
        abort_unless(TeacherScope::allowsDivision(auth()->user(), 'exams.manage', $division->id), 403);

        $this->examId = $exam->id;
        $this->divisionId = $division->id;
        $this->loadRemarks();
    }

    #[Computed]
    public function exam(): Examination
    {
        return Examination::findOrFail($this->examId);
    }

    #[Computed]
    public function division(): Division
    {
        return Division::with('madrasaClass')->findOrFail($this->divisionId);
    }

    #[Computed]
    public function subjects(): Collection
    {
        return $this->exam->examinationSubjects()->with('subject')->where('class_id', $this->division->class_id)->get()
            ->sortBy('subject.sort_order')->values();
    }

    #[Computed]
    public function enrollments(): Collection
    {
        return $this->division->enrollments()->where('status', EnrollmentStatus::Active)
            ->with('student.resident:id,full_name')->orderBy('roll_number')->get();
    }

    /** enrollment id => examination_subject id => Mark */
    #[Computed]
    public function marks(): Collection
    {
        return Mark::query()->whereIn('examination_subject_id', $this->subjects->pluck('id'))
            ->whereIn('student_enrollment_id', $this->enrollments->pluck('id'))->get()
            ->groupBy('student_enrollment_id')->map(fn ($g) => $g->keyBy('examination_subject_id'));
    }

    #[Computed]
    public function cards(): Collection
    {
        return ReportCard::query()->where('examination_id', $this->examId)
            ->whereIn('student_enrollment_id', $this->enrollments->pluck('id'))->get()->keyBy('student_enrollment_id');
    }

    private function loadRemarks(): void
    {
        $this->teacherRemarks = $this->cards->mapWithKeys(fn ($c) => [$c->id => (string) $c->teacher_remarks])->all();
        $this->principalRemarks = $this->cards->mapWithKeys(fn ($c) => [$c->id => (string) $c->principal_remarks])->all();
    }

    private function editable(): bool
    {
        return $this->exam->status === ExamStatus::Review;
    }

    public function compute(ResultService $service): void
    {
        Gate::authorize('exams.manage');

        try {
            $n = $service->compute($this->exam, $this->division);
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return;
        }

        unset($this->cards);
        $this->loadRemarks();
        $this->toast(__('madrasa.results.computed', ['count' => $n]));
    }

    public function saveRemarks(): void
    {
        Gate::authorize('madrasa.reports');
        abort_unless($this->editable(), 403);
        $this->validate(['teacherRemarks.*' => ['nullable', 'string', 'max:500'], 'principalRemarks.*' => ['nullable', 'string', 'max:500']]);
        $principal = auth()->user()->can('results.principal_remarks');

        foreach ($this->cards as $card) {
            $data = ['teacher_remarks' => trim($this->teacherRemarks[$card->id] ?? '') ?: null];

            if ($principal) {
                $data['principal_remarks'] = trim($this->principalRemarks[$card->id] ?? '') ?: null;
            }

            $card->update($data);
        }

        unset($this->cards);
        $this->toast(__('madrasa.results.remarks_saved'));
    }

    public function render()
    {
        return view('madrasa.results.division', ['editable' => $this->editable()])
            ->title(__('madrasa.results.title').' · '.$this->division->label());
    }
}
