<?php

namespace App\Modules\Accounting\Livewire\Collections;

use App\Core\Export\CsvExport;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Core\Support\WhatsApp;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Livewire\Concerns\CollectsPayments;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\CollectionDue;
use App\Modules\Accounting\Services\CollectionService;
use App\Modules\Accounting\Services\PaymentCollector;
use App\Modules\Community\Models\Area;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** One special collection: who has paid, who is pending, each household's own amount. */
class Show extends Component
{
    use CollectsPayments, HasToasts, WithPagination;

    #[Locked]
    public int $collectionId;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'pending')]
    public string $status = 'pending';

    #[Url(except: '')]
    public string $area = '';

    public bool $showAmount = false;

    #[Locked]
    public ?int $amountId = null;

    public string $amount = '';

    public bool $showWaive = false;

    #[Locked]
    public ?int $waiveId = null;

    public string $waiveReason = '';

    public function mount(Collection $collection): void
    {
        Gate::authorize('accounts.view');
        $this->collectionId = $collection->id;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'area'], true)) {
            $this->resetPage();
            $this->receiptId = null;
        }
    }

    #[Computed]
    public function collection(): Collection
    {
        return Collection::query()->with('incomeCategory')->findOrFail($this->collectionId);
    }

    private function base(): Builder
    {
        $term = trim($this->search);

        return CollectionDue::query()
            ->where('collection_id', $this->collectionId)
            ->when($this->area !== '', fn ($q) => $q->whereHas('household', fn ($h) => $h->where('area_id', (int) $this->area)))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->whereHas('household', fn ($h) => $h->where('code', 'like', $like)->orWhere('house_name', 'like', $like)->orWhere('mobile', 'like', $like)
                    ->orWhereHas('head', fn ($r) => $r->where('full_name', 'like', $like)->orWhere('mobile', 'like', $like)));
            });
    }

    private function query(): Builder
    {
        return $this->base()->when(match ($this->status) {
            'pending' => [DueStatus::Due, DueStatus::Partial],
            'paid' => [DueStatus::Paid],
            'waived' => [DueStatus::Waived],
            default => null,
        }, fn ($q, $statuses) => $q->whereIn('collection_dues.status', $statuses));
    }

    #[Computed]
    public function summary(): array
    {
        $row = $this->base()->selectRaw("
            COALESCE(SUM(CASE WHEN status <> 'waived' THEN amount_due ELSE 0 END), 0) AS expected,
            COALESCE(SUM(amount_paid), 0) AS collected,
            COUNT(*) AS households,
            SUM(CASE WHEN status IN ('paid', 'waived') THEN 1 ELSE 0 END) AS settled
        ")->toBase()->first();

        $pending = bcsub((string) $row->expected, (string) $row->collected, 2);

        return [
            'expected' => (string) $row->expected,
            'collected' => (string) $row->collected,
            'pending' => bccomp($pending, '0', 2) > 0 ? $pending : '0',
            'households' => (int) $row->households,
            'settled' => (int) $row->settled,
        ];
    }

    #[Computed]
    public function dues(): LengthAwarePaginator
    {
        return $this->query()
            ->with(['household:id,code,house_name,mobile,area_id,head_resident_id', 'household.head:id,full_name,full_name_local,mobile', 'household.area'])
            ->join('households', 'households.id', '=', 'collection_dues.household_id')
            ->orderBy('households.code')
            ->select('collection_dues.*')
            ->paginate(30);
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($a) => [$a->id => $a->name])->all();
    }

    public function reminderLink(CollectionDue $due): ?string
    {
        $household = $due->household;
        $collection = $this->collection;

        $text = __('accounting.collections.whatsapp.special', [
            'name' => $household->head?->displayName() ?? $household->house_name ?? $household->code,
            'jamaat' => $this->jamaatName(),
            'collection' => $collection->name,
            'amount' => money($due->balance()),
            'due' => $collection->due_date ? __('accounting.collections.whatsapp.due', ['date' => $collection->due_date->translatedFormat('d M Y')]) : '',
        ]);

        return WhatsApp::to($household->mobile ?: $household->head?->mobile, $text);
    }

    #[Computed]
    public function shareLink(): ?string
    {
        $rows = $this->base()->whereIn('collection_dues.status', [DueStatus::Due, DueStatus::Partial])
            ->with(['household:id,code,house_name,head_resident_id', 'household.head:id,full_name,full_name_local'])
            ->join('households', 'households.id', '=', 'collection_dues.household_id')
            ->orderBy('households.code')->select('collection_dues.*')
            ->limit(150)->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $lines = $rows->map(fn (CollectionDue $d) => $d->household->code.' · '.($d->household->head?->displayName() ?? $d->household->house_name).' — '.money($d->balance()));

        $text = __('accounting.collections.whatsapp.list_special', ['collection' => $this->collection->name, 'jamaat' => $this->jamaatName()])
            ."\n\n".$lines->implode("\n")."\n\n"
            .__('accounting.collections.whatsapp.total', ['amount' => money($this->summary['pending']), 'count' => $this->summary['households'] - $this->summary['settled']]);

        return WhatsApp::share($text);
    }

    public function reminded(int $dueId): void
    {
        Gate::authorize('accounts.record');
        $this->due($dueId)->update(['last_reminded_at' => now()]);
        unset($this->dues);
    }

    public function collect(int $dueId): void
    {
        Gate::authorize('accounts.record');
        $due = $this->due($dueId)->load('household.head');

        $this->openCollect($due->id, $due->household->code.' · '.($due->household->head?->displayName() ?? $due->household->house_name), $due->balance());
    }

    public function saveCollect(PaymentCollector $collector): void
    {
        Gate::authorize('accounts.record');
        $payment = $this->validatedPayment();

        try {
            $transaction = $collector->forCollection($this->due($this->collectTarget), $payment);
        } catch (BusinessRuleException $e) {
            $this->addError('payment.amount', $e->getMessage());

            return;
        }

        $this->paymentSaved($transaction->id, $transaction->voucher_no, $payment['amount']);
        unset($this->dues, $this->summary, $this->shareLink);
    }

    public function askAmount(int $dueId): void
    {
        Gate::authorize('accounts.record');
        $due = $this->due($dueId);
        $this->amountId = $due->id;
        $this->amount = rtrim(rtrim((string) $due->amount_due, '0'), '.');
        $this->resetErrorBag();
        $this->showAmount = true;
    }

    public function saveAmount(CollectionService $service): void
    {
        Gate::authorize('accounts.record');
        $this->validate(['amount' => ['required', 'numeric', 'min:0', 'max:99999999']], [], ['amount' => __('accounting.collections.collect.amount')]);

        try {
            $service->setAmount($this->due($this->amountId), $this->amount);
        } catch (BusinessRuleException $e) {
            $this->addError('amount', $e->getMessage());

            return;
        }

        $this->showAmount = false;
        unset($this->dues, $this->summary, $this->shareLink);
        $this->toast(__('accounting.collections.amount_saved'));
    }

    public function askWaive(int $dueId): void
    {
        Gate::authorize('accounts.approve');
        $this->waiveId = $this->due($dueId)->id;
        $this->waiveReason = '';
        $this->resetErrorBag();
        $this->showWaive = true;
    }

    public function waive(CollectionService $service): void
    {
        Gate::authorize('accounts.approve');
        $this->validate(['waiveReason' => ['required', 'string', 'min:3', 'max:255']], [], ['waiveReason' => __('common.labels.reason')]);

        try {
            $service->waive($this->due($this->waiveId), $this->waiveReason);
            $this->toast(__('accounting.collections.waived'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        $this->showWaive = false;
        unset($this->dues, $this->summary, $this->shareLink);
    }

    public function addHouseholds(CollectionService $service): void
    {
        Gate::authorize('accounts.record');
        $count = $service->addHouseholds($this->collection);
        unset($this->dues, $this->summary, $this->shareLink);
        $this->toast(__('accounting.collections.special.households_added', ['count' => $count]));
    }

    public function setOpen(bool $open, CollectionService $service): void
    {
        Gate::authorize('accounts.record');
        $service->setOpen($this->collection, $open);
        unset($this->collection);
        $this->toast(__($open ? 'accounting.collections.special.reopened' : 'accounting.collections.special.closed_done'));
    }

    public function export()
    {
        $rows = $this->query()->with(['household.head', 'household.area'])->orderBy('household_id')->lazy(500)->map(fn (CollectionDue $d) => [
            $d->household->code, $d->household->head?->full_name, $d->household->mobile ?: $d->household->head?->mobile, $d->household->area?->name,
            $d->amount_due, $d->amount_paid, $d->balance(), $d->status->label(),
        ]);

        return CsvExport::download(str($this->collection->name)->slug()->value() ?: 'collection', [
            __('households.fields.code'), __('households.fields.head'), __('households.fields.mobile'), __('households.fields.area'),
            __('accounting.dues.amount_due'), __('accounting.dues.amount_paid'), __('accounting.dues.balance'), __('common.labels.status'),
        ], $rows);
    }

    private function due(?int $id): CollectionDue
    {
        return CollectionDue::query()->where('collection_id', $this->collectionId)->findOrFail($id);
    }

    public function render()
    {
        return view('accounting.collections.show')->title($this->collection->name);
    }
}
