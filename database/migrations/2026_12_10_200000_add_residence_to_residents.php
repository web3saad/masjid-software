<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where the person lives: in India or abroad (NRI).
        Schema::table('residents', function (Blueprint $table) {
            $table->string('residence', 10)->default('india')->index()->after('education');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropIndex(['residence']);
            $table->dropColumn('residence');
        });
    }
};
