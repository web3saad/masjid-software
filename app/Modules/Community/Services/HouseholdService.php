<?php

namespace App\Modules\Community\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Models\Household;
use Illuminate\Support\Facades\DB;

class HouseholdService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly ResidentService $residents,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $head  register the head of household at the same time
     */
    public function create(array $data, ?array $head = null): Household
    {
        return DB::transaction(function () use ($data, $head): Household {
            $data['registration_date'] ??= now()->toDateString();
            $data['status'] = HouseholdStatus::Active;

            $household = Household::create($data + ['code' => $this->sequences->next('household', 'HH-', 5)]);

            if ($head) {
                $this->residents->register($head + [
                    'household_id' => $household->id,
                    'relation_to_head' => RelationToHead::Head->value,
                    'is_member' => true,
                    'address' => $household->address_line,
                    'registration_date' => $household->registration_date->toDateString(),
                ]);
            }

            return $household->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Household $household, array $data): Household
    {
        unset($data['code'], $data['status'], $data['head_resident_id'], $data['archived_at']);
        $household->update($data);

        return $household;
    }

    public function archive(Household $household, string $reason): void
    {
        if ($household->status === HouseholdStatus::Archived) {
            return;
        }

        if ($household->members()->living()->exists()) {
            throw new BusinessRuleException(__('households.errors.has_members'));
        }

        $household->update(['status' => HouseholdStatus::Archived, 'archived_at' => now()]);
        $this->audit->record('archived', $household, null, null, $reason);
    }

    public function setStatus(Household $household, HouseholdStatus $status): void
    {
        if ($status === HouseholdStatus::Archived) {
            throw new BusinessRuleException(__('households.errors.use_archive'));
        }

        $household->update(['status' => $status, 'archived_at' => null]);
    }
}
