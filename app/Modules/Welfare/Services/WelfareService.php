<?php

namespace App\Modules\Welfare\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Notifications\Notifier;
use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Core\Workflow\ApprovalRecord;
use App\Modules\Accounting\Services\TransactionService;
use App\Modules\Community\Models\Resident;
use App\Modules\Welfare\Enums\WelfareStatus;
use App\Modules\Welfare\Models\WelfarePayment;
use App\Modules\Welfare\Models\WelfareRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Welfare requests: submitted → under verification → approved / rejected → (partially) paid → closed.
 * Payments are posted as expenses through TransactionService, so the books always match.
 */
class WelfareService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly AuditLogger $audit,
        private readonly TransactionService $transactions,
    ) {}

    /**
     * @param  array<string, mixed>  $data  applicant_resident_id, category, requested_amount, description, is_confidential
     */
    public function create(array $data): WelfareRequest
    {
        return DB::transaction(function () use ($data): WelfareRequest {
            $applicant = Resident::findOrFail($data['applicant_resident_id']);

            if (! $applicant->household_id) {
                throw BusinessRuleException::because('welfare.errors.no_household');
            }

            $year = now()->year;
            $request = WelfareRequest::create($data + [
                'household_id' => $applicant->household_id,
                'request_no' => $this->sequences->next("welfare.{$year}", "WLF/{$year}/", 4),
                'status' => WelfareStatus::Submitted,
            ]);

            $this->trail($request, 'submitted', null, WelfareStatus::Submitted);

            app(Notifier::class)->toPermission('welfare.approve', 'welfare_submitted',
                ['no' => $request->request_no], route('jamaat.welfare.show', $request), except: auth()->id(), icon: 'hand-heart');

            return $request;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(WelfareRequest $request, array $data): WelfareRequest
    {
        if (! in_array($request->status, WelfareRequest::OPEN_STATUSES, true)) {
            throw BusinessRuleException::because('welfare.errors.locked');
        }

        if (isset($data['applicant_resident_id'])) {
            $data['household_id'] = Resident::findOrFail($data['applicant_resident_id'])->household_id
                ?? throw BusinessRuleException::because('welfare.errors.no_household');
        }

        $request->update($data);

        return $request;
    }

    public function startVerification(WelfareRequest $request, ?string $notes = null): WelfareRequest
    {
        return $this->move($request, [WelfareStatus::Submitted], WelfareStatus::UnderVerification, [
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'verification_notes' => $notes,
        ], 'verified', $notes);
    }

    public function approve(WelfareRequest $request, string $amount, ?string $comment = null): WelfareRequest
    {
        $amount = number_format((float) $amount, 2, '.', '');

        if (bccomp($amount, '0', 2) <= 0) {
            throw BusinessRuleException::because('accounting.errors.amount_positive');
        }

        if (bccomp($amount, (string) $request->requested_amount, 2) > 0) {
            throw BusinessRuleException::because('welfare.errors.more_than_requested');
        }

        return $this->move($request, WelfareRequest::OPEN_STATUSES, WelfareStatus::Approved, [
            'approved_amount' => $amount,
            'decided_by' => Auth::id(),
            'decided_at' => now(),
        ], 'approved', $comment);
    }

    public function reject(WelfareRequest $request, string $reason): WelfareRequest
    {
        return $this->move($request, WelfareRequest::OPEN_STATUSES, WelfareStatus::Rejected, [
            'rejection_reason' => $reason,
            'decided_by' => Auth::id(),
            'decided_at' => now(),
        ], 'rejected', $reason);
    }

    public function close(WelfareRequest $request, ?string $comment = null): WelfareRequest
    {
        return $this->move($request, [WelfareStatus::Approved, WelfareStatus::PartiallyPaid, WelfareStatus::Paid], WelfareStatus::Closed, [], 'closed', $comment);
    }

    public function remaining(WelfareRequest $request): string
    {
        return bcsub((string) ($request->approved_amount ?? '0'), $this->paid($request), 2);
    }

    public function paid(WelfareRequest $request): string
    {
        return bcadd((string) ($request->payments()->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))->sum('amount') ?: '0'), '0', 2);
    }

    /**
     * Pays (part of) the approved amount as a posted expense.
     *
     * @param  array<string, mixed>  $data  financial_account_id, fund_id, expense_category_id, amount, paid_on, payment_method, reference_no
     */
    public function pay(WelfareRequest $request, array $data): WelfarePayment
    {
        return DB::transaction(function () use ($request, $data): WelfarePayment {
            $request = WelfareRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (! in_array($request->status, [WelfareStatus::Approved, WelfareStatus::PartiallyPaid], true)) {
                throw BusinessRuleException::because('welfare.errors.not_payable');
            }

            $amount = number_format((float) $data['amount'], 2, '.', '');
            $remaining = $this->remaining($request);

            if (bccomp($amount, $remaining, 2) > 0) {
                throw BusinessRuleException::because('welfare.errors.more_than_remaining', ['amount' => money($remaining)]);
            }

            $request->loadMissing('applicant');

            $transaction = $this->transactions->recordExpense([
                'financial_account_id' => $data['financial_account_id'],
                'fund_id' => $data['fund_id'],
                'expense_category_id' => $data['expense_category_id'],
                'amount' => $amount,
                'transaction_date' => $data['paid_on'],
                'payment_method' => $data['payment_method'] ?? 'cash',
                'reference_no' => $data['reference_no'] ?? null,
                'household_id' => $request->household_id,
                'resident_id' => $request->applicant_resident_id,
                // A confidential request does not put the beneficiary's name in the books.
                'party_name' => $request->is_confidential ? null : $request->applicant->full_name,
                'description' => __('welfare.payment_description', ['no' => $request->request_no]),
            ], forcePost: true);

            $payment = $request->payments()->create([
                'transaction_id' => $transaction->id,
                'amount' => $amount,
                'paid_on' => $data['paid_on'],
            ]);

            $status = bccomp($this->remaining($request), '0', 2) <= 0 ? WelfareStatus::Paid : WelfareStatus::PartiallyPaid;
            $from = $request->status;
            $request->update(['status' => $status]);
            $this->trail($request, 'paid', $from, $status, $transaction->voucher_no);
            $this->audit->record('paid', $request, null, ['amount' => $amount, 'voucher_no' => $transaction->voucher_no]);

            return $payment;
        });
    }

    /**
     * @param  list<WelfareStatus>  $allowedFrom
     * @param  array<string, mixed>  $changes
     */
    private function move(WelfareRequest $request, array $allowedFrom, WelfareStatus $to, array $changes, string $event, ?string $comment): WelfareRequest
    {
        return DB::transaction(function () use ($request, $allowedFrom, $to, $changes, $event, $comment): WelfareRequest {
            $request = WelfareRequest::query()->lockForUpdate()->findOrFail($request->id);
            $from = $request->status;

            if (! in_array($from, $allowedFrom, true)) {
                throw BusinessRuleException::because('welfare.errors.transition', ['from' => $from->label(), 'to' => $to->label()]);
            }

            $request->update(['status' => $to] + $changes);
            $this->trail($request, $event, $from, $to, $comment);
            $this->audit->record($event, $request, ['status' => $from->value], ['status' => $to->value], $comment);

            return $request;
        });
    }

    private function trail(WelfareRequest $request, string $action, ?WelfareStatus $from, WelfareStatus $to, ?string $comment = null): void
    {
        ApprovalRecord::create([
            'approvable_type' => $request->getMorphClass(),
            'approvable_id' => $request->id,
            'action' => $action,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'comment' => $comment,
            'acted_by' => Auth::id() ?? $request->created_by,
            'acted_at' => now(),
        ]);
    }
}
