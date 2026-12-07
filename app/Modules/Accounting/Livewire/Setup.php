<?php

namespace App\Modules\Accounting\Livewire;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Accounting\Enums\AccountType;
use App\Modules\Accounting\Enums\FundType;
use App\Modules\Accounting\Enums\TransactionType;
use App\Modules\Accounting\Livewire\Concerns\AccountingOptions;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Accounting\Services\TransactionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Accounts, funds, categories and opening balances. */
class Setup extends Component
{
    use AccountingOptions, HasToasts;

    #[Url(except: 'accounts')]
    public string $tab = 'accounts';

    /** account | fund | income | expense */
    #[Locked]
    public ?string $editing = null;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [];

    // Opening balance
    public ?int $ob_account = null;

    public ?int $ob_fund = null;

    public string $ob_amount = '';

    public string $ob_date = '';

    public function mount(): void
    {
        Gate::authorize('accounts.setup');
        $this->ob_date = now()->toDateString();
    }

    #[Computed]
    public function records(): array
    {
        return [
            'accounts' => FinancialAccount::query()->orderBy('id')->get(),
            'funds' => Fund::query()->with('payableCategories')->orderBy('id')->get(),
            'income' => IncomeCategory::query()->with('defaultFund')->orderBy('sort_order')->get(),
            'expense' => ExpenseCategory::query()->orderBy('sort_order')->get(),
            'openings' => Transaction::query()->where('type', TransactionType::OpeningBalance)->with(['account', 'fund'])->latest('id')->get(),
        ];
    }

