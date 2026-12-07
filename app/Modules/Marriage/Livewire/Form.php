<?php

namespace App\Modules\Marriage\Livewire;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Models\Resident;
use App\Modules\Marriage\Enums\PreviousMaritalStatus;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Marriage\Models\MarriageParty;
use App\Modules\Marriage\Services\MarriageService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use HasToasts, LooksUpRecords;

    public const PARTY_FIELDS = [
        'resident_id', 'household_id', 'full_name', 'full_name_local', 'date_of_birth', 'father_name', 'mother_name', 'address',
        'mobile', 'occupation', 'education', 'mahallu_name', 'previous_marital_status', 'guardian_name', 'guardian_relation', 'guardian_mobile',
    ];

    #[Locked]
    public ?int $marriageId = null;

    public string $nikah_date = '';

    public string $nikah_time = '';

    public string $venue = '';

    public string $venue_mahallu = '';

    public string $mahr_description = '';

    public string $mahr_amount = '';

    public string $officiant_name = '';

    public string $internal_notes = '';

    /** @var array<string, mixed> */
    public array $groom = [];

    /** @var array<string, mixed> */
    public array $bride = [];

    /** @var list<array<string, string>> */
    public array $witnesses = [];

    public function mount(?MarriageApplication $marriage = null): void
    {
        Gate::authorize('marriage.manage');

        $this->groom = $this->blankParty();
        $this->bride = $this->blankParty();
        $this->witnesses = [$this->blankWitness(), $this->blankWitness()];

        if ($marriage?->exists) {
            abort_unless(app(MarriageService::class)->isEditable($marriage), 403);

            $this->marriageId = $marriage->id;
            $this->nikah_date = (string) $marriage->nikah_date?->toDateString();
            $this->nikah_time = $marriage->nikah_time ? substr((string) $marriage->nikah_time, 0, 5) : '';
            foreach (['venue', 'venue_mahallu', 'mahr_description', 'officiant_name', 'internal_notes'] as $field) {
                $this->{$field} = (string) $marriage->{$field};
            }
            $this->mahr_amount = (string) ($marriage->mahr_amount ?? '');
            $this->groom = $this->partyArray($marriage->groom);
            $this->bride = $this->partyArray($marriage->bride);
            $this->witnesses = $marriage->witnesses()->orderBy('sort_order')->get()
                ->map(fn ($w) => array_map(fn ($v) => (string) $v, $w->only(['full_name', 'father_name', 'address', 'mobile'])))->all() ?: $this->witnesses;
        }
    }

    /** Picking a registered resident fills the party from the person register. */
    public function updatedGroom(mixed $value, string $key): void
    {
        if ($key === 'resident_id') {
            $this->groom = $this->fillFromResident($this->groom, $value);
        }
    }

    public function updatedBride(mixed $value, string $key): void
    {
        if ($key === 'resident_id') {
            $this->bride = $this->fillFromResident($this->bride, $value);
        }
    }

    public function addWitness(): void
    {
        if (count($this->witnesses) < 6) {
            $this->witnesses[] = $this->blankWitness();
        }
    }

    public function removeWitness(int $index): void
    {
        unset($this->witnesses[$index]);
        $this->witnesses = array_values($this->witnesses);
    }

    protected function rules(): array
    {
        $party = fn (string $side) => [
            "$side.resident_id" => ['nullable', 'integer', Rule::exists('residents', 'id')],
            "$side.full_name" => ['required', 'string', 'max:150'],
            "$side.full_name_local" => ['nullable', 'string', 'max:150'],
            "$side.date_of_birth" => ['required', 'date', 'before:today'],
            "$side.father_name" => ['required', 'string', 'max:150'],
            "$side.mother_name" => ['nullable', 'string', 'max:150'],
            "$side.address" => ['required', 'string', 'max:255'],
            "$side.mobile" => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            "$side.occupation" => ['nullable', 'string', 'max:120'],
            "$side.education" => ['nullable', 'string', 'max:120'],
            "$side.mahallu_name" => ['nullable', 'string', 'max:150'],
            "$side.previous_marital_status" => ['required', Rule::enum(PreviousMaritalStatus::class)],
            "$side.guardian_name" => [$side === 'bride' ? 'required' : 'nullable', 'string', 'max:150'],
            "$side.guardian_relation" => ['nullable', 'string', 'max:40'],
            "$side.guardian_mobile" => ['nullable', 'regex:/^[6-9]\d{9}$/'],
        ];

        return [
            'nikah_date' => ['nullable', 'date'],
            'nikah_time' => ['nullable', 'date_format:H:i'],
            'venue' => ['nullable', 'string', 'max:255'],
            'venue_mahallu' => ['nullable', 'string', 'max:150'],
            'mahr_description' => ['nullable', 'string', 'max:255'],
            'mahr_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'officiant_name' => ['nullable', 'string', 'max:150'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'witnesses' => ['array', 'max:6'],
            'witnesses.*.full_name' => ['nullable', 'string', 'max:150'],
            'witnesses.*.father_name' => ['nullable', 'string', 'max:150'],
            'witnesses.*.address' => ['nullable', 'string', 'max:255'],
            'witnesses.*.mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
        ] + $party('groom') + $party('bride');
    }

    protected function validationAttributes(): array
    {
        $attrs = [];
        foreach (['groom', 'bride'] as $side) {
            foreach (['full_name', 'date_of_birth', 'father_name', 'address', 'mobile', 'guardian_name', 'guardian_mobile', 'previous_marital_status'] as $f) {
                $attrs["$side.$f"] = __("marriages.$side").' — '.__("marriages.fields.$f");
            }
        }

        return $attrs + ['witnesses.*.mobile' => __('marriages.fields.mobile')];
    }

    public function save(MarriageService $service)
    {
        Gate::authorize('marriage.manage');
        $v = $this->validate();

        $nullify = fn (array $a) => array_map(fn ($x) => $x === '' ? null : $x, $a);
        $application = $nullify([
            'nikah_date' => $v['nikah_date'], 'nikah_time' => $v['nikah_time'], 'venue' => $v['venue'], 'venue_mahallu' => $v['venue_mahallu'],
            'mahr_description' => $v['mahr_description'], 'mahr_amount' => $v['mahr_amount'], 'officiant_name' => $v['officiant_name'],
            'internal_notes' => $v['internal_notes'],
        ]);
        $groom = $nullify(array_intersect_key($this->groom, array_flip(self::PARTY_FIELDS)));
        $bride = $nullify(array_intersect_key($this->bride, array_flip(self::PARTY_FIELDS)));
        $witnesses = array_map($nullify, $v['witnesses']);

        try {
            if ($this->marriageId) {
                $marriage = $service->update(MarriageApplication::findOrFail($this->marriageId), $application, $groom, $bride, $witnesses);
                $this->flashToast(__('marriages.messages.updated'));
            } else {
                $marriage = $service->create($application, $groom, $bride, $witnesses);
                $this->flashToast(__('marriages.messages.created', ['no' => $marriage->application_no]));
            }
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return null;
        }

        return $this->redirectRoute('jamaat.marriages.show', $marriage, navigate: true);
    }

    /** @return array<string, mixed> */
    private function blankParty(): array
    {
        return array_merge(array_fill_keys(self::PARTY_FIELDS, ''), ['previous_marital_status' => 'never_married', 'resident_id' => null, 'household_id' => null]);
    }

    /** @return array<string, string> */
    private function blankWitness(): array
    {
        return ['full_name' => '', 'father_name' => '', 'address' => '', 'mobile' => ''];
    }

    /** @return array<string, mixed> */
    private function partyArray(?MarriageParty $party): array
    {
        if (! $party) {
            return $this->blankParty();
        }

        $data = [];
        foreach (self::PARTY_FIELDS as $field) {
            $value = $party->{$field};
            $data[$field] = match (true) {
                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                $value instanceof \BackedEnum => $value->value,
                in_array($field, ['resident_id', 'household_id'], true) => $value,
                default => (string) $value,
            };
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $party
     * @return array<string, mixed>
     */
    private function fillFromResident(array $party, mixed $residentId): array
    {
        if (! $residentId) {
            return array_merge($party, ['resident_id' => null, 'household_id' => null]);
        }

        $resident = Resident::with('household.area')->find((int) $residentId);

        if (! $resident) {
            return $party;
        }

        $household = $resident->household;

        return array_merge($party, [
            'resident_id' => $resident->id,
            'household_id' => $resident->household_id,
            'full_name' => $resident->full_name,
            'full_name_local' => (string) $resident->full_name_local,
            'date_of_birth' => (string) $resident->date_of_birth?->toDateString(),
            'father_name' => (string) $resident->father_name,
            'mother_name' => (string) $resident->mother_name,
            'mobile' => (string) $resident->mobile,
            'occupation' => (string) $resident->occupation,
            'education' => (string) $resident->education,
            'address' => $resident->address ?: ($household ? collect([$household->house_name, $household->address_line, $household->area?->name])->filter()->implode(', ') : ''),
        ]);
    }

    public function render()
    {
        $title = $this->marriageId ? __('marriages.edit_title') : __('marriages.create_title');

        return view('marriage.form', ['title' => $title])->title($title);
    }
}
