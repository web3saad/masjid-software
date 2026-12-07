<?php

namespace App\Modules\Accounting\Livewire\Collections;

use App\Core\Export\CsvExport;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Core\Support\WhatsApp;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Livewire\Concerns\CollectsPayments;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Services\ContributionDueService;
use App\Modules\Accounting\Services\PaymentCollector;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The fixed monthly contribution: for one month, which household has paid and which is pending,
 * with quick collection, WhatsApp reminders and a shareable pending list.
 */
class Monthly extends Component
{
    use CollectsPayments, HasToasts, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'pending')]
    public string $status = 'pending';

    #[Url]
    public string $month = '';

    #[Url(except: '')]
    public string $area = '';

    public bool $showWaive = false;

    #[Locked]
    public ?int $waiveId = null;

    public string $waiveReason = '';

    public function mount(): void
    {
        Gate::authorize('accounts.view');

        if (! preg_match('/^\d{4}-\d{2}$/', $this->month)) {
            $this->month = now()->format('Y-m');
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'month', 'area'], true)) {
            $this->resetPage();
            $this->receiptId = null;
        }
    }

    private function period(): CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}$/', $this->month)
            ? CarbonImmutable::createFromFormat('!Y-m', $this->month)
            : CarbonImmutable::today()->startOfMonth();
    }

    /** This month's dues, filtered by area and search but not by status. */
    private function base(): Builder
    {
        $term = trim($this->search);

        return ContributionDue::query()
            ->whereDate('period', $this->period()->toDateString())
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
        }, fn ($q, $statuses) => $q->whereIn('contribution_dues.status', $statuses));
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
            ->join('households', 'households.id', '=', 'contribution_dues.household_id')
            ->orderBy('households.code')
            ->select('contribution_dues.*')
            ->paginate(30);
    }

    /**
     * Older unpaid months of the households on this page.
     *
     * @return array<int, array{amount: string, months: list<CarbonImmutable>}>
     */
    #[Computed]
    public function arrears(): array
    {
        $ids = $this->dues->pluck('household_id')->all();

        return ContributionDue::query()
            ->whereIn('household_id', $ids)
            ->whereIn('status', [DueStatus::Due, DueStatus::Partial])
            ->whereDate('period', '<', $this->period()->toDateString())
            ->orderBy('period')
            ->get(['household_id', 'period', 'amount_due', 'amount_paid'])
            ->groupBy('household_id')
            ->map(fn ($dues) => [
                'amount' => (string) $dues->reduce(fn ($sum, $d) => bcadd($sum, bcsub((string) $d->amount_due, (string) $d->amount_paid, 2), 2), '0'),
                'months' => $dues->map(fn ($d) => CarbonImmutable::parse($d->period))->all(),
            ])->all();
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($a) => [$a->id => $a->name])->all();
    }

    /** Everything this household still owes up to and including this month. */
    public function owed(ContributionDue $due): string
    {
        $current = $due->status === DueStatus::Due || $due->status === DueStatus::Partial
            ? bcsub((string) $due->amount_due, (string) $due->amount_paid, 2) : '0';

        return bcadd($current, $this->arrears[$due->household_id]['amount'] ?? '0', 2);
    }

    public function reminderLink(ContributionDue $due): ?string
    {
        $household = $due->household;
        $months = collect($this->arrears[$due->household_id]['months'] ?? [])
            ->when(in_array($due->status, [DueStatus::Due, DueStatus::Partial], true), fn ($c) => $c->push($due->period))
            ->map(fn ($m) => $m->translatedFormat('M Y'))->implode(', ');

        $text = __('accounting.collections.whatsapp.monthly', [
            'name' => $household->head?->displayName() ?? $household->house_name ?? $household->code,
            'jamaat' => $this->jamaatName(),
            'months' => $months,
            'amount' => money($this->owed($due)),
        ]);

        return WhatsApp::to($household->mobile ?: $household->head?->mobile, $text);
    }

    /** The pending list for the committee's WhatsApp group. */
    #[Computed]
    public function shareLink(): ?string
    {
        $rows = $this->base()->whereIn('contribution_dues.status', [DueStatus::Due, DueStatus::Partial])
            ->with(['household:id,code,house_name,head_resident_id', 'household.head:id,full_name,full_name_local'])
            ->join('households', 'households.id', '=', 'contribution_dues.household_id')
            ->orderBy('households.code')->select('contribution_dues.*')
            ->limit(150)->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $lines = $rows->map(fn ($d) => $d->household->code.' · '.($d->household->head?->displayName() ?? $d->household->house_name).' — '.money(bcsub((string) $d->amount_due, (string) $d->amount_paid, 2)));

        $text = __('accounting.collections.whatsapp.list_monthly', ['month' => $this->period()->translatedFormat('F Y'), 'jamaat' => $this->jamaatName()])
            ."\n\n".$lines->implode("\n")."\n\n"
            .__('accounting.collections.whatsapp.total', ['amount' => money($this->summary['pending']), 'count' => $this->summary['households'] - $this->summary['settled']]);

        return WhatsApp::share($text);
    }

    /** Remembers that a reminder was sent (the WhatsApp link itself opens on the user's device). */
    public function reminded(int $householdId): void
    {
        Gate::authorize('accounts.record');

        ContributionDue::query()->where('household_id', $householdId)
            ->whereIn('status', [DueStatus::Due, DueStatus::Partial])
            ->whereDate('period', '<=', $this->period()->toDateString())
            ->update(['last_reminded_at' => now()]);

        unset($this->dues);
    }

    public function collect(int $householdId): void
    {
        Gate::authorize('accounts.record');
        $household = Household::query()->with('head')->findOrFail($householdId);
        $due = ContributionDue::query()->where('household_id', $householdId)->whereDate('period', $this->period()->toDateString())->first();

        $this->openCollect($household->id, $household->code.' · '.($household->head?->displayName() ?? $household->house_name), $due ? $this->owed($due) : '0');
    }

    public function saveCollect(PaymentCollector $collector): void
    {
        Gate::authorize('accounts.record');
        $payment = $this->validatedPayment();

        try {
            $transaction = $collector->monthly(Household::query()->findOrFail($this->collectTarget), $payment);
        } catch (BusinessRuleException $e) {
            $this->addError('payment.amount', $e->getMessage());

            return;
        }

        $this->paymentSaved($transaction->id, $transaction->voucher_no, $payment['amount']);
        unset($this->dues, $this->summary, $this->arrears, $this->shareLink);
    }

    public function generate(ContributionDueService $service): void
    {
        Gate::authorize('accounts.record');

        $count = $service->generate($this->period());
        unset($this->dues, $this->summary, $this->shareLink);
        $this->toast(__('accounting.collections.monthly.generated', ['count' => $count]));
    }

    public function askWaive(int $id): void
    {
        Gate::authorize('accounts.approve');
        $this->waiveId = $id;
        $this->waiveReason = '';
        $this->resetErrorBag();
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
        unset($this->dues, $this->summary, $this->shareLink);
    }

    public function export()
    {
        $rows = $this->query()->with(['household.head', 'household.area'])->orderBy('household_id')->lazy(500)->map(fn (ContributionDue $d) => [
            $d->household->code, $d->household->head?->full_name, $d->household->mobile ?: $d->household->head?->mobile, $d->household->area?->name,
            $d->period->format('Y-m'), $d->amount_due, $d->amount_paid, bcsub((string) $d->amount_due, (string) $d->amount_paid, 2), $d->status->label(),
        ]);

        return CsvExport::download('monthly-contributions-'.$this->period()->format('Y-m'), [
            __('households.fields.code'), __('households.fields.head'), __('households.fields.mobile'), __('households.fields.area'),
            __('accounting.dues.month'), __('accounting.dues.amount_due'), __('accounting.dues.amount_paid'), __('accounting.dues.balance'), __('common.labels.status'),
        ], $rows);
    }

    public function render()
    {
        return view('accounting.collections.monthly', ['period' => $this->period()])
            ->title(__('accounting.collections.monthly.title'));
    }
}
