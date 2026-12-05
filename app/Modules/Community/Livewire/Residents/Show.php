<?php

namespace App\Modules\Community\Livewire\Residents;

use App\Core\Files\File;
use App\Core\Files\FileStorage;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Services\ResidentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use HasToasts, LooksUpRecords, WithFileUploads;

    public const DOCUMENT_TYPES = ['id_proof', 'address_proof', 'birth_certificate', 'photo_id', 'other'];

    #[Locked]
    public int $residentId;

    // Transfer
    public bool $showTransfer = false;

    public ?int $transferHouseholdId = null;

    public string $transferRelation = '';

    public string $transferDate = '';

    public string $transferReason = '';

    // Status
    public bool $showStatus = false;

    public string $newStatus = '';

    public string $statusDate = '';

    public string $statusReason = '';

    // Documents
    public $document = null;

    public string $documentType = 'id_proof';

    public function mount(Resident $resident): void
    {
        Gate::authorize('residents.view');
        $this->residentId = $resident->id;
        $this->transferDate = $this->statusDate = now()->toDateString();
    }

    #[Computed]
    public function resident(): Resident
    {
        return Resident::with(['household.area', 'household.head', 'photo', 'student', 'teacher', 'deathRecord', 'birthRecord'])->findOrFail($this->residentId);
    }

    #[Computed]
    public function history()
    {
        return $this->resident->history()->with(['fromHousehold:id,code', 'toHousehold:id,code', 'creator:id,name'])->get();
    }

    #[Computed]
    public function documents()
    {
        return Gate::allows('residents.documents')
            ? $this->resident->documents()->where('collection', 'documents')->with('uploader:id,name')->latest()->get()
            : collect();
    }

    public function transfer(ResidentService $service): void
    {
        Gate::authorize('residents.transfer');

        $this->validate([
            'transferHouseholdId' => ['required', 'integer', Rule::exists('households', 'id')],
            'transferRelation' => ['nullable', Rule::enum(RelationToHead::class)],
            'transferDate' => ['required', 'date', 'before_or_equal:today'],
            'transferReason' => ['nullable', 'string', 'max:500'],
        ], [], ['transferHouseholdId' => __('residents.fields.household')]);

        try {
            $service->transfer($this->resident, Household::findOrFail($this->transferHouseholdId), $this->transferRelation ?: null, $this->transferDate, $this->transferReason ?: null);
            $this->showTransfer = false;
            $this->reset('transferHouseholdId', 'transferRelation', 'transferReason');
            unset($this->resident, $this->history);
            $this->toast(__('residents.messages.transferred'));
        } catch (BusinessRuleException $e) {
            $this->addError('transferHouseholdId', $e->getMessage());
        }
    }

    public function changeStatus(ResidentService $service): void
    {
        Gate::authorize('residents.status');

        $this->validate([
            'newStatus' => ['required', Rule::enum(ResidentStatus::class)->except([ResidentStatus::Deceased])],
            'statusDate' => ['required', 'date', 'before_or_equal:today'],
            'statusReason' => ['nullable', 'string', 'max:500'],
        ], [], ['newStatus' => __('common.labels.status')]);

        try {
            $service->changeStatus($this->resident, ResidentStatus::from($this->newStatus), $this->statusDate, $this->statusReason ?: null);
            $this->showStatus = false;
            unset($this->resident, $this->history);
            $this->toast(__('residents.messages.status_changed'));
        } catch (BusinessRuleException $e) {
            $this->addError('newStatus', $e->getMessage());
        }
    }

    public function uploadDocument(FileStorage $files): void
    {
        Gate::authorize('residents.documents');

        $this->validate([
            'document' => ['required', 'file', 'mimes:'.FileStorage::DOCUMENT_MIMES, 'max:10240'],
            'documentType' => ['required', Rule::in(self::DOCUMENT_TYPES)],
        ], [], ['document' => __('residents.documents.file')]);

        $files->store($this->document, $this->resident, 'documents', $this->documentType);
        $this->reset('document');
        unset($this->documents);
        $this->toast(__('residents.messages.document_uploaded'));
    }

    public function deleteDocument(int $fileId, FileStorage $files): void
    {
        Gate::authorize('residents.documents');

        $file = File::query()->whereMorphedTo('fileable', $this->resident)->findOrFail($fileId);
        $files->delete($file);
        unset($this->documents);
        $this->toast(__('residents.messages.document_deleted'));
    }

    public function render()
    {
        return view('community.residents.show')->title($this->resident->full_name);
    }
}
