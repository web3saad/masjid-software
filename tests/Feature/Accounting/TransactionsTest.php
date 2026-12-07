<?php

use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Accounting\Enums\TransactionStatus;
use App\Modules\Accounting\Livewire\IncomeForm;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Services\ContributionDueService;
use App\Modules\Accounting\Services\LedgerQuery;
use App\Modules\Accounting\Services\TransactionService;
use App\Modules\Community\Models\Household;
use Carbon\CarbonImmutable;
use Database\Seeders\ReferenceDataSeeder;

beforeEach(function () {
    $this->seed(ReferenceDataSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);

    $this->svc = app(TransactionService::class);
    $this->ledger = app(LedgerQuery::class);
    $this->general = Fund::where('code', 'GENERAL')->first();
    $this->zakat = Fund::where('code', 'ZAKAT')->first();
    $this->cash = FinancialAccount::create(['name' => 'Cash', 'type' => 'cash']);
    $this->bank = FinancialAccount::create(['name' => 'Bank', 'type' => 'bank']);
    $this->today = now()->toDateString();

    $this->income = fn (string $code, string $amount, array $extra = []) => $this->svc->recordIncome($extra + [
        'financial_account_id' => $this->cash->id,
        'income_category_id' => IncomeCategory::where('code', $code)->value('id'),
        'amount' => $amount,
        'transaction_date' => $this->today,
    ]);
    $this->expense = fn (string $code, string $amount, ?Fund $fund = null, bool $force = false) => $this->svc->recordExpense([
        'financial_account_id' => $this->cash->id,
        'fund_id' => ($fund ?? $this->general)->id,
        'expense_category_id' => ExpenseCategory::where('code', $code)->value('id'),
        'party_name' => 'Vendor',
        'amount' => $amount,
        'transaction_date' => $this->today,
    ], $force);
});

function fyLabel(): string
{
    $start = now()->month >= 4 ? now()->year : now()->year - 1;

    return $start.'-'.substr((string) ($start + 1), -2);
}

it('posts income with a gap-free receipt number and a ledger entry', function () {
    $a = ($this->income)('general_donation', '1000');
    $b = ($this->income)('general_donation', '250.50');

    expect($a->status)->toBe(TransactionStatus::Posted)
        ->and($a->voucher_no)->toBe('RCP/'.fyLabel().'/00001')
        ->and($b->voucher_no)->toBe('RCP/'.fyLabel().'/00002')
        ->and($this->ledger->balance($this->cash->id, $this->general->id))->toBe('1250.50');
});

it('puts income in the category default fund', function () {
    ($this->income)('zakat_collection', '800');

    expect($this->ledger->balance($this->cash->id, $this->zakat->id))->toBe('800.00')
        ->and($this->ledger->balance($this->cash->id, $this->general->id))->toBe('0.00');
});

it('refuses an expense larger than the fund balance', function () {
    ($this->income)('general_donation', '100');

    ($this->expense)('electricity', '150', null, true);
})->throws(BusinessRuleException::class);

it('lets zakat pay only its listed categories', function () {
    ($this->income)('zakat_collection', '1000');

    expect(fn () => ($this->expense)('electricity', '100', $this->zakat, true))->toThrow(BusinessRuleException::class);

    $ok = ($this->expense)('community_welfare', '100', $this->zakat, true);
    expect($ok->status)->toBe(TransactionStatus::Posted)
        ->and($this->ledger->balance($this->cash->id, $this->zakat->id))->toBe('900.00');
});

it('refuses to move zakat money to another fund', function () {
    ($this->income)('zakat_collection', '1000');

    $this->svc->recordFundTransfer([
        'financial_account_id' => $this->cash->id, 'fund_id' => $this->zakat->id, 'to_fund_id' => $this->general->id,
        'amount' => '100', 'transaction_date' => $this->today,
    ]);
})->throws(BusinessRuleException::class);

