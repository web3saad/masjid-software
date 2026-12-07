<?php

namespace App\Modules\Marriage\Livewire;

use App\Core\Export\CsvExport;
use App\Modules\Marriage\Enums\MarriageStatus;
use App\Modules\Marriage\Models\MarriageApplication;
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
    public string $status = '';

    #[Url(except: '')]
    public string $year = '';

    public function mount(): void
    {
        Gate::authorize('marriage.view');
    }

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'year');
        $this->resetPage();
    }

    private function query(): Builder
    {
        $term = trim($this->search);

        return MarriageApplication::query()
            ->with(['groom', 'bride'])
            ->when($term !== '', function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn ($w) => $w->where('application_no', 'like', $like)
                    ->orWhere('record_no', 'like', $like)
                    ->orWhereHas('parties', fn ($p) => $p->where('full_name', 'like', $like)->orWhere('mobile', 'like', $like)));
            })
            ->when($this->status === 'open', fn ($q) => $q->awaitingDecision())
            ->when(MarriageStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when(ctype_digit($this->year), fn ($q) => $q->whereYear('nikah_date', (int) $this->year));
    }

    #[Computed]
    public function marriages(): LengthAwarePaginator
    {
        return $this->query()->latest('id')->paginate(25);
    }

    #[Computed]
    public function counts(): array
    {
        return [
            'open' => MarriageApplication::query()->awaitingDecision()->count(),
            'approved' => MarriageApplication::query()->where('status', MarriageStatus::Approved)->count(),
            'completed_year' => MarriageApplication::query()->where('status', MarriageStatus::Completed)->whereYear('nikah_date', now()->year)->count(),
        ];
    }

    public function export()
    {
        Gate::authorize('marriage.view');

        $rows = $this->query()->orderBy('id')->lazy(500)->map(fn (MarriageApplication $m) => [
            $m->application_no, $m->record_no, $m->status->label(), $m->nikah_date?->toDateString(), $m->venue,
            $m->groom?->full_name, $m->groom?->father_name, $m->groom?->mahallu_name,
            $m->bride?->full_name, $m->bride?->father_name, $m->bride?->mahallu_name,
            $m->mahr_amount, $m->officiant_name,
        ]);

        return CsvExport::download('marriage-register', [
            __('marriages.fields.application_no'), __('marriages.fields.record_no'), __('common.labels.status'), __('marriages.fields.nikah_date'),
            __('marriages.fields.venue'), __('marriages.groom'), __('marriages.fields.father_name'), __('marriages.fields.mahallu_name'),
            __('marriages.bride'), __('marriages.fields.father_name'), __('marriages.fields.mahallu_name'),
            __('marriages.fields.mahr_amount'), __('marriages.fields.officiant_name'),
        ], $rows);
    }

    public function render()
    {
        return view('marriage.index')->title(__('marriages.title'));
    }
}
