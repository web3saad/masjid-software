<?php

namespace App\Modules\Madrasa\Livewire\Concerns;

use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Models\Resident;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * "Pick an existing resident, or add a new person" — used when creating teachers and students.
 * New people are added to the person register as non-members (no household).
 */
trait PicksPerson
{
    /** existing | new */
    public string $personMode = 'existing';

    public ?int $resident_id = null;

    public array $person = [
        'full_name' => '', 'full_name_local' => '', 'gender' => 'male', 'date_of_birth' => '',
        'father_name' => '', 'mobile' => '', 'address' => '',
    ];

    #[Computed]
    public function pickedResident(): ?Resident
    {
        return $this->resident_id ? Resident::with('household:id,code')->find($this->resident_id) : null;
    }

    /** @return array<string, mixed> */
    protected function personRules(): array
    {
        if ($this->personMode === 'existing') {
            return ['resident_id' => ['required', 'integer', Rule::exists('residents', 'id')->whereNull('deleted_at')]];
        }

        return [
            'person.full_name' => ['required', 'string', 'max:150'],
            'person.full_name_local' => ['nullable', 'string', 'max:150'],
            'person.gender' => ['required', Rule::enum(Gender::class)],
            'person.date_of_birth' => ['nullable', 'date', 'before:today'],
            'person.father_name' => ['nullable', 'string', 'max:150'],
            'person.mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'person.address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function personAttributes(): array
    {
        return [
            'resident_id' => __('madrasa.person.resident'),
            'person.full_name' => __('residents.fields.full_name'),
            'person.mobile' => __('residents.fields.mobile'),
        ];
    }

    /** @return int|array<string, mixed> the resident id, or the new person's details */
    protected function personPayload(): int|array
    {
        if ($this->personMode === 'existing') {
            return (int) $this->resident_id;
        }

        return array_map(fn ($v) => $v === '' ? null : $v, $this->person);
    }
}
