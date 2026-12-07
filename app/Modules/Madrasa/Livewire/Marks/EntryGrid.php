<?php

namespace App\Modules\Madrasa\Livewire\Marks;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Examinations\Services\MarksService;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Marks for one subject of one division. Drafts can be saved; submitting locks the sheet. */
class EntryGrid extends Component
{
    use HasToasts;

    #[Locked]
    public int $esId;

    #[Locked]
    public int $divisionId;

    /** enrollment id => ['marks' => .., 'absent' => bool, 'remarks' => ..] */
    public array $rows = [];

    public mixed $unlocking = false;

    public string $reason = '';

    public function mount(Examination $exam, Division $division, int $subject, MarksService $service): void
    {
        abort_unless(auth()->user()->canAny(['exams.manage', 'marks.enter']), 403);
        $es = ExaminationSubject::query()->where('examination_id', $exam->id)->where('class_id', $division->class_id)->where('subject_id', $subject)->firstOrFail();
        abort_unless($service->mayEnter(auth()->user(), $es, $division), 403);

        $this->esId = $es->id;
        $this->divisionId = $division->id;
        $this->load();
    }

    #[Computed]
    public function es(): ExaminationSubject
    {
        return ExaminationSubject::with(['examination.gradeScale.bands', 'subject'])->findOrFail($this->esId);
    }

    #[Computed]
    public function division(): Division
    {
        return Division::with('madrasaClass')->findOrFail($this->divisionId);
    }

    #[Computed]
    public function enrollments(): Collection
    {
        return $this->division->enrollments()->where('status', EnrollmentStatus::Active)
            ->with('student.resident:id,full_name')->orderBy('roll_number')->get();
    }

    #[Computed]
    public function state(): string
    {
        return app(MarksService::class)->status($this->es, $this->division);
    }

    private function load(): void
    {
        $marks = Mark::query()->where('examination_subject_id', $this->esId)
            ->whereIn('student_enrollment_id', $this->enrollments->pluck('id'))->get()->keyBy('student_enrollment_id');

        $this->rows = [];

        foreach ($this->enrollments as $e) {
            $m = $marks->get($e->id);
            $this->rows[$e->id] = [
                'marks' => $m?->marks_obtained !== null ? MarksService::fmt((string) $m->marks_obtained) : '',
                'absent' => (bool) $m?->is_absent,
                'remarks' => (string) $m?->remarks,
            ];
        }
    }

    public function save(MarksService $service, bool $submit = false): void
    {
        try {
            $service->save(auth()->user(), $this->es, $this->division, $this->rows, $submit);
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return;
        }

        unset($this->state);
        $this->load();
        $this->toast($submit ? __('madrasa.marks.submitted') : __('madrasa.marks.saved'));
    }

    public function submit(MarksService $service): void
    {
        $this->save($service, true);
    }

    public function unlock(MarksService $service): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $service->unlock(auth()->user(), $this->es, $this->division, $this->reason);
        } catch (BusinessRuleException $e) {
            $this->addError('reason', $e->getMessage());

            return;
        }

        $this->unlocking = false;
        $this->reason = '';
        unset($this->state);
        $this->toast(__('madrasa.marks.unlocked'));
    }

    public function render()
    {
        $open = $this->es->examination->status === ExamStatus::MarksEntry && $this->state !== 'submitted';

        return view('madrasa.marks.entry', ['open' => $open])
            ->title($this->es->subject->name.' · '.$this->division->label());
    }
}
