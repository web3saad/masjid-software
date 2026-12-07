<?php

namespace App\Modules\Marriage\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Files\FileStorage;
use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Core\Workflow\ApprovalRecord;
use App\Modules\Marriage\Enums\MarriageSide;
use App\Modules\Marriage\Enums\MarriageStatus;
use App\Modules\Marriage\Enums\VerificationStatus;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Marriage\Models\MarriageDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Marriage applications: create/edit, the status workflow and documents.
 *
 * The workflow: draft → submitted → under verification ⇄ documents required → approved → completed,
 * with rejection possible before approval and archiving at the end. Completion issues the
 * Jamaat marriage record number (a community record, not a government certificate).
 */
class MarriageService
{
    /** Allowed transitions: from => [to, …]. */
    public const TRANSITIONS = [
        'draft' => ['submitted'],
        'submitted' => ['under_verification', 'rejected'],
        'under_verification' => ['documents_required', 'approved', 'rejected'],
        'documents_required' => ['under_verification', 'rejected'],
        'approved' => ['completed'],
        'completed' => ['archived'],
        'rejected' => ['archived'],
        'archived' => [],
    ];

    /** Which permission each target status needs. */
    public const PERMISSION = [
        'submitted' => 'marriage.manage',
        'under_verification' => 'marriage.verify',
        'documents_required' => 'marriage.verify',
        'approved' => 'marriage.approve',
        'rejected' => 'marriage.approve',
        'completed' => 'marriage.approve',
        'archived' => 'marriage.approve',
    ];

