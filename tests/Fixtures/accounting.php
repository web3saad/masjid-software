<?php

use App\Models\User;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Services\CollectionService;
use App\Modules\Accounting\Services\TransactionService;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Facades\Auth;

return function (User $admin, Household $household, Resident $resident): array {
    app(ReferenceDataSeeder::class)->run();
    Auth::login($admin);

    $service = app(TransactionService::class);
    $general = Fund::where('code', 'GENERAL')->firstOrFail();
    $account = FinancialAccount::create(['name' => 'Cash in hand', 'type' => 'cash']);
    $today = now()->toDateString();

    $service->recordOpeningBalance(['financial_account_id' => $account->id, 'fund_id' => $general->id, 'amount' => '10000', 'transaction_date' => $today]);

    $income = $service->recordIncome([
        'financial_account_id' => $account->id,
        'income_category_id' => IncomeCategory::where('code', 'general_donation')->value('id'),
        'household_id' => $household->id,
        'amount' => '500',
        'transaction_date' => $today,
    ]);

    $expense = $service->recordExpense([
        'financial_account_id' => $account->id,
        'fund_id' => $general->id,
        'expense_category_id' => ExpenseCategory::where('code', 'electricity')->value('id'),
        'party_name' => 'Electricity board',
        'amount' => '250',
        'transaction_date' => $today,
    ], forcePost: true);

    $collection = app(CollectionService::class)->create([
        'name' => 'Renovation fund',
        'income_category_id' => IncomeCategory::where('code', 'general_donation')->value('id'),
        'default_amount' => '500',
    ], null);

    return [
        'transaction' => $income->id,
        'collection' => $collection->id,
        'jamaat.accounts.voucher:transaction' => $expense->id,
    ];
};
