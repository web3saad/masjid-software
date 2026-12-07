<?php

namespace App\Modules\Madrasa\Livewire\Exams;

use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Examinations\Models\Examination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $year = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->canAny(['exams.manage', 'marks.enter']), 403);
        $this->year = $this->year ?: (string) (AcademicYear::current()?->id ?? '');
    }

    public function updatedYear(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function years(): array
    {
        return AcademicYear::query()->orderByDesc('starts_on')->pluck('name', 'id')->all();
    }

    #[Computed]
    public function exams(): LengthAwarePaginator
    {
        return Examination::query()
            ->with('academicYear:id,name')
            ->withCount('examinationSubjects')
            ->when($this->year !== '', fn ($q) => $q->where('academic_year_id', (int) $this->year))
            ->orderByDesc('starts_on')
            ->paginate(20);
    }

    public function render()
    {
        return view('madrasa.exams.index')->title(__('madrasa.exams.title'));
    }
}
