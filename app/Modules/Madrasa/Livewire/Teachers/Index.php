<?php

namespace App\Modules\Madrasa\Livewire\Teachers;

use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Teachers\Enums\TeacherStatus;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    public function mount(TeacherService $teachers): void
    {
        Gate::authorize('teachers.manage');
        $teachers->syncFromUsers();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function teachers(): LengthAwarePaginator
    {
        $term = trim($this->search);
        $yearId = AcademicYear::current()?->id;

        return Teacher::query()
            ->with(['user:id,username,is_active'])
            ->withCount([
                'classAssignments as classes_count' => fn ($q) => $q->whereHas('division', fn ($d) => $d->where('academic_year_id', $yearId)),
                'subjectAssignments as subjects_count' => fn ($q) => $q->whereHas('division', fn ($d) => $d->where('academic_year_id', $yearId)),
            ])
            ->when($term !== '', function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('full_name', 'like', $like)->orWhere('mobile', 'like', $like));
            })
            ->when(TeacherStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->orderBy('code')
            ->paginate(25);
    }

    public function render()
    {
        return view('madrasa.teachers.index')->title(__('madrasa.teachers.title'));
    }
}