    #[Computed]
    public function selectOptions(): array
    {
        return [
            'accounts' => $this->accountOptions(),
            'funds' => $this->fundOptions(),
            'expense' => ExpenseCategory::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->name])->all(),
        ];
    }

    public function edit(string $type, ?int $id = null): void
    {
        Gate::authorize('accounts.setup');
        abort_unless(in_array($type, ['account', 'fund', 'income', 'expense'], true), 404);

        $this->editing = $type;
        $this->editingId = $id;
        $this->resetValidation();

        $model = $id ? $this->modelFor($type)::findOrFail($id) : null;

        $this->form = match ($type) {
            'account' => [
                'name' => $model?->name ?? '', 'type' => $model?->type->value ?? 'cash', 'bank_name' => $model?->bank_name ?? '',
                'account_number_last4' => $model?->account_number_last4 ?? '', 'ifsc' => $model?->ifsc ?? '', 'is_active' => $model?->is_active ?? true,
            ],
            'fund' => $this->translatable($model) + [
                'code' => $model?->code ?? '', 'type' => $model?->type->value ?? 'restricted', 'description' => $model?->description ?? '',
                'is_active' => $model?->is_active ?? true, 'categories' => $model ? $model->payableCategories->pluck('id')->map(fn ($v) => (string) $v)->all() : [],
            ],
            'income' => $this->translatable($model) + [
                'code' => $model?->code ?? '', 'default_fund_id' => $model?->default_fund_id, 'is_contribution' => $model?->is_contribution ?? false,
                'is_active' => $model?->is_active ?? true, 'sort_order' => $model?->sort_order ?? 0,
            ],
            'expense' => $this->translatable($model) + [
                'code' => $model?->code ?? '', 'requires_approval' => $model?->requires_approval ?? true,
                'is_active' => $model?->is_active ?? true, 'sort_order' => $model?->sort_order ?? 0,
            ],
        };
    }

    public function save(): void
    {
        Gate::authorize('accounts.setup');

        $type = $this->editing;
        $id = $this->editingId;
        $names = ['form.name_en' => ['required', 'string', 'max:100'], 'form.name_kn' => ['nullable', 'string', 'max:100'], 'form.name_ml' => ['nullable', 'string', 'max:100']];

        $rules = match ($type) {
            'account' => [
                'form.name' => ['required', 'string', 'max:100'],
                'form.type' => ['required', Rule::enum(AccountType::class)],
                'form.bank_name' => ['nullable', 'string', 'max:100'],
                'form.account_number_last4' => ['nullable', 'digits:4'],
                'form.ifsc' => ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/i'],
                'form.is_active' => ['boolean'],
            ],
            'fund' => $names + [
                'form.code' => ['required', 'alpha_dash', 'max:30', Rule::unique('funds', 'code')->ignore($id)],
                'form.type' => ['required', Rule::enum(FundType::class)],
                'form.description' => ['nullable', 'string', 'max:1000'],
                'form.is_active' => ['boolean'],
                'form.categories' => ['array'],
                'form.categories.*' => ['integer', Rule::exists('expense_categories', 'id')],
            ],
            'income' => $names + [
                'form.code' => ['required', 'alpha_dash', 'max:40', Rule::unique('income_categories', 'code')->ignore($id)],
                'form.default_fund_id' => ['required', 'integer', Rule::exists('funds', 'id')],
                'form.is_contribution' => ['boolean'],
                'form.is_active' => ['boolean'],
                'form.sort_order' => ['integer', 'min:0'],
            ],
            'expense' => $names + [
                'form.code' => ['required', 'alpha_dash', 'max:40', Rule::unique('expense_categories', 'code')->ignore($id)],
                'form.requires_approval' => ['boolean'],
                'form.is_active' => ['boolean'],
                'form.sort_order' => ['integer', 'min:0'],
            ],
        };

        $v = $this->validate($rules, [], ['form.name' => __('common.labels.name'), 'form.name_en' => __('areas.fields.name_en'), 'form.code' => __('common.labels.code')])['form'];

        if (isset($v['name_en'])) {
            $v['name'] = array_filter(['en' => $v['name_en'], 'kn' => $v['name_kn'] ?: null, 'ml' => $v['name_ml'] ?: null]);
            unset($v['name_en'], $v['name_kn'], $v['name_ml']);
        }

        if (isset($v['code'])) {
            $v['code'] = Str::lower($v['code']);
        }

        if ($type === 'fund') {
            $v['code'] = Str::upper($v['code']);
        }

        $categories = $v['categories'] ?? null;
        unset($v['categories']);
        $v = array_map(fn ($value) => $value === '' ? null : $value, $v);

        $class = $this->modelFor($type);
        $model = $id ? $class::findOrFail($id) : new $class;

        if ($model->exists && ($model->is_system ?? false)) {
            unset($v['code']);
        }

        $model->fill($v)->save();

        if ($type === 'fund' && $categories !== null) {
            $model->payableCategories()->sync($categories);
        }

        $this->editing = null;
        unset($this->records, $this->selectOptions);
        $this->toast(__('accounting.setup.saved'));
    }

    public function addOpeningBalance(TransactionService $service): void
    {
        Gate::authorize('accounts.setup');

        $this->validate([
            'ob_account' => ['required', 'integer', Rule::exists('financial_accounts', 'id')],
            'ob_fund' => ['required', 'integer', Rule::exists('funds', 'id')],
            'ob_amount' => ['required', 'numeric', 'min:0.01'],
            'ob_date' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['ob_account' => __('accounting.fields.account'), 'ob_fund' => __('accounting.fields.fund'), 'ob_amount' => __('common.labels.amount')]);

        try {
            $service->recordOpeningBalance(['financial_account_id' => $this->ob_account, 'fund_id' => $this->ob_fund, 'amount' => $this->ob_amount, 'transaction_date' => $this->ob_date]);
            $this->reset('ob_amount');
            unset($this->records);
            $this->toast(__('accounting.setup.opening_saved'));
        } catch (BusinessRuleException $e) {
            $this->addError('ob_amount', $e->getMessage());
        }
    }

    /** @return class-string<Model> */
    private function modelFor(string $type): string
    {
        return ['account' => FinancialAccount::class, 'fund' => Fund::class, 'income' => IncomeCategory::class, 'expense' => ExpenseCategory::class][$type];
    }

    private function translatable($model): array
    {
        return [
            'name_en' => $model ? (string) $model->getTranslation('name', 'en', false) : '',
            'name_kn' => $model ? (string) $model->getTranslation('name', 'kn', false) : '',
            'name_ml' => $model ? (string) $model->getTranslation('name', 'ml', false) : '',
        ];
    }

    public function render()
    {
        return view('accounting.setup')->title(__('accounting.setup.title'));
    }
}
