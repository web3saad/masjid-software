<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('code', 20)->nullable()->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $this->userStamps($table);
            $table->softDeletes();
        });

        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('house_name', 150)->nullable();
            $table->string('house_number', 30)->nullable();
            $table->string('address_line', 255);
            $table->foreignId('area_id')->constrained('areas');
            $table->string('post_office', 100)->nullable();
            $table->string('pin_code', 10)->nullable();
            $table->unsignedBigInteger('head_resident_id')->nullable(); // FK added below (circular)
            $table->string('mobile', 15)->nullable()->index();
            $table->date('registration_date');
            $table->string('status', 20)->default('active')->index();
            $table->decimal('monthly_contribution', 12, 2)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->text('notes')->nullable();
            $this->userStamps($table);
        });

        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('household_id')->nullable()->constrained('households');
            $table->string('relation_to_head', 20)->nullable();
            $table->boolean('is_member')->default(true)->index();
            $table->string('full_name', 150)->index();
            $table->string('full_name_local', 150)->nullable();
            $table->string('name_normalized', 150)->index();
            $table->string('gender', 10)->index();
            $table->date('date_of_birth')->nullable()->index();
            $table->boolean('dob_is_approximate')->default(false);
            $table->string('father_name', 150)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('spouse_name', 150)->nullable();
            $table->foreignId('father_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('mother_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('spouse_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('marital_status', 20)->nullable();
            $table->string('mobile', 15)->nullable()->index();
            $table->string('alt_mobile', 15)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('education', 120)->nullable();
            $table->date('registration_date');
            $table->string('status', 20)->default('active')->index();
            $table->date('status_changed_on')->nullable();
            $table->foreignId('photo_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->text('notes')->nullable();
            $this->userStamps($table);
            $table->softDeletes();

            $table->unique(['household_id', 'name_normalized', 'date_of_birth']);
        });

        DB::statement('ALTER TABLE residents ADD CONSTRAINT chk_residents_member_household CHECK (is_member = 0 OR household_id IS NOT NULL)');

        Schema::table('households', function (Blueprint $table) {
            $table->foreign('head_resident_id')->references('id')->on('residents')->nullOnDelete();
        });

        Schema::create('resident_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents');
            $table->string('event', 30);
            $table->foreignId('from_household_id')->nullable()->constrained('households');
            $table->foreignId('to_household_id')->nullable()->constrained('households');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->date('effective_date');
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['resident_id', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_history');
        Schema::table('households', fn (Blueprint $table) => $table->dropForeign(['head_resident_id']));
        Schema::dropIfExists('residents');
        Schema::dropIfExists('households');
        Schema::dropIfExists('areas');
    }

    private function userStamps(Blueprint $table): void
    {
        $table->foreignId('created_by')->nullable()->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
        $table->timestamps();
    }
};
