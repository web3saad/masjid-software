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

    public string $post_office = '';

    public string $pin_code = '';

    public string $mobile = '';

    public string $registration_date = '';

    public string $monthly_contribution = '';

    public string $notes = '';

    /** Register the head of household together with the household (create only). */
    public bool $withHead = true;

    public string $head_name = '';

    public string $head_name_local = '';

    public string $head_gender = 'male';

    public string $head_dob = '';

    public string $head_mobile = '';

    public string $head_father_name = '';

    public function mount(?Household $household = null): void
    {
        Gate::authorize('households.manage');

        $this->registration_date = now()->toDateString();

        if ($household?->exists) {
            $this->householdId = $household->id;
            $this->fill(array_map(fn ($v) => (string) $v, $household->only(['house_name', 'house_number', 'address_line', 'post_office', 'pin_code', 'mobile', 'notes'])));
            $this->area_id = $household->area_id;
            $this->registration_date = $household->registration_date->toDateString();
            $this->monthly_contribution = (string) ($household->monthly_contribution ?? '');
            $this->withHead = false;
        }
    }

    #[Computed]
    public function areas(): array
    {
        return Area::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->name])->all();
    }

    protected function rules(): array
    {
        $creatingHead = $this->householdId === null && $this->withHead;

        return [
            'house_name' => ['nullable', 'string', 'max:150'],
            'house_number' => ['nullable', 'string', 'max:30'],
            'address_line' => ['required', 'string', 'max:255'],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'post_office' => ['nullable', 'string', 'max:100'],
            'pin_code' => ['nullable', 'regex:/^\d{6}$/'],
            'mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'registration_date' => ['required', 'date', 'before_or_equal:today'],
            'monthly_contribution' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'head_name' => [Rule::requiredIf($creatingHead), 'nullable', 'string', 'max:150'],
            'head_name_local' => ['nullable', 'string', 'max:150'],
            'head_gender' => [Rule::requiredIf($creatingHead), Rule::enum(Gender::class)],
            'head_dob' => ['nullable', 'date', 'before_or_equal:today'],
            'head_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'head_father_name' => ['nullable', 'string', 'max:150'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'address_line' => __('households.fields.address_line'),
            'area_id' => __('households.fields.area'),
            'head_name' => __('households.fields.head_name'),
            'mobile' => __('households.fields.mobile'),
            'head_mobile' => __('households.fields.mobile'),
            'pin_code' => __('households.fields.pin_code'),
        ];
    }

    public function save(HouseholdService $service)
    {
        Gate::authorize('households.manage');

        $v = $this->validate();
        $data = [
            'house_name' => $v['house_name'] ?: null,
            'house_number' => $v['house_number'] ?: null,
            'address_line' => $v['address_line'],
            'area_id' => $v['area_id'],
            'post_office' => $v['post_office'] ?: null,
            'pin_code' => $v['pin_code'] ?: null,
            'mobile' => $v['mobile'] ?: null,
            'registration_date' => $v['registration_date'],
            'monthly_contribution' => $v['monthly_contribution'] !== '' && $v['monthly_contribution'] !== null ? $v['monthly_contribution'] : null,
            'notes' => $v['notes'] ?: null,
        ];

        if ($this->householdId) {
            $household = $service->update(Household::findOrFail($this->householdId), $data);
            $this->flashToast(__('households.messages.updated'));
        } else {
            $head = $this->withHead ? [
                'full_name' => $v['head_name'],
                'full_name_local' => $v['head_name_local'] ?: null,
                'gender' => $v['head_gender'],
                'date_of_birth' => $v['head_dob'] ?: null,
                'mobile' => $v['head_mobile'] ?: null,
                'father_name' => $v['head_father_name'] ?: null,
            ] : null;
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
