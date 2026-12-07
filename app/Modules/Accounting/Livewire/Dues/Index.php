<?php

namespace App\Modules\Accounting\Livewire\Dues;

use App\Core\Export\CsvExport;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Services\ContributionDueService;
use App\Modules\Community\Models\Area;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Outstanding monthly contributions per household. */
class Index extends Component
{
    use HasToasts, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'open')]
    public string $status = 'open';

    #[Url(except: '')]
    public string $month = '';

    #[Url(except: '')]
    public string $area = '';

    public string $generateMonth = '';

    #[Locked]
    public ?int $waiveId = null;

    public string $waiveReason = '';

    public bool $showWaive = false;

    public function mount(): void
    {
        Gate::authorize('accounts.view');
        $this->generateMonth = now()->format('Y-m');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($a) => [$a->id => $a->name])->all();
    }

    private function query(): Builder
    {
        $term = trim($this->search);

        return ContributionDue::query()
            ->with(['household.head:id,full_name,mobile', 'household.area'])
            ->when($this->status === 'open', fn ($q) => $q->whereIn('status', [DueStatus::Due, DueStatus::Partial]))
            ->when(DueStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when(preg_match('/^\d{4}-\d{2}$/', $this->month), fn ($q) => $q->whereDate('period', $this->month.'-01'))
            ->when($this->area !== '', fn ($q) => $q->whereHas('household', fn ($h) => $h->where('area_id', (int) $this->area)))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->whereHas('household', fn ($h) => $h->where('code', 'like', $like)->orWhereHas('head', fn ($r) => $r->where('full_name', 'like', $like)));
            });
    }

    #[Computed]
    public function dues(): LengthAwarePaginator
    {
        return $this->query()->orderBy('period')->orderBy('household_id')->paginate(30);
    }

    #[Computed]
    public function total(): string
    {
        return (string) ($this->query()->sum(DB::raw('amount_due - amount_paid')) ?? 0);
    }

    public function generate(ContributionDueService $service): void
    {
        Gate::authorize('accounts.record');
        $this->validate(['generateMonth' => ['required', 'date_format:Y-m']]);

        $count = $service->generate(CarbonImmutable::createFromFormat('!Y-m', $this->generateMonth));
        unset($this->dues, $this->total);
        $this->toast(__('accounting.dues.generated', ['count' => $count]));
    }

    public function askWaive(int $id): void
    {
        Gate::authorize('accounts.approve');
        $this->waiveId = $id;
        $this->waiveReason = '';
        $this->showWaive = true;
    }

    public function waive(ContributionDueService $service): void
    {
        Gate::authorize('accounts.approve');
        $this->validate(['waiveReason' => ['required', 'string', 'min:3', 'max:255']], [], ['waiveReason' => __('common.labels.reason')]);

        try {
            $service->waive(ContributionDue::findOrFail($this->waiveId), $this->waiveReason);
            $this->toast(__('accounting.dues.waived'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        $this->showWaive = false;
        unset($this->dues, $this->total);
    }

    public function export()
    {
        $rows = $this->query()->orderBy('household_id')->orderBy('period')->lazy(500)->map(fn (ContributionDue $d) => [
            $d->household->code, $d->household->head?->full_name, $d->household->head?->mobile, $d->household->area?->name,
            $d->period->format('Y-m'), $d->amount_due, $d->amount_paid, bcsub((string) $d->amount_due, (string) $d->amount_paid, 2), $d->status,
        ]);

        return CsvExport::download('outstanding-contributions', [
            __('households.fields.code'), __('households.fields.head'), __('households.fields.mobile'), __('households.fields.area'),
            __('accounting.dues.month'), __('accounting.dues.amount_due'), __('accounting.dues.amount_paid'), __('accounting.dues.balance'), __('common.labels.status'),
        ], $rows);
    }

    public function render()
    {
        return view('accounting.dues.index')->title(__('accounting.dues.title'));
    }
}
