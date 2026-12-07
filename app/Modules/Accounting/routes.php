<?php

use App\Modules\Accounting\Http\TransactionPrintController;
use App\Modules\Accounting\Livewire\ApprovalQueue;
use App\Modules\Accounting\Livewire\Dashboard;
use App\Modules\Accounting\Livewire\Dues\Index as DuesIndex;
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
        Route::livewire('/dues', DuesIndex::class)->middleware('can:accounts.view')->name('dues');
        Route::livewire('/setup', Setup::class)->middleware('can:accounts.setup')->name('setup');
        Route::livewire('/years', FinancialYears::class)->middleware('can:accounts.close_year')->name('years');

        Route::middleware(['can:accounts.view', 'doc.locale'])->group(function () {
            Route::get('/transactions/{transaction}/receipt', [TransactionPrintController::class, 'receipt'])->name('receipt');
            Route::get('/transactions/{transaction}/voucher', [TransactionPrintController::class, 'voucher'])->name('voucher');
        });
    });
