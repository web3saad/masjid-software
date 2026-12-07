<?php

namespace App\Modules\Accounting\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\CollectionDue;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Models\Household;
use Illuminate\Support\Facades\DB;

/** One-off collections from households, and what each household owes and has paid towards them. */
class CollectionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Creates the collection and one due per active household (optionally only one area).
     *
     * @param  array{name: string, description?: ?string, income_category_id: int, default_amount: string|float, due_date?: ?string}  $data
     */
    public function create(array $data, ?int $areaId = null): Collection
    {
        return DB::transaction(function () use ($data, $areaId): Collection {
            $collection = Collection::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'income_category_id' => $data['income_category_id'],
                'default_amount' => $data['default_amount'],
                'due_date' => $data['due_date'] ?? null,
                'status' => Collection::OPEN,
            ]);

            $this->addHouseholds($collection, $areaId);
            $this->audit->record('created', $collection, null, ['name' => $collection->name, 'default_amount' => (string) $collection->default_amount]);

            return $collection;
        });
    }

    /** Adds active households that are not in the collection yet (e.g. families registered later). */
    public function addHouseholds(Collection $collection, ?int $areaId = null): int
    {
        $added = 0;

        Household::query()
            ->where('status', HouseholdStatus::Active)
            ->when($areaId, fn ($q) => $q->where('area_id', $areaId))
            ->whereNotIn('id', CollectionDue::query()->where('collection_id', $collection->id)->select('household_id'))
            ->chunkById(200, function ($households) use ($collection, &$added): void {
                foreach ($households as $household) {
                    CollectionDue::create([
                        'collection_id' => $collection->id,
                        'household_id' => $household->id,
                        'amount_due' => $collection->default_amount,
                        'amount_paid' => 0,
                        'status' => DueStatus::Due,
                    ]);
                    $added++;
                }
            });

        return $added;
    }

    /** Sets a household's own amount. It cannot go below what the household has already paid. */
    public function setAmount(CollectionDue $due, string $amount): void
    {
        $amount = number_format((float) $amount, 2, '.', '');

        if (bccomp($amount, (string) $due->amount_paid, 2) < 0) {
            throw BusinessRuleException::because('accounting.collections.errors.amount_below_paid', ['amount' => money($due->amount_paid)]);
        }

        $old = (string) $due->amount_due;
        $due->amount_due = $amount;
        $due->status = $this->statusFor($due, (string) $due->amount_paid);
        $due->save();

        $this->audit->record('updated', $due, ['amount_due' => $old], ['amount_due' => $amount]);
    }

    public function waive(CollectionDue $due, string $reason): void
    {
        if ($due->status === DueStatus::Paid) {
            throw BusinessRuleException::because('accounting.errors.due_paid');
        }

        $due->update(['status' => DueStatus::Waived, 'waived_reason' => $reason]);
        $this->audit->record('waived', $due, null, null, $reason);
    }

    public function setOpen(Collection $collection, bool $open): void
    {
        $collection->update(['status' => $open ? Collection::OPEN : Collection::CLOSED]);
    }

    /** Called when a payment towards a collection is posted. */
    public function apply(Transaction $transaction): void
    {
        $due = CollectionDue::query()->lockForUpdate()->findOrFail($transaction->collection_due_id);
        $this->setPaid($due, bcadd((string) $due->amount_paid, (string) $transaction->amount, 2));
    }

    /** Called when such a payment is reversed. */
    public function unapply(Transaction $original): void
    {
        $due = CollectionDue::query()->lockForUpdate()->findOrFail($original->collection_due_id);
        $this->setPaid($due, bcsub((string) $due->amount_paid, (string) $original->amount, 2));
    }

    private function setPaid(CollectionDue $due, string $paid): void
    {
        $due->amount_paid = bccomp($paid, '0', 2) < 0 ? '0.00' : $paid;
        $due->status = $this->statusFor($due, (string) $due->amount_paid);
        $due->save();
    }

    private function statusFor(CollectionDue $due, string $paid): DueStatus
    {
        if ($due->status === DueStatus::Waived) {
            return DueStatus::Waived;
        }

        return match (true) {
            bccomp($paid, (string) $due->amount_due, 2) >= 0 => DueStatus::Paid,
            bccomp($paid, '0', 2) > 0 => DueStatus::Partial,
            default => DueStatus::Due,
        };
    }
}
