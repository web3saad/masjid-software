<?php

namespace App\Modules\Community\Livewire\Residents;

use App\Core\Export\CsvExport;
use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Resident;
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

    private const SORTABLE = ['full_name', 'code', 'date_of_birth', 'registration_date'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $area = '';

    #[Url(except: '')]
    public string $gender = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    #[Url(except: '')]
    public string $member = '';

    #[Url(except: '')]
    public string $ageMin = '';

    #[Url(except: '')]
    public string $ageMax = '';

    #[Url(except: 'full_name')]
    public string $sortBy = 'full_name';

    #[Url(except: 'asc')]
    public string $sortDirection = 'asc';

    public function mount(): void
    {
        Gate::authorize('residents.view');
    }

    public function updated(string $property): void
    {
        if (! in_array($property, ['sortBy', 'sortDirection'], true)) {
            $this->resetPage();
        }
    }

    public function sort(string $field): void
    {
        if (in_array($field, self::SORTABLE, true)) {
            $this->sortDirection = $this->sortBy === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
            $this->sortBy = $field;
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'area', 'gender', 'status', 'member', 'ageMin', 'ageMax');
        $this->resetPage();
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->orderBy('sort_order')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->name])->all();
    }

    private function query(): Builder
    {
        $term = trim($this->search);

        return Resident::query()
            ->with('household:id,code,area_id')
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $query->where(fn ($q) => $q->where('full_name', 'like', $like)
                    ->orWhere('full_name_local', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhere('father_name', 'like', $like));
            })
            ->when($this->area !== '', fn ($q) => $q->whereHas('household', fn ($h) => $h->where('area_id', (int) $this->area)))
            ->when(Gender::tryFrom($this->gender), fn ($q, $g) => $q->where('gender', $g))
            ->when(ResidentStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when($this->member === 'yes', fn ($q) => $q->where('is_member', true))
            ->when($this->member === 'no', fn ($q) => $q->where('is_member', false))
            ->when(is_numeric($this->ageMin), fn ($q) => $q->whereDate('date_of_birth', '<=', now()->subYears((int) $this->ageMin)))
            ->when(is_numeric($this->ageMax), fn ($q) => $q->whereDate('date_of_birth', '>', now()->subYears((int) $this->ageMax + 1)));
    }

    #[Computed]
    public function residents(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, self::SORTABLE, true) ? $this->sortBy : 'full_name';

        return $this->query()->orderBy($sortBy, $this->sortDirection === 'desc' ? 'desc' : 'asc')->orderBy('id')->paginate(25);
    }

    public function export()
    {
        Gate::authorize('residents.view');

        $rows = $this->query()->orderBy('full_name')->lazy(500)->map(fn (Resident $r) => [
            $r->code, $r->full_name, $r->full_name_local, $r->household?->code, $r->relation_to_head, $r->gender,
            $r->date_of_birth, $r->age(), $r->father_name, $r->mother_name, $r->marital_status, $r->mobile,
            $r->occupation, $r->education, $r->is_member ? __('common.labels.yes') : __('common.labels.no'), $r->status, $r->registration_date,
        ]);

        return CsvExport::download('residents', [
            __('residents.fields.code'), __('residents.fields.full_name'), __('residents.fields.full_name_local'), __('residents.fields.household'),
            __('residents.fields.relation_to_head'), __('residents.fields.gender'), __('residents.fields.date_of_birth'), __('residents.fields.age'),
            __('residents.fields.father_name'), __('residents.fields.mother_name'), __('residents.fields.marital_status'), __('residents.fields.mobile'),
            __('residents.fields.occupation'), __('residents.fields.education'), __('residents.fields.is_member'), __('common.labels.status'),
            __('residents.fields.registration_date'),
        ], $rows);
    }

    public function render()
    {
        return view('community.residents.index')->title(__('residents.title'));
    }
}
