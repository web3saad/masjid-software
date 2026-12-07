<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A one-off collection from households (Eid, a building fund, an event).
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('masjid_id')->constrained('masjids');
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->foreignId('income_category_id')->constrained('income_categories');
            $table->decimal('default_amount', 12, 2);
            $table->date('due_date')->nullable();
            $table->string('status', 10)->default('open')->index();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // What each household owes to a collection; the amount can differ per household.
        Schema::create('collection_dues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('masjid_id')->constrained('masjids');
            $table->foreignId('collection_id')->constrained('collections');
            $table->foreignId('household_id')->constrained('households');
            $table->decimal('amount_due', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('status', 10)->default('due')->index();
            $table->string('waived_reason', 255)->nullable();
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['collection_id', 'household_id']);
        });

        // A payment towards a collection points at the household's due.
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('collection_due_id')->nullable()->after('household_id')->constrained('collection_dues');
        });

        // When a WhatsApp reminder was last sent for a monthly due.
        Schema::table('contribution_dues', function (Blueprint $table) {
            $table->timestamp('last_reminded_at')->nullable()->after('waived_reason');
        });
    }

    public function down(): void
    {
        Schema::table('contribution_dues', fn (Blueprint $table) => $table->dropColumn('last_reminded_at'));
        Schema::table('transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('collection_due_id'));
        Schema::dropIfExists('collection_dues');
        Schema::dropIfExists('collections');
    }
};
