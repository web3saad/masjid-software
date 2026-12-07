<?php

namespace App\Modules\Madrasa\Livewire\Students;

use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Enums\StudentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Teaching\TeacherScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admins see every student; a teacher sees only the students in their own divisions. */
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $division = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    public function mount(): void
    {
        abort_unless(auth()->user()->canAny(['students.view', 'madrasa.teach']), 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    /** @return list<int>|null */
    private function scope(): ?array
    {
        return TeacherScope::divisionIds(auth()->user(), 'students.view');
    }

    #[Computed]
    public function divisions(): array
    {
        $year = AcademicYear::current();
        $scope = $this->scope();

        return Division::query()->with('madrasaClass')
            ->where('academic_year_id', $year?->id)
            ->when($scope !== null, fn ($q) => $q->whereIn('id', $scope))
            ->get()->sortBy(fn (Division $d) => [$d->madrasaClass->level, $d->name])
            ->mapWithKeys(fn (Division $d) => [$d->id => $d->label()])->all();
    }

    #[Computed]
    public function students(): LengthAwarePaginator
    {
        $term = trim($this->search);
        $scope = $this->scope();
        $yearId = AcademicYear::current()?->id;

        return Student::query()
            ->with(['resident:id,full_name,gender,mobile', 'currentEnrollment.division.madrasaClass'])
            ->when($scope !== null, fn (Builder $q) => $q->whereHas('enrollments', fn ($e) => $e->where('status', 'active')->whereIn('division_id', $scope)))
            ->when($this->division !== '', fn (Builder $q) => $q->whereHas('enrollments', fn ($e) => $e->where('academic_year_id', $yearId)->where('division_id', (int) $this->division)))
            ->when(StudentStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when($term !== '', function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('admission_no', 'like', $like)
                    ->orWhereHas('resident', fn ($r) => $r->where('full_name', 'like', $like)));
            })
            ->orderByDesc('id')
            ->paginate(25);
    }

    public function render()
    {
        return view('madrasa.students.index')->title(__('madrasa.students.title'));
    }
}
