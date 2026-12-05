<?php

namespace App\Modules\Community\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Files\FileStorage;
use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Enums\ResidentHistoryEvent;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Models\ResidentHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** All writes to the person register. */
class ResidentService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly AuditLogger $audit,
        private readonly FileStorage $files,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, ?UploadedFile $photo = null, bool $confirmedNotDuplicate = false): Resident
    {
        return DB::transaction(function () use ($data, $photo, $confirmedNotDuplicate): Resident {
            $data['is_member'] = (bool) ($data['is_member'] ?? true) && ! empty($data['household_id']);
            $data['registration_date'] ??= now()->toDateString();
            $data['status'] ??= ResidentStatus::Active->value;

            $resident = Resident::create($data + ['code' => $this->sequences->next('resident', 'RES-', 6)]);

            $this->history($resident, ResidentHistoryEvent::Registered, null, $resident->household_id, null, $resident->status->value, $resident->registration_date->toDateString());

            if ($confirmedNotDuplicate) {
                $this->audit->record('duplicate_overridden', $resident, null, null, 'Confirmed as a different person');
            }

            $this->becomeHeadIfNeeded($resident);

            if ($photo) {
                $this->setPhoto($resident, $photo);
            }

            return $resident;
        });
    }

    /**
     * Household and status are changed with transfer() and changeStatus(), which keep history.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Resident $resident, array $data, ?UploadedFile $photo = null): Resident
    {
        unset($data['household_id'], $data['status'], $data['code']);

        return DB::transaction(function () use ($resident, $data, $photo): Resident {
            $resident->fill($data);

            if ($resident->household_id === null) {
                $resident->is_member = false;
            }

            $resident->save();

            if ($photo) {
                $this->setPhoto($resident, $photo);
            }

            $this->becomeHeadIfNeeded($resident);

            return $resident;
        });
    }

    public function transfer(Resident $resident, Household $to, ?string $relation, string $effectiveDate, ?string $reason): Resident
    {
        if ($resident->household_id === $to->id) {
            throw new BusinessRuleException(__('residents.errors.same_household'));
        }

        if ($resident->status === ResidentStatus::Deceased) {
            throw new BusinessRuleException(__('residents.errors.deceased'));
        }

        return DB::transaction(function () use ($resident, $to, $relation, $effectiveDate, $reason): Resident {
            $from = $resident->household;

            if ($from && $from->head_resident_id === $resident->id) {
                $from->update(['head_resident_id' => null]);
            }

            $resident->update([
                'household_id' => $to->id,
                'relation_to_head' => $relation,
                'is_member' => true,
            ]);

            $this->history($resident, ResidentHistoryEvent::Transferred, $from?->id, $to->id, null, null, $effectiveDate, $reason);
            $this->becomeHeadIfNeeded($resident);

            return $resident;
        });
    }

    public function changeStatus(Resident $resident, ResidentStatus $status, string $effectiveDate, ?string $reason): Resident
    {
        if ($status === ResidentStatus::Deceased) {
            throw new BusinessRuleException(__('residents.errors.use_death_register'));
        }

        if ($resident->status === $status) {
            return $resident;
        }

        return DB::transaction(function () use ($resident, $status, $effectiveDate, $reason): Resident {
            $old = $resident->status;
            $resident->update(['status' => $status, 'status_changed_on' => $effectiveDate]);
            $this->history($resident, ResidentHistoryEvent::StatusChanged, null, null, $old->value, $status->value, $effectiveDate, $reason);

            return $resident;
        });
    }

    /** Used by the death register: marks the person deceased and frees the household head slot. */
    public function markDeceased(Resident $resident, string $dateOfDeath, ?string $reason = null): void
    {
        $old = $resident->status;
        $resident->update(['status' => ResidentStatus::Deceased, 'status_changed_on' => $dateOfDeath]);

        if ($resident->household && $resident->household->head_resident_id === $resident->id) {
            $resident->household->update(['head_resident_id' => null]);
        }

        $this->history($resident, ResidentHistoryEvent::StatusChanged, null, null, $old->value, ResidentStatus::Deceased->value, $dateOfDeath, $reason);
    }

    public function setPhoto(Resident $resident, UploadedFile $photo): void
    {
        $old = $resident->photo;
        $file = $this->files->store($photo, $resident, 'photos', 'photo');
        $resident->update(['photo_file_id' => $file->id]);

        if ($old) {
            $this->files->delete($old);
        }
    }

    public function recordHistory(Resident $resident, ResidentHistoryEvent $event, ?string $reason = null): void
    {
        $this->history($resident, $event, null, null, null, null, now()->toDateString(), $reason);
    }

    private function becomeHeadIfNeeded(Resident $resident): void
    {
        $household = $resident->household;

        if ($household && $resident->relation_to_head === RelationToHead::Head && $household->head_resident_id !== $resident->id) {
            $this->assignHead($household, $resident);
        }
    }

    public function assignHead(Household $household, Resident $resident): void
    {
        if ($resident->household_id !== $household->id) {
            throw new BusinessRuleException(__('households.errors.head_not_member'));
        }

        if ($resident->status === ResidentStatus::Deceased) {
            throw new BusinessRuleException(__('residents.errors.deceased'));
        }

        DB::transaction(function () use ($household, $resident): void {
            $previous = $household->head;

            if ($previous && $previous->isNot($resident) && $previous->relation_to_head === RelationToHead::Head) {
                $previous->update(['relation_to_head' => RelationToHead::Other]);
            }

            if ($resident->relation_to_head !== RelationToHead::Head) {
                $resident->update(['relation_to_head' => RelationToHead::Head]);
            }

            $household->update(['head_resident_id' => $resident->id]);
        });
    }

    private function history(Resident $resident, ResidentHistoryEvent $event, ?int $from, ?int $to, ?string $fromStatus, ?string $toStatus, string $date, ?string $reason = null): void
    {
        ResidentHistory::create([
            'resident_id' => $resident->id,
            'event' => $event,
            'from_household_id' => $from,
            'to_household_id' => $to,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'effective_date' => $date,
            'reason' => $reason,
            'created_by' => Auth::id(),
        ]);
    }
}
