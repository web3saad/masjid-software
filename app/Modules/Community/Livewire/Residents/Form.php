<?php

namespace App\Modules\Community\Livewire\Residents;

use App\Core\Files\FileStorage;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Enums\MaritalStatus;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Enums\Residence;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Services\DuplicateResidentDetector;
use App\Modules\Community\Services\ResidentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Form extends Component
{
    use HasToasts, LooksUpRecords, WithFileUploads;

    #[Locked]
    public ?int $residentId = null;

    #[Url(as: 'household')]
    public ?int $household_id = null;

    public bool $is_member = true;

    public string $relation_to_head = '';

    public string $full_name = '';

    public string $full_name_local = '';

    public string $gender = 'male';

    public string $date_of_birth = '';

    public bool $dob_is_approximate = false;

    public string $father_name = '';

    public string $mother_name = '';

    public string $spouse_name = '';

    public string $marital_status = '';

    public string $mobile = '';

    public string $alt_mobile = '';

    public string $email = '';

    public string $address = '';

    public string $occupation = '';

    public string $education = '';

    public string $residence = 'india';

    public string $registration_date = '';

    public string $notes = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    /** Possible duplicates found on save; the user must confirm to continue. */
    public array $duplicates = [];

    public bool $confirmNotDuplicate = false;

    public function mount(?Resident $resident = null): void
    {
        Gate::authorize('residents.manage');

        $this->registration_date = now()->toDateString();

        if ($resident?->exists) {
            $this->residentId = $resident->id;
            $this->household_id = $resident->household_id;
            $this->is_member = $resident->is_member;
            $this->relation_to_head = (string) $resident->relation_to_head?->value;
            $this->gender = $resident->gender->value;
            $this->marital_status = (string) $resident->marital_status?->value;
            $this->residence = $resident->residence?->value ?? Residence::India->value;
            $this->date_of_birth = (string) $resident->date_of_birth?->toDateString();
            $this->dob_is_approximate = $resident->dob_is_approximate;
            $this->registration_date = $resident->registration_date->toDateString();
            $this->fill(array_map(fn ($v) => (string) $v, $resident->only([
                'full_name', 'full_name_local', 'father_name', 'mother_name', 'spouse_name', 'mobile', 'alt_mobile',
                'email', 'address', 'occupation', 'education', 'notes',
            ])));
        } elseif ($this->household_id && ! Household::whereKey($this->household_id)->exists()) {
            $this->household_id = null;
        }
    }

    protected function rules(): array
    {
        return [
            'household_id' => [Rule::requiredIf($this->is_member && ! $this->residentId), 'nullable', 'integer', Rule::exists('households', 'id')],
            'is_member' => ['boolean'],
            'relation_to_head' => ['nullable', Rule::enum(RelationToHead::class)],
            'full_name' => ['required', 'string', 'max:150'],
            'full_name_local' => ['nullable', 'string', 'max:150'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'dob_is_approximate' => ['boolean'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'spouse_name' => ['nullable', 'string', 'max:150'],
            'marital_status' => ['nullable', Rule::enum(MaritalStatus::class)],
            'mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'alt_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'education' => ['nullable', 'string', 'max:120'],
            'residence' => ['required', Rule::enum(Residence::class)],
            'registration_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:'.FileStorage::IMAGE_MIMES, 'max:5120'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'household_id' => __('residents.fields.household'),
            'full_name' => __('residents.fields.full_name'),
            'mobile' => __('residents.fields.mobile'),
            'alt_mobile' => __('residents.fields.alt_mobile'),
            'date_of_birth' => __('residents.fields.date_of_birth'),
        ];
    }

    public function updatedFullName(): void
    {
        $this->duplicates = [];
        $this->confirmNotDuplicate = false;
    }

    public function save(ResidentService $service, DuplicateResidentDetector $detector)
    {
        Gate::authorize('residents.manage');

        $v = $this->validate();

        if (! $this->confirmNotDuplicate) {
            $matches = $detector->find($v['full_name'], $v['date_of_birth'] ?: null, $v['mobile'] ?: null, $v['father_name'] ?: null, $this->residentId);

            if ($matches->isNotEmpty()) {
                $this->duplicates = $matches->map(fn (Resident $r) => [
                    'id' => $r->id, 'name' => $r->full_name, 'code' => $r->code,
                    'household' => $r->household?->code, 'dob' => $r->date_of_birth?->format('d-m-Y'), 'father' => $r->father_name,
                ])->all();

                return null;
            }
        }

        $data = collect($v)->except(['photo'])->map(fn ($value) => $value === '' ? null : $value)->all();
        $data['is_member'] = (bool) $v['is_member'] && ! empty($v['household_id']);

        if ($this->residentId) {
            $resident = $service->update(Resident::findOrFail($this->residentId), $data, $this->photo);
            $this->flashToast(__('residents.messages.updated'));
        } else {
            $resident = $service->register($data, $this->photo, $this->confirmNotDuplicate && $this->duplicates !== []);
            $this->flashToast(__('residents.messages.created', ['code' => $resident->code]));
        }

        return $this->redirectRoute('jamaat.residents.show', $resident, navigate: true);
    }

    public function render()
    {
        $title = $this->residentId ? __('residents.edit_title') : __('residents.create_title');
        $household = $this->household_id ? Household::with('head')->find($this->household_id) : null;

        return view('community.residents.form', ['title' => $title, 'household' => $household])->title($title);
    }
}
