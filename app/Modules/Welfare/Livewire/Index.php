<?php

namespace App\Modules\Welfare\Livewire;

use App\Core\Export\CsvExport;
use App\Modules\Welfare\Enums\WelfareCategory;
use App\Modules\Welfare\Enums\WelfareStatus;
use App\Modules\Welfare\Models\WelfareRequest;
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
    public string $category = '';

    public function mount(): void
    {
        Gate::authorize('welfare.view');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'category');
        $this->resetPage();
    }

    private function query(): Builder
    {
        $term = trim($this->search);

        return WelfareRequest::query()
            ->with(['applicant:id,full_name,code', 'household:id,code'])
            ->withSum(['payments as paid_amount' => fn ($q) => $q->whereHas('transaction', fn ($t) => $t->where('status', 'posted'))], 'amount')
            // Confidential requests are invisible without welfare.confidential.
            ->when(! auth()->user()->can('welfare.confidential'), fn ($q) => $q->where('is_confidential', false))
            ->when($term !== '', function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn ($w) => $w->where('request_no', 'like', $like)
                    ->orWhereHas('applicant', fn ($a) => $a->where('full_name', 'like', $like)->orWhere('code', 'like', $like))
                    ->orWhereHas('household', fn ($h) => $h->where('code', 'like', $like)));
            })
            ->when($this->status === 'open', fn ($q) => $q->awaitingDecision())
            ->when(WelfareStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when(WelfareCategory::tryFrom($this->category), fn ($q, $c) => $q->where('category', $c));
    }

    #[Computed]
    public function requests(): LengthAwarePaginator
    {
        return $this->query()->latest('id')->paginate(25);
    }

    public function export()
    {
        Gate::authorize('welfare.view');

        $rows = $this->query()->orderBy('id')->lazy(500)->map(fn (WelfareRequest $r) => [
            $r->request_no, $r->created_at->toDateString(), $r->applicant?->full_name, $r->household?->code, $r->category->label(),
            $r->requested_amount, $r->approved_amount, $r->paid_amount ?? 0, $r->status->label(),
        ]);

        return CsvExport::download('welfare', [
            __('welfare.fields.request_no'), __('common.labels.date'), __('welfare.fields.applicant'), __('residents.fields.household'),
            __('common.labels.category'), __('welfare.fields.requested_amount'), __('welfare.fields.approved_amount'), __('welfare.fields.paid_amount'),
            __('common.labels.status'),
        ], $rows);
    }

    public function render()
    {
        return view('welfare.index')->title(__('welfare.title'));
    }
}
