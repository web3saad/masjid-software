<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_years', function (Blueprint $table) {
            $table->id();
            $table->string('label', 9)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 10)->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamp('closed_at')->nullable();
            $this->userStamps($table);
        });

        // The brief's "fund_categories": General, Zakat and restricted funds.
        Schema::create('funds', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->json('name');
            $table->string('type', 20);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->userStamps($table);
        });

        // Balances are never stored — they are computed from ledger_entries.
        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 10);
            $table->string('bank_name', 100)->nullable();
            $table->char('account_number_last4', 4)->nullable();
            $table->string('ifsc', 11)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $this->userStamps($table);
        });

        Schema::create('income_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->json('name');
            $table->foreignId('default_fund_id')->constrained('funds');
            $table->boolean('is_contribution')->default(false);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $this->userStamps($table);
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->json('name');
            $table->boolean('requires_approval')->default(true);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $this->userStamps($table);
        });

        // Which expense categories a Zakat/restricted fund may pay.
        Schema::create('fund_expense_categories', function (Blueprint $table) {
            $table->foreignId('fund_id')->constrained('funds')->cascadeOnDelete();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->cascadeOnDelete();
            $table->primary(['fund_id', 'expense_category_id']);
        });

        // Transaction header. Immutable once posted — corrections are reversals.
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no', 30)->nullable()->unique();
            $table->foreignId('financial_year_id')->constrained('financial_years');
            $table->string('type', 20)->index();
            $table->string('status', 20)->index();
            $table->date('transaction_date')->index();
            $table->decimal('amount', 14, 2);
            $table->foreignId('financial_account_id')->constrained('financial_accounts');
            $table->foreignId('to_account_id')->nullable()->constrained('financial_accounts');
            $table->foreignId('fund_id')->constrained('funds');
            $table->foreignId('to_fund_id')->nullable()->constrained('funds');
            $table->foreignId('income_category_id')->nullable()->constrained('income_categories');
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories');
            $table->string('payment_method', 20);
            $table->string('reference_no', 60)->nullable();
            $table->foreignId('household_id')->nullable()->constrained('households');
            $table->foreignId('resident_id')->nullable()->constrained('residents');
            $table->string('party_name', 150)->nullable();
            $table->string('description', 500);
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('transactions');
            $table->string('reversal_reason', 500)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users');
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $this->userStamps($table);

            $table->index(['type', 'status', 'transaction_date']);
        });

        DB::statement('ALTER TABLE transactions ADD CONSTRAINT chk_transactions_amount_positive CHECK (amount > 0)');

        // Insert-only money movements. Balance = SUM(amount).
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions');
            $table->foreignId('financial_account_id')->constrained('financial_accounts');
            $table->foreignId('fund_id')->constrained('funds');
            $table->date('entry_date');
            $table->decimal('amount', 14, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['financial_account_id', 'fund_id', 'entry_date']);
            $table->index(['fund_id', 'entry_date']);
        });

        Schema::create('contribution_dues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained('households');
            $table->date('period');
            $table->decimal('amount_due', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('status', 10)->default('due')->index();
            $table->foreignId('waived_by')->nullable()->constrained('users');
            $table->string('waived_reason', 255)->nullable();
            $this->userStamps($table);

            $table->unique(['household_id', 'period']);
        });

        Schema::create('contribution_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contribution_due_id')->constrained('contribution_dues');
            $table->foreignId('transaction_id')->constrained('transactions');
            $table->decimal('amount', 12, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['contribution_due_id', 'transaction_id'], 'contribution_alloc_due_txn_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contribution_allocations');
        Schema::dropIfExists('contribution_dues');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('fund_expense_categories');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('income_categories');
        Schema::dropIfExists('financial_accounts');
        Schema::dropIfExists('funds');
        Schema::dropIfExists('financial_years');
    }

    private function userStamps(Blueprint $table): void
    {
        $table->foreignId('created_by')->nullable()->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
        $table->timestamps();
    }
};
