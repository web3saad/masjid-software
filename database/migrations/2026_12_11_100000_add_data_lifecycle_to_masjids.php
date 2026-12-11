<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a masjid accepted the terms on sign-up, and when its records were erased
 * after its plan had been over for the retention period (see app:purge-expired-masjids).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('masjids', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')->nullable()->after('notes');
            $table->timestamp('data_deleted_at')->nullable()->after('terms_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('masjids', fn (Blueprint $table) => $table->dropColumn(['terms_accepted_at', 'data_deleted_at']));
    }
};
