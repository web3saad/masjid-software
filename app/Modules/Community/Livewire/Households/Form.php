<?php

namespace App\Modules\Community\Livewire\Households;

use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Services\HouseholdService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use HasToasts;

    #[Locked]
    public ?int $householdId = null;

    public string $house_name = '';

    public string $house_number = '';

    public string $address_line = '';

    public ?int $area_id = null;

    public string $mobile = '';

    public string $registration_date = '';

    public string $monthly_contribution = '';

    public string $notes = '';

    public function mount(?Household $household = null): void
    {
        Gate::authorize('households.manage');

        $this->registration_date = now()->toDateString();

        if ($household?->exists) {
            $this->householdId = $household->id;
            $this->fill(array_map(fn ($v) => (string) $v, $household->only(['house_name', 'house_number', 'address_line', 'mobile', 'notes'])));
            $this->area_id = $household->area_id;
            $this->registration_date = $household->registration_date->toDateString();
            $this->monthly_contribution = (string) ($household->monthly_contribution ?? '');
        }
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->name])->all();
    }

    protected function rules(): array
    {
        return [
            'house_name' => ['required', 'string', 'max:150'],
            'house_number' => ['nullable', 'string', 'max:30'],
            'address_line' => ['required', 'string', 'max:255'],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'registration_date' => ['required', 'date', 'before_or_equal:today'],
            'monthly_contribution' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'address_line' => __('households.fields.address_line'),
            'area_id' => __('households.fields.area'),
            'house_name' => __('households.fields.house_name'),
            'mobile' => __('households.fields.mobile'),
        ];
    }

    public function save(HouseholdService $service)
    {
        Gate::authorize('households.manage');

        $v = $this->validate();
        $data = [
            'house_name' => $v['house_name'],
            'house_number' => $v['house_number'] ?: null,
            'address_line' => $v['address_line'],
            'area_id' => $v['area_id'],
            'mobile' => $v['mobile'] ?: null,
            'registration_date' => $v['registration_date'],
            'monthly_contribution' => $v['monthly_contribution'] !== '' && $v['monthly_contribution'] !== null ? $v['monthly_contribution'] : null,
            'notes' => $v['notes'] ?: null,
        ];

        if ($this->householdId) {
            $household = $service->update(Household::findOrFail($this->householdId), $data);
            $this->flashToast(__('households.messages.updated'));
        } else {
            // The owner is registered as the head of the household; more details can be added on their resident page.
            $head = [
                'full_name' => $v['house_name'],
                'gender' => Gender::Male->value,
                'mobile' => $v['mobile'] ?: null,
            ];
            $household = $service->create($data, $head);
            $this->flashToast(__('households.messages.created', ['code' => $household->code]));
        }

        return $this->redirectRoute('jamaat.households.show', $household, navigate: true);
    }

    public function render()
    {
        $title = $this->householdId ? __('households.edit_title') : __('households.create_title');

        return view('community.households.form', ['title' => $title])->title($title);
    }
}
