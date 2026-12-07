<?php

namespace App\Modules\Registry\Livewire\Births;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Registry\Services\RegistryService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class Form extends Component
{
    use HasToasts, LooksUpRecords;

    #[Url(as: 'household')]
    public ?int $household_id = null;

    public ?int $father_id = null;

    public ?int $mother_id = null;

    public string $full_name = '';

    public string $full_name_local = '';

    public string $gender = 'male';

    public string $date_of_birth = '';

    public string $time_of_birth = '';

    public string $place_of_birth = '';

    public string $relation_to_head = 'son';

    public string $informant_name = '';

    public string $registered_on = '';

    public string $notes = '';

    public function mount(): void
    {
        Gate::authorize('registry.manage');
        $this->registered_on = now()->toDateString();
    }

    public function updatedGender(): void
    {
        if (in_array($this->relation_to_head, ['son', 'daughter'], true)) {
            $this->relation_to_head = $this->gender === 'female' ? 'daughter' : 'son';
        }
    }

    /** Picking a parent fills the household when it is still empty. */
    public function updatedFatherId(): void
    {
        $this->household_id ??= Resident::find($this->father_id)?->household_id;
    }

    public function updatedMotherId(): void
    {
        $this->household_id ??= Resident::find($this->mother_id)?->household_id;
    }

    #[Computed]
    public function picked(): array
    {
        return [
            'household' => $this->household_id ? Household::with('head')->find($this->household_id) : null,
            'father' => $this->father_id ? Resident::find($this->father_id) : null,
            'mother' => $this->mother_id ? Resident::find($this->mother_id) : null,
        ];
    }

    protected function rules(): array
    {
        return [
            'household_id' => ['required', 'integer', Rule::exists('households', 'id')],
            'father_id' => ['nullable', 'integer', Rule::exists('residents', 'id')->where('gender', 'male')],
            'mother_id' => ['nullable', 'integer', Rule::exists('residents', 'id')->where('gender', 'female')],
            'full_name' => ['required', 'string', 'max:150'],
            'full_name_local' => ['nullable', 'string', 'max:150'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'time_of_birth' => ['nullable', 'date_format:H:i'],
            'place_of_birth' => ['nullable', 'string', 'max:150'],
            'relation_to_head' => ['required', Rule::enum(RelationToHead::class), Rule::notIn(['head'])],
            'informant_name' => ['nullable', 'string', 'max:150'],
            'registered_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:date_of_birth'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'household_id' => __('residents.fields.household'),
            'full_name' => __('registry.births.child_name'),
            'father_id' => __('registry.fields.father'),
            'mother_id' => __('registry.fields.mother'),
        ];
    }

    public function save(RegistryService $service)
    {
        Gate::authorize('registry.manage');
        $v = $this->validate();
        $blank = fn ($x) => $x === '' ? null : $x;

        try {
            $record = $service->registerBirth([
                'full_name' => $v['full_name'],
                'full_name_local' => $blank($v['full_name_local']),
                'gender' => $v['gender'],
                'date_of_birth' => $v['date_of_birth'],
                'relation_to_head' => $v['relation_to_head'],
            ], [
                'household_id' => $v['household_id'],
                'father_id' => $v['father_id'],
                'mother_id' => $v['mother_id'],
                'place_of_birth' => $blank($v['place_of_birth']),
                'time_of_birth' => $blank($v['time_of_birth']),
                'informant_name' => $blank($v['informant_name']),
                'registered_on' => $v['registered_on'],
                'notes' => $blank($v['notes']),
            ]);
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return null;
        }

        $this->flashToast(__('registry.births.registered', ['no' => $record->registration_no]));

        return $this->redirectRoute('jamaat.births.show', $record, navigate: true);
    }

    public function render()
    {
        return view('registry.births.form')->title(__('registry.births.create'));
    }
}
