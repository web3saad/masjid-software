<?php

namespace App\Modules\Registry\Livewire\Births;

use App\Core\Export\CsvExport;
use App\Modules\Registry\Models\BirthRecord;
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

    #[Url(except: '')]
    public string $year = '';

    public function mount(): void
    {
        Gate::authorize('registry.view');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    private function query(): Builder
    {
        $term = trim($this->search);

        return BirthRecord::query()
            ->with(['child:id,code,full_name,gender,date_of_birth', 'household:id,code', 'father:id,full_name', 'mother:id,full_name'])
            ->when($term !== '', function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn ($w) => $w->where('registration_no', 'like', $like)
                    ->orWhereHas('child', fn ($c) => $c->where('full_name', 'like', $like))
                    ->orWhereHas('household', fn ($h) => $h->where('code', 'like', $like)));
            })
            ->when(ctype_digit($this->year), fn ($q) => $q->whereHas('child', fn ($c) => $c->whereYear('date_of_birth', (int) $this->year)));
    }

    #[Computed]
    public function records(): LengthAwarePaginator
    {
        return $this->query()->latest('id')->paginate(25);
    }

    public function export()
    {
        Gate::authorize('registry.view');

        $rows = $this->query()->orderBy('id')->lazy(500)->map(fn (BirthRecord $b) => [
            $b->registration_no, $b->child?->full_name, $b->child?->gender?->label(), $b->child?->date_of_birth?->toDateString(),
            $b->time_of_birth, $b->place_of_birth, $b->father?->full_name, $b->mother?->full_name, $b->household?->code, $b->registered_on->toDateString(),
        ]);

        return CsvExport::download('birth-register', [
            __('registry.fields.registration_no'), __('registry.births.child'), __('residents.fields.gender'), __('residents.fields.date_of_birth'),
            __('registry.fields.time_of_birth'), __('registry.fields.place_of_birth'), __('registry.fields.father'), __('registry.fields.mother'),
            __('residents.fields.household'), __('registry.fields.registered_on'),
        ], $rows);
    }

    public function render()
    {
        return view('registry.births.index')->title(__('registry.births.title'));
    }
}
