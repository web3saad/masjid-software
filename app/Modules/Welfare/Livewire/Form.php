<?php

namespace App\Modules\Welfare\Livewire;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Models\Resident;
use App\Modules\Welfare\Enums\WelfareCategory;
use App\Modules\Welfare\Models\WelfareRequest;
use App\Modules\Welfare\Services\WelfareService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use HasToasts, LooksUpRecords;

    #[Locked]
    public ?int $requestId = null;

    public ?int $applicant_resident_id = null;

    public string $category = 'financial';

    public string $requested_amount = '';

    public string $description = '';

    public bool $is_confidential = false;

    public function mount(?WelfareRequest $welfare = null): void
    {
        Gate::authorize('welfare.manage');

        if ($welfare?->exists) {
            abort_if($welfare->is_confidential && ! auth()->user()->can('welfare.confidential'), 403);
            abort_unless(in_array($welfare->status, WelfareRequest::OPEN_STATUSES, true), 403);

            $this->requestId = $welfare->id;
            $this->applicant_resident_id = $welfare->applicant_resident_id;
            $this->category = $welfare->category->value;
            $this->requested_amount = (string) $welfare->requested_amount;
            $this->description = $welfare->description;
            $this->is_confidential = $welfare->is_confidential;
        }
    }

    #[Computed]
    public function applicant(): ?Resident
    {
        return $this->applicant_resident_id ? Resident::with('household')->find($this->applicant_resident_id) : null;
    }

    protected function rules(): array
    {
        return [
            'applicant_resident_id' => ['required', 'integer', Rule::exists('residents', 'id')],
            'category' => ['required', Rule::enum(WelfareCategory::class)],
            'requested_amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'is_confidential' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'applicant_resident_id' => __('welfare.fields.applicant'),
            'requested_amount' => __('welfare.fields.requested_amount'),
            'description' => __('common.labels.description'),
        ];
    }

    public function save(WelfareService $service)
    {
        Gate::authorize('welfare.manage');
        $data = $this->validate();

        // Only users who may see confidential requests can mark one confidential.
        if (! auth()->user()->can('welfare.confidential')) {
            $data['is_confidential'] = false;
        }

        try {
            if ($this->requestId) {
                $request = $service->update(WelfareRequest::findOrFail($this->requestId), $data);
                $this->flashToast(__('welfare.messages.updated'));
            } else {
                $request = $service->create($data);
                $this->flashToast(__('welfare.messages.created', ['no' => $request->request_no]));
            }
        } catch (BusinessRuleException $e) {
            $this->addError('applicant_resident_id', $e->getMessage());

            return null;
        }

        return $this->redirectRoute('jamaat.welfare.show', $request, navigate: true);
    }

    public function render()
    {
        $title = $this->requestId ? __('welfare.edit_title') : __('welfare.create_title');

        return view('welfare.form', ['title' => $title])->title($title);
    }
}
