<?php

namespace App\Modules\Registry\Livewire\Deaths;

use App\Core\Export\CsvExport;
use App\Modules\Registry\Models\DeathRecord;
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

        return DeathRecord::query()
            ->with(['resident:id,code,full_name,gender,date_of_birth,household_id', 'resident.household:id,code'])
            ->when($term !== '', function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn ($w) => $w->where('registration_no', 'like', $like)
                    ->orWhereHas('resident', fn ($r) => $r->where('full_name', 'like', $like)->orWhere('code', 'like', $like)));
            })
            ->when(ctype_digit($this->year), fn ($q) => $q->whereYear('date_of_death', (int) $this->year));
    }

    #[Computed]
    public function records(): LengthAwarePaginator
    {
        return $this->query()->latest('date_of_death')->latest('id')->paginate(25);
    }

    public function export()
    {
        Gate::authorize('registry.view');

        $rows = $this->query()->orderBy('date_of_death')->lazy(500)->map(fn (DeathRecord $d) => [
            $d->registration_no, $d->resident?->full_name, $d->resident?->code, $d->resident?->household?->code,
            $d->date_of_death->toDateString(), $d->place_of_death, $d->burial_date?->toDateString(), $d->burial_place, $d->grave_reference,
            $d->informant_name, $d->registered_on->toDateString(),
        ]);

        return CsvExport::download('death-register', [
            __('registry.fields.registration_no'), __('registry.deaths.deceased'), __('residents.fields.code'), __('residents.fields.household'),
            __('registry.fields.date_of_death'), __('registry.fields.place_of_death'), __('registry.fields.burial_date'), __('registry.fields.burial_place'),
            __('registry.fields.grave_reference'), __('registry.fields.informant_name'), __('registry.fields.registered_on'),
        ], $rows);
    }

    public function render()
    {
        return view('registry.deaths.index')->title(__('registry.deaths.title'));
    }
}
