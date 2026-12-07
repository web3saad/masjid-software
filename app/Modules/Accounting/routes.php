<?php

use App\Modules\Accounting\Http\TransactionPrintController;
use App\Modules\Accounting\Livewire\ApprovalQueue;
use App\Modules\Accounting\Livewire\Collections\Index as CollectionIndex;
use App\Modules\Accounting\Livewire\Collections\Monthly as MonthlyCollection;
use App\Modules\Accounting\Livewire\Collections\Show as CollectionShow;
use App\Modules\Accounting\Livewire\Dashboard;
use App\Modules\Accounting\Livewire\ExpenseForm;
use App\Modules\Accounting\Livewire\FinancialYears;
use App\Modules\Accounting\Livewire\IncomeForm;
use App\Modules\Accounting\Livewire\Setup;
use App\Modules\Accounting\Livewire\Transactions\Index as TransactionIndex;
use App\Modules\Accounting\Livewire\Transactions\Show as TransactionShow;
use App\Modules\Accounting\Livewire\TransferForm;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin'])
    ->prefix('jamaat/accounts')
    ->name('jamaat.accounts.')
    ->group(function () {
        Route::livewire('/', Dashboard::class)->middleware('can:accounts.view')->name('dashboard');
        Route::livewire('/transactions', TransactionIndex::class)->middleware('can:accounts.view')->name('transactions.index');
        Route::livewire('/transactions/{transaction}', TransactionShow::class)->middleware('can:accounts.view')->name('transactions.show');
        Route::livewire('/income/create', IncomeForm::class)->middleware('can:accounts.record')->name('income.create');
        Route::livewire('/expenses/create', ExpenseForm::class)->middleware('can:accounts.record')->name('expenses.create');
        Route::livewire('/transfers/create', TransferForm::class)->middleware('can:accounts.transfer')->name('transfers.create');
        Route::livewire('/approvals', ApprovalQueue::class)->middleware('can:accounts.approve')->name('approvals');
        Route::redirect('/dues', '/jamaat/collections')->name('dues'); // old address of the monthly contributions page
        Route::livewire('/setup', Setup::class)->middleware('can:accounts.setup')->name('setup');
        Route::livewire('/years', FinancialYears::class)->middleware('can:accounts.close_year')->name('years');

        Route::middleware(['can:accounts.view', 'doc.locale'])->group(function () {
            Route::get('/transactions/{transaction}/receipt', [TransactionPrintController::class, 'receipt'])->name('receipt');
            Route::get('/transactions/{transaction}/voucher', [TransactionPrintController::class, 'voucher'])->name('voucher');
        });
    });

// Collections: the fixed monthly contribution and one-off (special) collections from households.
Route::middleware(['web', 'auth', 'active', 'password.changed', 'role:jamaat_admin', 'can:accounts.view'])
    ->prefix('jamaat/collections')
    ->name('jamaat.collections.')
    ->group(function () {
        Route::livewire('/', MonthlyCollection::class)->name('monthly');
        Route::livewire('/special', CollectionIndex::class)->name('index');
        Route::livewire('/special/{collection}', CollectionShow::class)->name('show');
    });
