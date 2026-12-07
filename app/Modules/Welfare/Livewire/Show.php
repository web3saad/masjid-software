<?php

namespace App\Modules\Welfare\Livewire;

use App\Core\Audit\AuditLogger;
use App\Core\Files\File;
use App\Core\Files\FileStorage;
use App\Core\Livewire\Concerns\ConfirmsPasswords;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\PaymentMethod;
use App\Modules\Accounting\Livewire\Concerns\AccountingOptions;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Welfare\Enums\WelfareStatus;
use App\Modules\Welfare\Models\WelfareRequest;
use App\Modules\Welfare\Services\WelfareService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use AccountingOptions, ConfirmsPasswords, HasToasts, WithFileUploads;

    #[Locked]
    public int $requestId;

    /** Which dialog is open: verify | approve | reject | pay | close (false when none). */
    public mixed $dialog = false;

    public string $comment = '';

    public string $approvedAmount = '';

    public array $payment = [];

    public $attachment = null;

    public function mount(WelfareRequest $welfare, AuditLogger $audit): void
    {
        Gate::authorize('welfare.view');

        if ($welfare->is_confidential) {
            Gate::authorize('welfare.confidential');
            $audit->record('viewed_confidential', $welfare);
        }

        $this->requestId = $welfare->id;
    }

    #[Computed]
    public function request(): WelfareRequest
    {
        return WelfareRequest::with(['applicant.household', 'household.head', 'payments.transaction', 'approvals.actor'])->findOrFail($this->requestId);
    }

    #[Computed]
    public function amounts(): array
    {
        $service = app(WelfareService::class);

        return ['paid' => $service->paid($this->request), 'remaining' => $this->request->approved_amount !== null ? $service->remaining($this->request) : null];
    }

    #[Computed]
    public function attachments()
    {
        return $this->request->files()->latest()->get();
    }

    #[Computed]
    public function options(): array
    {
        return ['accounts' => $this->accountOptions(), 'funds' => $this->fundOptions(), 'categories' => $this->expenseCategoryOptions()];
    }

    public function open(string $dialog): void
    {
        abort_unless(in_array($dialog, ['verify', 'approve', 'reject', 'pay', 'close'], true), 404);

        $this->resetValidation();
        $this->comment = '';
        $this->approvedAmount = (string) $this->request->requested_amount;
        $this->payment = [
            'financial_account_id' => FinancialAccount::where('is_active', true)->orderBy('id')->value('id'),
            'fund_id' => null,
            'expense_category_id' => ExpenseCategory::where('code', 'community_welfare')->value('id'),
            'amount' => (string) ($this->amounts['remaining'] ?? ''),
            'paid_on' => now()->toDateString(),
            'payment_method' => 'cash',
            'reference_no' => '',
        ];
        $this->dialog = $dialog;
    }

    public function verify(WelfareService $service): void
    {
        Gate::authorize('welfare.manage');
        $this->validate(['comment' => ['nullable', 'string', 'max:2000']]);
        $this->run(fn () => $service->startVerification($this->request, $this->comment ?: null), __('welfare.messages.verifying'));
    }

    public function approve(WelfareService $service): void
    {
        Gate::authorize('welfare.approve');
        $this->validate(['approvedAmount' => ['required', 'numeric', 'min:1']], [], ['approvedAmount' => __('welfare.fields.approved_amount')]);
        $this->run(fn () => $service->approve($this->request, $this->approvedAmount, $this->comment ?: null), __('welfare.messages.approved'));
    }

    public function reject(WelfareService $service): void
    {
        Gate::authorize('welfare.approve');
        $this->validate(['comment' => ['required', 'string', 'min:3', 'max:500']], [], ['comment' => __('common.labels.reason')]);
        $this->run(fn () => $service->reject($this->request, $this->comment), __('welfare.messages.rejected'));
    }

    public function close(WelfareService $service): void
    {
        Gate::authorize('welfare.approve');
        $this->run(fn () => $service->close($this->request, $this->comment ?: null), __('welfare.messages.closed'));
    }

    public function pay(WelfareService $service): void
    {
        Gate::authorize('welfare.approve');
        Gate::authorize('accounts.record');

        $data = $this->validate([
            'payment.financial_account_id' => ['required', 'integer', Rule::exists('financial_accounts', 'id')],
            'payment.fund_id' => ['required', 'integer', Rule::exists('funds', 'id')],
            'payment.expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')],
            'payment.amount' => ['required', 'numeric', 'min:0.01'],
            'payment.paid_on' => ['required', 'date', 'before_or_equal:today'],
            'payment.payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment.reference_no' => ['nullable', 'string', 'max:60'],
        ], [], [
            'payment.financial_account_id' => __('accounting.fields.account'),
            'payment.fund_id' => __('accounting.fields.fund'),
            'payment.expense_category_id' => __('common.labels.category'),
            'payment.amount' => __('common.labels.amount'),
        ])['payment'];

        if (! $this->ensurePasswordConfirmed()) {
            return;
        }

        $this->run(fn () => $service->pay($this->request, $data), __('welfare.messages.paid'));
    }

    public function uploadAttachment(FileStorage $files): void
    {
        Gate::authorize('welfare.manage');
        $this->validate(['attachment' => ['required', 'file', 'mimes:'.FileStorage::DOCUMENT_MIMES, 'max:10240']], [], ['attachment' => __('accounting.fields.attachment')]);

        $files->store($this->attachment, $this->request, 'welfare', 'supporting_document');
        $this->reset('attachment');
        unset($this->attachments);
    }

    public function deleteAttachment(int $fileId, FileStorage $files): void
    {
        Gate::authorize('welfare.manage');
        $files->delete(File::query()->whereMorphedTo('fileable', $this->request)->findOrFail($fileId));
        unset($this->attachments);
    }

    private function run(callable $action, string $message): void
    {
        try {
            $action();
            $this->dialog = false;
            $this->toast($message);
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        unset($this->request, $this->amounts);
    }

    public function render()
    {
        return view('welfare.show', ['statuses' => WelfareStatus::class])->title($this->request->request_no);
    }
}
