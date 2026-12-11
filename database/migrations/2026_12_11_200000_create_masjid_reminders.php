<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which renewal reminder was e-mailed to which masjid for which end date, so each is sent once. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('masjid_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('masjid_id')->constrained('masjids')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->date('ends_on');
            $table->unsignedSmallInteger('recipients');
            $table->timestamp('sent_at');
            $table->unique(['masjid_id', 'kind', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('masjid_reminders');
    }
};
