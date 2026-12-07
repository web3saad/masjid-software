<?php

namespace App\Modules\Registry\Services;

use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Services\ResidentService;
use App\Modules\Registry\Models\BirthRecord;
use App\Modules\Registry\Models\DeathRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Birth and death registers. A birth creates the child in the person register;
 * a death marks the person deceased (with history) and frees the household head slot.
 */
class RegistryService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly ResidentService $residents,
    ) {}

    /**
     * @param  array<string, mixed>  $child  full_name, full_name_local, gender, date_of_birth, relation_to_head
     * @param  array<string, mixed>  $record  household_id, father_id, mother_id, place_of_birth, time_of_birth, informant_name, registered_on, notes
     */
    public function registerBirth(array $child, array $record): BirthRecord
    {
        return DB::transaction(function () use ($child, $record): BirthRecord {
            $father = isset($record['father_id']) ? Resident::find($record['father_id']) : null;
            $mother = isset($record['mother_id']) ? Resident::find($record['mother_id']) : null;

            foreach (array_filter([$father, $mother]) as $parent) {
                if ($parent->date_of_birth && $parent->date_of_birth->gte(Carbon::parse($child['date_of_birth']))) {
                    throw BusinessRuleException::because('registry.errors.parent_younger');
                }
            }

            $resident = $this->residents->register($child + [
                'household_id' => $record['household_id'],
                'is_member' => true,
                'father_id' => $father?->id,
                'mother_id' => $mother?->id,
                'father_name' => $father?->full_name,
                'mother_name' => $mother?->full_name,
                'marital_status' => 'single',
                'registration_date' => $record['registered_on'],
            ], confirmedNotDuplicate: false);

            $year = Carbon::parse($child['date_of_birth'])->year;

            return BirthRecord::create($record + [
                'registration_no' => $this->sequences->next("birth.{$year}", "BR/{$year}/", 4),
                'child_resident_id' => $resident->id,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $record  date_of_death, time_of_death, place_of_death, cause_of_death, burial_*, informant_*, registered_on, notes
     * @return array{record: DeathRecord, wasHead: bool}
     */
    public function registerDeath(Resident $resident, array $record): array
    {
        return DB::transaction(function () use ($resident, $record): array {
            $resident = Resident::query()->lockForUpdate()->findOrFail($resident->id);

            if ($resident->status === ResidentStatus::Deceased || DeathRecord::where('resident_id', $resident->id)->exists()) {
                throw BusinessRuleException::because('registry.errors.already_deceased');
            }

            $date = Carbon::parse($record['date_of_death']);

            if ($resident->date_of_birth && $date->lt($resident->date_of_birth)) {
                throw BusinessRuleException::because('registry.errors.before_birth');
            }

            $wasHead = $resident->household?->head_resident_id === $resident->id;

            $death = DeathRecord::create($record + [
                'registration_no' => $this->sequences->next("death.{$date->year}", "DR/{$date->year}/", 4),
                'resident_id' => $resident->id,
            ]);

            $this->residents->markDeceased($resident, $date->toDateString(), __('registry.deaths.history_reason', ['no' => $death->registration_no]));

            return ['record' => $death, 'wasHead' => $wasHead];
        });
    }
}
