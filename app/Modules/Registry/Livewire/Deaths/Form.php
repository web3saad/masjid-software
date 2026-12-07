<?php

namespace App\Modules\Registry\Livewire\Deaths;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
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

    #[Url(as: 'resident')]
    public ?int $resident_id = null;

    public string $date_of_death = '';

    public string $time_of_death = '';

    public string $place_of_death = '';

    public string $cause_of_death = '';

    public string $burial_date = '';

    public string $burial_place = '';

    public string $grave_reference = '';

    public string $informant_name = '';

    public string $informant_relation = '';

    public string $registered_on = '';

    public string $notes = '';

    public function mount(): void
    {
        Gate::authorize('registry.manage');
        $this->date_of_death = now()->toDateString();
        $this->registered_on = now()->toDateString();
    }

    #[Computed]
    public function resident(): ?Resident
    {
        return $this->resident_id ? Resident::with('household.head')->find($this->resident_id) : null;
    }

    protected function rules(): array
    {
        return [
            'resident_id' => ['required', 'integer', Rule::exists('residents', 'id')],
            'date_of_death' => ['required', 'date', 'before_or_equal:today'],
            'time_of_death' => ['nullable', 'date_format:H:i'],
            'place_of_death' => ['nullable', 'string', 'max:150'],
            'cause_of_death' => ['nullable', 'string', 'max:255'],
            'burial_date' => ['nullable', 'date', 'after_or_equal:date_of_death'],
            'burial_place' => ['nullable', 'string', 'max:150'],
            'grave_reference' => ['nullable', 'string', 'max:50'],
            'informant_name' => ['nullable', 'string', 'max:150'],
            'informant_relation' => ['nullable', 'string', 'max:40'],
            'registered_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:date_of_death'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['resident_id' => __('registry.deaths.deceased')];
    }

    public function save(RegistryService $service)
    {
        Gate::authorize('registry.manage');
        $v = $this->validate();
        $resident = Resident::findOrFail($v['resident_id']);
        unset($v['resident_id']);

        try {
            ['record' => $record, 'wasHead' => $wasHead] = $service->registerDeath($resident, array_map(fn ($x) => $x === '' ? null : $x, $v));
        } catch (BusinessRuleException $e) {
            $this->addError('resident_id', $e->getMessage());

            return null;
        }

        $this->flashToast($wasHead
            ? __('registry.deaths.registered_head', ['no' => $record->registration_no])
            : __('registry.deaths.registered', ['no' => $record->registration_no]));

        return $this->redirectRoute('jamaat.deaths.show', $record, navigate: true);
    }

    public function render()
    {
        return view('registry.deaths.form')->title(__('registry.deaths.create'));
    }
}
