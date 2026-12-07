<?php

namespace App\Modules\Madrasa\Livewire\Students;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use App\Modules\Madrasa\Students\Services\StudentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Year-end promotion: pick a division of the old year and the new year, then decide
 * for each student — promote, retain, graduate or withdraw.
 */
class Promotions extends Component
{
    use HasToasts;

    #[Url(except: '')]
    public string $fromDivision = '';

    #[Url(except: '')]
    public string $toYear = '';

    /** enrollment_id => ['action' => .., 'target' => division id] */
    public array $rows = [];

    public function mount(): void
    {
        Gate::authorize('students.manage');
        $this->toYear = $this->toYear ?: (string) (AcademicYear::query()->where('is_current', false)->where('status', '!=', 'closed')->orderByDesc('starts_on')->value('id') ?? '');
        $this->buildRows();
    }

    #[Computed]
    public function fromDivisions(): array
    {
        return Division::query()->with(['madrasaClass', 'academicYear'])
            ->whereHas('academicYear', fn ($q) => $q->where('status', '!=', 'closed'))
            ->whereHas('enrollments', fn ($q) => $q->where('status', EnrollmentStatus::Active))
            ->get()->sortBy(fn (Division $d) => [$d->academicYear->starts_on, $d->madrasaClass->level, $d->name])
            ->mapWithKeys(fn (Division $d) => [$d->id => $d->academicYear->name.' · '.$d->label()])->all();
    }

    #[Computed]
    public function years(): array
    {
        return AcademicYear::query()->where('status', '!=', 'closed')->orderByDesc('starts_on')->pluck('name', 'id')->all();
    }

    #[Computed]
    public function targets(): array
    {
        return Division::query()->with('madrasaClass')->where('academic_year_id', (int) $this->toYear)->get()
            ->sortBy(fn (Division $d) => [$d->madrasaClass->level, $d->name])
            ->mapWithKeys(fn (Division $d) => [$d->id => $d->label()])->all();
    }

    #[Computed]
    public function enrollments(): Collection
    {
        return StudentEnrollment::query()->with('student.resident:id,full_name')
            ->where('division_id', (int) $this->fromDivision)->where('status', EnrollmentStatus::Active)
            ->orderBy('roll_number')->get();
    }

    public function updatedFromDivision(): void
    {
        $this->buildRows();
    }

    public function updatedToYear(): void
    {
        unset($this->targets);
        $this->buildRows();
    }

    /** Defaults: promote everyone into the same-named division of the next class level. */
    private function buildRows(): void
    {
        unset($this->enrollments);
        $this->rows = [];
        $from = $this->fromDivision !== '' ? Division::with('madrasaClass')->find((int) $this->fromDivision) : null;

        if (! $from) {
            return;
        }

        $default = Division::query()->where('academic_year_id', (int) $this->toYear)
            ->whereHas('madrasaClass', fn ($q) => $q->where('level', '>', $from->madrasaClass->level))
            ->join('classes', 'classes.id', '=', 'divisions.class_id')
            ->orderBy('classes.level')->orderByRaw('divisions.name = ? desc', [$from->name])
            ->value('divisions.id');

        foreach ($this->enrollments as $e) {
            $this->rows[$e->id] = ['action' => $default ? 'promote' : 'graduate', 'target' => $default ? (string) $default : ''];
        }
    }

    public function apply(StudentService $service): void
    {
        Gate::authorize('students.manage');
        $this->validate([
            'rows.*.action' => ['required', 'in:'.implode(',', StudentService::PROMOTION_ACTIONS)],
            'rows.*.target' => ['nullable', 'integer'],
        ]);

        $done = 0;
        $errors = [];

        foreach ($this->enrollments as $e) {
            $row = $this->rows[$e->id] ?? null;

            if (! $row) {
                continue;
            }

            $needsTarget = in_array($row['action'], ['promote', 'retain'], true);
            $target = $needsTarget && $row['target'] !== '' && array_key_exists((int) $row['target'], $this->targets)
                ? Division::find((int) $row['target']) : null;

            if ($needsTarget && ! $target) {
                $errors[] = $e->student->resident->full_name.': '.__('madrasa.students.errors.target_year');

                continue;
            }

            try {
                $service->promote($e, $row['action'], $target);
                $done++;
            } catch (BusinessRuleException $ex) {
                $errors[] = $e->student->resident->full_name.': '.$ex->getMessage();
            }
        }

        $this->buildRows();
        unset($this->fromDivisions);
        $this->toast(__('madrasa.promotions.done', ['count' => $done]), $errors ? 'warning' : 'success');

        foreach (array_slice($errors, 0, 5) as $msg) {
            $this->toast($msg, 'danger');
        }
    }

    public function render()
    {
        return view('madrasa.students.promotions')->title(__('madrasa.promotions.title'));
    }
}
