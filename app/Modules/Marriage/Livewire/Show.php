<?php

namespace App\Modules\Marriage\Livewire;

use App\Core\Files\FileStorage;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Marriage\Enums\MarriageSide;
use App\Modules\Marriage\Enums\MarriageStatus;
use App\Modules\Marriage\Enums\VerificationStatus;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Marriage\Services\MarriageService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use HasToasts, WithFileUploads;

    public const DOCUMENT_TYPES = ['id_proof', 'age_proof', 'photo', 'noc', 'divorce_or_death_certificate', 'other'];

    #[Locked]
    public int $marriageId;

    /** Target status awaiting a comment (rejection, documents required). */
    public mixed $pendingStatus = null;

    public string $comment = '';

    public $document = null;

    public string $documentType = 'id_proof';

    public string $documentSide = 'groom';

    public mixed $rejectingDocument = null;

    public string $documentRemarks = '';

    public function mount(MarriageApplication $marriage): void
    {
        Gate::authorize('marriage.view');
        $this->marriageId = $marriage->id;
    }

    #[Computed]
    public function marriage(): MarriageApplication
    {
        return MarriageApplication::with([
            'groom.resident', 'bride.resident', 'witnesses', 'documents.file', 'documents.verifier', 'approver', 'approvals.actor',
        ])->findOrFail($this->marriageId);
    }

    /** @return list<MarriageStatus> next statuses this user may move the application to */
    #[Computed]
    public function actions(): array
    {
        return array_values(array_filter(
            app(MarriageService::class)->nextStatuses($this->marriage),
            fn (MarriageStatus $s) => auth()->user()->can(MarriageService::PERMISSION[$s->value]),
        ));
    }

    #[Computed]
    public function editable(): bool
    {
        return app(MarriageService::class)->isEditable($this->marriage);
    }

    public function moveTo(string $status, MarriageService $service): void
    {
        $target = MarriageStatus::from($status);
        Gate::authorize(MarriageService::PERMISSION[$target->value] ?? 'marriage.approve');

        if (in_array($target, [MarriageStatus::Rejected, MarriageStatus::DocumentsRequired], true) && ! $this->pendingStatus) {
            $this->pendingStatus = $target->value;
            $this->comment = '';

            return;
        }

        if ($this->pendingStatus) {
            $this->validate(['comment' => ['required', 'string', 'min:3', 'max:500']], [], ['comment' => __('common.labels.reason')]);
        }

        try {
            $service->transition($this->marriage, $target, $this->comment ?: null);
            $this->toast(__('marriages.messages.moved', ['status' => $target->label()]));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        $this->pendingStatus = null;
        $this->comment = '';
        $this->refresh();
    }

    public function uploadDocument(MarriageService $service): void
    {
        Gate::authorize('marriage.manage');
        $this->validate([
            'document' => ['required', 'file', 'mimes:'.FileStorage::DOCUMENT_MIMES, 'max:10240'],
            'documentType' => ['required', Rule::in(self::DOCUMENT_TYPES)],
            'documentSide' => ['required', Rule::enum(MarriageSide::class)],
        ], [], ['document' => __('marriages.documents.file')]);

        try {
            $service->addDocument($this->marriage, $this->document, $this->documentType, MarriageSide::from($this->documentSide));
            $this->toast(__('marriages.messages.document_added'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        $this->reset('document');
        $this->refresh();
    }

    public function verifyDocument(int $documentId, MarriageService $service): void
    {
        Gate::authorize('marriage.verify');
        $service->verifyDocument($this->marriage->documents()->findOrFail($documentId), VerificationStatus::Verified);
        $this->refresh();
    }

    public function rejectDocument(MarriageService $service): void
    {
        Gate::authorize('marriage.verify');
        $this->validate(['documentRemarks' => ['required', 'string', 'min:3', 'max:255']], [], ['documentRemarks' => __('common.labels.reason')]);

        $service->verifyDocument($this->marriage->documents()->findOrFail((int) $this->rejectingDocument), VerificationStatus::Rejected, $this->documentRemarks);
        $this->reset('rejectingDocument', 'documentRemarks');
        $this->refresh();
    }

    private function refresh(): void
    {
        unset($this->marriage, $this->actions, $this->editable);
    }

    public function render()
    {
        return view('marriage.show')->title($this->marriage->application_no);
    }
}
