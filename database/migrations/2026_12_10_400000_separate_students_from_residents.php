<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Students keep their own personal details instead of borrowing them from the Jamaat
     * person register. Existing students get a copy of their resident's details and are
     * unlinked; no resident record is changed or deleted.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('full_name', 150)->nullable()->index()->after('admission_no');
            $table->string('full_name_local', 150)->nullable()->after('full_name');
            $table->string('gender', 10)->nullable()->after('full_name_local');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->string('father_name', 150)->nullable()->after('date_of_birth');
            $table->string('mother_name', 150)->nullable()->after('father_name');
            $table->string('mobile', 15)->nullable()->after('mother_name');
            $table->string('address', 255)->nullable()->after('mobile');
            $table->foreignId('resident_id')->nullable()->change();
        });

        DB::statement('UPDATE students s JOIN residents r ON r.id = s.resident_id SET
            s.full_name = r.full_name, s.full_name_local = r.full_name_local, s.gender = r.gender,
            s.date_of_birth = r.date_of_birth, s.father_name = r.father_name, s.mother_name = r.mother_name,
            s.mobile = r.mobile, s.address = r.address');

        DB::table('students')->update(['resident_id' => null, 'guardian_resident_id' => null]);
    }

    /** The copied details are dropped; the links to residents are not restored. */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['full_name']);
            $table->dropColumn(['full_name', 'full_name_local', 'gender', 'date_of_birth', 'father_name', 'mother_name', 'mobile', 'address']);
        });
    }
};
