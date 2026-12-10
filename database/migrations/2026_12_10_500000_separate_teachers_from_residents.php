<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Teachers keep their own personal details instead of borrowing them from the Jamaat
     * person register. Existing teachers get a copy of their resident's details and are
     * unlinked; no resident record is changed or deleted.
     */
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('full_name', 150)->nullable()->index()->after('code');
            $table->string('full_name_local', 150)->nullable()->after('full_name');
            $table->string('gender', 10)->nullable()->after('full_name_local');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->string('father_name', 150)->nullable()->after('date_of_birth');
            $table->string('mobile', 15)->nullable()->after('father_name');
            $table->string('address', 255)->nullable()->after('mobile');
            $table->foreignId('resident_id')->nullable()->change();
        });

        DB::statement('UPDATE teachers t JOIN residents r ON r.id = t.resident_id SET
            t.full_name = r.full_name, t.full_name_local = r.full_name_local, t.gender = r.gender,
            t.date_of_birth = r.date_of_birth, t.father_name = r.father_name, t.mobile = r.mobile, t.address = r.address');

        DB::table('teachers')->update(['resident_id' => null]);
    }

    /** The copied details are dropped; the links to residents are not restored. */
    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropIndex(['full_name']);
            $table->dropColumn(['full_name', 'full_name_local', 'gender', 'date_of_birth', 'father_name', 'mobile', 'address']);
        });
    }
};
