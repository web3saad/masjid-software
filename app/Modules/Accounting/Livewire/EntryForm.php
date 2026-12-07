<?php

namespace App\Modules\Accounting\Livewire;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\PaymentMethod;
use App\Modules\Accounting\Livewire\Concerns\AccountingOptions;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Services\ContributionDueService;
use App\Modules\Accounting\Services\TransactionService;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Record income, an expense or a transfer. Subclasses fix $kind.
 */
abstract class EntryForm extends Component
{
    use AccountingOptions, HasToasts, LooksUpRecords;

    /** income | expense | transfer */
    protected string $kind;

    public string $transaction_date = '';

    public string $amount = '';

    public ?int $financial_account_id = null;

    public ?int $to_account_id = null;

    public ?int $fund_id = null;

    public ?int $to_fund_id = null;

    public ?int $category_id = null;

    public string $payment_method = 'cash';

    public string $reference_no = '';

    #[Url(as: 'household')]
    public ?int $household_id = null;

    public ?int $resident_id = null;

    public string $party_name = '';

    public string $description = '';

    /** transfer only: account | fund */
    public string $transferType = 'account';

    public function mount(): void
    {
        Gate::authorize($this->kind === 'transfer' ? 'accounts.transfer' : 'accounts.record');

        $this->transaction_date = now()->toDateString();
        $this->financial_account_id = FinancialAccount::query()->where('is_active', true)->orderBy('id')->value('id');

        if ($this->kind === 'income' && $this->household_id) {
            $this->category_id = IncomeCategory::where('is_contribution', true)->where('is_active', true)->value('id');
            $this->categoryChanged();
        }
    }

    public function updatedCategoryId(): void
    {
        $this->categoryChanged();
    }

    private function categoryChanged(): void
    {
        if ($this->kind === 'income' && $this->category_id) {
            $this->fund_id = IncomeCategory::find($this->category_id)?->default_fund_id ?? $this->fund_id;
        }
    }

    #[Computed]
    public function options(): array
    {
        return [
            'accounts' => $this->accountOptions(),
            'funds' => $this->fundOptions(),
            'categories' => match ($this->kind) {
                'income' => $this->incomeCategoryOptions(),
                'expense' => $this->expenseCategoryOptions(),
                default => [],
            },
        ];
    }

    #[Computed]
    public function outstanding(): ?string
    {
        return $this->household_id ? app(ContributionDueService::class)->outstanding($this->household_id) : null;
    }

    protected function rules(): array
    {
        $rules = [
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'financial_account_id' => ['required', 'integer', Rule::exists('financial_accounts', 'id')],
            'fund_id' => ['required', 'integer', Rule::exists('funds', 'id')],
            'description' => [$this->kind === 'income' ? 'nullable' : 'required', 'string', 'max:500'],
        ];

        if ($this->kind === 'transfer') {
            return $rules + [
                'transferType' => ['required', Rule::in(['account', 'fund'])],
                'to_account_id' => [Rule::requiredIf($this->transferType === 'account'), 'nullable', 'integer', 'different:financial_account_id', Rule::exists('financial_accounts', 'id')],
                'to_fund_id' => [Rule::requiredIf($this->transferType === 'fund'), 'nullable', 'integer', 'different:fund_id', Rule::exists('funds', 'id')],
            ];
        }

        return $rules + [
            'category_id' => ['required', 'integer', Rule::exists($this->kind === 'income' ? 'income_categories' : 'expense_categories', 'id')],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'household_id' => ['nullable', 'integer', Rule::exists('households', 'id')],
            'resident_id' => ['nullable', 'integer', Rule::exists('residents', 'id')],
            'party_name' => ['nullable', 'string', 'max:150'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'amount' => __('common.labels.amount'),
            'financial_account_id' => __('accounting.fields.account'),
            'to_account_id' => __('accounting.fields.to_account'),
            'fund_id' => __('accounting.fields.fund'),
            'to_fund_id' => __('accounting.fields.to_fund'),
            'category_id' => __('common.labels.category'),
            'description' => __('common.labels.description'),
        ];
    }

    public function save(TransactionService $service)
    {
        Gate::authorize($this->kind === 'transfer' ? 'accounts.transfer' : 'accounts.record');

        $v = $this->validate();
        $data = [
            'transaction_date' => $v['transaction_date'],
            'amount' => $v['amount'],
            'financial_account_id' => $v['financial_account_id'],
            'fund_id' => $v['fund_id'],
            'description' => $v['description'] ?? '',
            'payment_method' => $v['payment_method'] ?? 'cash',
            'reference_no' => ($v['reference_no'] ?? '') ?: null,
            'household_id' => $v['household_id'] ?? null,
            'resident_id' => $v['resident_id'] ?? null,
            'party_name' => ($v['party_name'] ?? '') ?: null,
        ];

        try {
            $transaction = match ($this->kind) {
                'income' => $service->recordIncome($data + ['income_category_id' => $v['category_id'], 'description' => $data['description'] ?: (string) IncomeCategory::find($v['category_id'])?->name]),
                'expense' => $service->recordExpense($data + ['expense_category_id' => $v['category_id']]),
                'transfer' => $this->transferType === 'account'
                    ? $service->recordAccountTransfer($data + ['to_account_id' => $v['to_account_id']])
                    : $service->recordFundTransfer($data + ['to_fund_id' => $v['to_fund_id']]),
            };
        } catch (BusinessRuleException $e) {
            $this->addError('amount', $e->getMessage());

            return null;
        }

        $this->flashToast($transaction->voucher_no
            ? __('accounting.messages.posted', ['no' => $transaction->voucher_no])
            : __('accounting.messages.submitted'));

        return $this->redirectRoute('jamaat.accounts.transactions.show', $transaction, navigate: true);
    }

    public function render()
    {
        $title = __('accounting.forms.'.$this->kind);
        $household = $this->household_id ? Household::with('head')->find($this->household_id) : null;
        $resident = $this->resident_id ? Resident::find($this->resident_id) : null;

        return view('accounting.entry-form', ['title' => $title, 'kind' => $this->kind, 'household' => $household, 'resident' => $resident])->title($title);
    }
}