it('sends expenses that need approval to a second administrator', function () {
    ($this->income)('general_donation', '1000');
    $pending = ($this->expense)('maintenance', '300');

    expect($pending->status)->toBe(TransactionStatus::PendingApproval)
        ->and($pending->voucher_no)->toBeNull()
        ->and($this->ledger->balance($this->cash->id, $this->general->id))->toBe('1000.00');

    expect(fn () => $this->svc->approve($pending, $this->admin))->toThrow(BusinessRuleException::class);

    $other = User::factory()->admin()->create();
    $posted = $this->svc->approve($pending, $other);

    expect($posted->status)->toBe(TransactionStatus::Posted)
        ->and($posted->voucher_no)->toBe('VCH/'.fyLabel().'/00001')
        ->and($posted->approved_by)->toBe($other->id)
        ->and($this->ledger->balance($this->cash->id, $this->general->id))->toBe('700.00');
});

it('rejects a pending expense without touching balances', function () {
    ($this->income)('general_donation', '1000');
    $pending = ($this->expense)('maintenance', '300');

    $rejected = $this->svc->reject($pending, User::factory()->admin()->create(), 'Duplicate bill');

    expect($rejected->status)->toBe(TransactionStatus::Rejected)
        ->and($this->ledger->balance($this->cash->id, $this->general->id))->toBe('1000.00');
});

it('transfers between accounts keeping the fund', function () {
    ($this->income)('general_donation', '1000');

    $this->svc->recordAccountTransfer([
        'financial_account_id' => $this->cash->id, 'to_account_id' => $this->bank->id, 'fund_id' => $this->general->id,
        'amount' => '400', 'transaction_date' => $this->today,
    ]);

    expect($this->ledger->balance($this->cash->id, $this->general->id))->toBe('600.00')
        ->and($this->ledger->balance($this->bank->id, $this->general->id))->toBe('400.00');
});

it('reverses a posted transaction with an opposite entry', function () {
    ($this->income)('general_donation', '1000');
    $expense = ($this->expense)('electricity', '200', null, true);

    $reversal = $this->svc->reverse($expense, 'Entered twice');

    expect($reversal->voucher_no)->toBe('REV/'.fyLabel().'/00001')
        ->and($expense->fresh()->status)->toBe(TransactionStatus::Reversed)
        ->and($this->ledger->balance($this->cash->id, $this->general->id))->toBe('1000.00');

    expect(fn () => $this->svc->reverse($expense->fresh(), 'again'))->toThrow(BusinessRuleException::class);
});

it('applies contribution payments to the oldest dues and undoes them on reversal', function () {
    $household = Household::factory()->create(['monthly_contribution' => 200]);
    $dues = app(ContributionDueService::class);

    expect($dues->generate(CarbonImmutable::parse('2026-10-01')))->toBe(1)
        ->and($dues->generate(CarbonImmutable::parse('2026-11-01')))->toBe(1)
        ->and($dues->generate(CarbonImmutable::parse('2026-11-01')))->toBe(0);

    $payment = ($this->income)('monthly_contribution', '300', ['household_id' => $household->id]);

    $oct = ContributionDue::whereDate('period', '2026-10-01')->first();
    $nov = ContributionDue::whereDate('period', '2026-11-01')->first();
    expect($oct->status)->toBe(DueStatus::Paid)
        ->and($nov->status)->toBe(DueStatus::Partial)
        ->and($dues->outstanding($household->id))->toEqual('100.00');

    $this->svc->reverse($payment, 'Cheque bounced');

    expect($oct->fresh()->status)->toBe(DueStatus::Due)
        ->and($nov->fresh()->status)->toBe(DueStatus::Due);
});

it('prints receipts for income only', function () {
    $income = ($this->income)('general_donation', '1000');

    $this->get(route('jamaat.accounts.receipt', $income))->assertOk()->assertSee($income->voucher_no);
    $this->get(route('jamaat.accounts.voucher', $income))->assertNotFound();
});

it('records income through the form', function () {
    Livewire\Livewire::test(IncomeForm::class)
        ->set('financial_account_id', $this->cash->id)
        ->set('category_id', IncomeCategory::where('code', 'general_donation')->value('id'))
        ->set('fund_id', $this->general->id)
        ->set('amount', '750')
        ->set('party_name', 'Anonymous donor')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->ledger->balance($this->cash->id, $this->general->id))->toBe('750.00');
});