    /** Minimum legal ages in India (Prohibition of Child Marriage Act). */
    public const MIN_AGE = ['groom' => 21, 'bride' => 18];

    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly AuditLogger $audit,
        private readonly FileStorage $files,
    ) {}

    /**
     * @param  array<string, mixed>  $application  nikah details
     * @param  array<string, mixed>  $groom
     * @param  array<string, mixed>  $bride
     * @param  list<array<string, mixed>>  $witnesses
     */
    public function create(array $application, array $groom, array $bride, array $witnesses = []): MarriageApplication
    {
        return DB::transaction(function () use ($application, $groom, $bride, $witnesses): MarriageApplication {
            $year = now()->year;
            $marriage = MarriageApplication::create($application + [
                'application_no' => $this->sequences->next("marriage.{$year}", "MRG/{$year}/", 4),
                'status' => MarriageStatus::Draft,
            ]);

            $marriage->parties()->create($groom + ['side' => MarriageSide::Groom]);
            $marriage->parties()->create($bride + ['side' => MarriageSide::Bride]);
            $this->syncWitnesses($marriage, $witnesses);

            return $marriage;
        });
    }

    /**
     * @param  array<string, mixed>  $application
     * @param  array<string, mixed>  $groom
     * @param  array<string, mixed>  $bride
     * @param  list<array<string, mixed>>  $witnesses
     */
    public function update(MarriageApplication $marriage, array $application, array $groom, array $bride, array $witnesses = []): MarriageApplication
    {
        if (! $this->isEditable($marriage)) {
            throw BusinessRuleException::because('marriages.errors.locked');
        }

        return DB::transaction(function () use ($marriage, $application, $groom, $bride, $witnesses): MarriageApplication {
            $marriage->update($application);
            $marriage->groom()->firstOrFail()->update($groom);
            $marriage->bride()->firstOrFail()->update($bride);
            $this->syncWitnesses($marriage, $witnesses);

            return $marriage;
        });
    }

    public function isEditable(MarriageApplication $marriage): bool
    {
        return in_array($marriage->status, [
            MarriageStatus::Draft, MarriageStatus::Submitted, MarriageStatus::UnderVerification, MarriageStatus::DocumentsRequired,
        ], true);
    }

    /** @return list<MarriageStatus> */
    public function nextStatuses(MarriageApplication $marriage): array
    {
        return array_map(fn ($s) => MarriageStatus::from($s), self::TRANSITIONS[$marriage->status->value]);
    }

    public function transition(MarriageApplication $marriage, MarriageStatus $to, ?string $comment = null): MarriageApplication
    {
        return DB::transaction(function () use ($marriage, $to, $comment): MarriageApplication {
            $marriage = MarriageApplication::query()->lockForUpdate()->findOrFail($marriage->id);
            $from = $marriage->status;

            if (! in_array($to->value, self::TRANSITIONS[$from->value], true)) {
                throw BusinessRuleException::because('marriages.errors.transition', ['from' => $from->label(), 'to' => $to->label()]);
            }

            if (in_array($to, [MarriageStatus::Rejected, MarriageStatus::DocumentsRequired], true) && blank($comment)) {
                throw BusinessRuleException::because('marriages.errors.reason_required');
            }

            $changes = ['status' => $to];

            match ($to) {
                MarriageStatus::Submitted => $changes['submitted_at'] = now(),
                MarriageStatus::Approved => $changes += $this->approvalChanges($marriage),
                MarriageStatus::Rejected => $changes['rejection_reason'] = $comment,
                MarriageStatus::Completed => $changes += $this->completionChanges($marriage),
                default => null,
            };

            $marriage->update($changes);

            ApprovalRecord::create([
                'approvable_type' => $marriage->getMorphClass(),
                'approvable_id' => $marriage->id,
                'action' => $to->value,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'comment' => $comment,
                'acted_by' => Auth::id() ?? $marriage->created_by,
                'acted_at' => now(),
            ]);

            $event = match ($to) {
                MarriageStatus::Submitted => 'submitted',
                MarriageStatus::Approved => 'approved',
                MarriageStatus::Rejected => 'rejected',
                MarriageStatus::Completed => 'completed',
                MarriageStatus::Archived => 'archived',
                MarriageStatus::UnderVerification, MarriageStatus::DocumentsRequired => 'verified',
                default => null,
            };

            if ($event) {
                $this->audit->record($event, $marriage, ['status' => $from->value], ['status' => $to->value], $comment);
            }

            return $marriage;
        });
    }

    public function addDocument(MarriageApplication $marriage, UploadedFile $upload, string $documentType, ?MarriageSide $side = null): MarriageDocument
    {
        if (! $this->isEditable($marriage)) {
            throw BusinessRuleException::because('marriages.errors.locked');
        }

        return DB::transaction(function () use ($marriage, $upload, $documentType, $side): MarriageDocument {
            $file = $this->files->store($upload, $marriage, 'marriage', $documentType);

            return $marriage->documents()->create([
                'side' => $side,
                'document_type' => $documentType,
                'file_id' => $file->id,
                'verification_status' => VerificationStatus::Pending,
            ]);
        });
    }

    public function verifyDocument(MarriageDocument $document, VerificationStatus $status, ?string $remarks = null): void
    {
        if ($status === VerificationStatus::Rejected && blank($remarks)) {
            throw BusinessRuleException::because('marriages.errors.reason_required');
        }

        $document->update([
            'verification_status' => $status,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'remarks' => $remarks,
        ]);
    }

    /** @return array<string, mixed> */
    private function approvalChanges(MarriageApplication $marriage): array
    {
        $marriage->loadMissing(['parties', 'documents']);

        if ($marriage->documents->contains(fn (MarriageDocument $d) => $d->verification_status !== VerificationStatus::Verified)) {
            throw BusinessRuleException::because('marriages.errors.documents_unverified');
        }

        $onDate = $marriage->nikah_date ?? now();

        foreach ($marriage->parties as $party) {
            $min = self::MIN_AGE[$party->side->value] ?? null;

            if ($min && $party->date_of_birth && Carbon::parse($party->date_of_birth)->diffInYears($onDate) < $min) {
                throw BusinessRuleException::because('marriages.errors.under_age', ['side' => $party->side->label(), 'age' => $min]);
            }
        }

        return ['approved_at' => now(), 'approved_by' => Auth::id()];
    }

    /** @return array<string, mixed> */
    private function completionChanges(MarriageApplication $marriage): array
    {
        if (! $marriage->nikah_date || $marriage->nikah_date->isFuture()) {
            throw BusinessRuleException::because('marriages.errors.nikah_not_held');
        }

        $year = $marriage->nikah_date->year;

        return [
            'completed_at' => now(),
            'record_no' => $this->sequences->next("marriage_record.{$year}", "JMR/{$year}/", 4),
        ];
    }

    /** @param list<array<string, mixed>> $witnesses */
    private function syncWitnesses(MarriageApplication $marriage, array $witnesses): void
    {
        $marriage->witnesses()->delete();

        foreach (array_values(array_filter($witnesses, fn ($w) => filled($w['full_name'] ?? null))) as $i => $witness) {
            $marriage->witnesses()->create($witness + ['sort_order' => $i]);
        }
    }
}
