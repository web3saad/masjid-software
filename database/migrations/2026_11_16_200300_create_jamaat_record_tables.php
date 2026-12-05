<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------- Marriage
        Schema::create('marriage_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_no', 20)->unique();
            $table->string('status', 30)->default('draft')->index();
            $table->date('nikah_date')->nullable()->index();
            $table->time('nikah_time')->nullable();
            $table->string('venue', 255)->nullable();
            $table->string('venue_mahallu', 150)->nullable();
            $table->string('mahr_description', 255)->nullable();
            $table->decimal('mahr_amount', 14, 2)->nullable();
            $table->string('officiant_name', 150)->nullable();
            $table->text('internal_notes')->nullable();
            $table->string('record_no', 20)->nullable()->unique();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->string('rejection_reason', 500)->nullable();
            $this->userStamps($table);
        });

        // Snapshot of each party as at application time (deliberate — legal record).
        Schema::create('marriage_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marriage_application_id')->constrained('marriage_applications');
            $table->string('side', 10);
            $table->foreignId('resident_id')->nullable()->constrained('residents');
            $table->foreignId('household_id')->nullable()->constrained('households');
            $table->string('full_name', 150);
            $table->string('full_name_local', 150)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('father_name', 150)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('mobile', 15)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('education', 120)->nullable();
            $table->string('mahallu_name', 150)->nullable();
            $table->string('previous_marital_status', 20)->default('never_married');
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_relation', 40)->nullable();
            $table->string('guardian_mobile', 15)->nullable();
            $table->foreignId('guardian_resident_id')->nullable()->constrained('residents');
            $this->userStamps($table);

            $table->unique(['marriage_application_id', 'side']);
        });

        Schema::create('marriage_witnesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marriage_application_id')->constrained('marriage_applications');
            $table->string('side', 10)->default('general');
            $table->string('full_name', 150);
            $table->string('father_name', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('mobile', 15)->nullable();
            $table->foreignId('resident_id')->nullable()->constrained('residents');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $this->userStamps($table);
        });

        Schema::create('marriage_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marriage_application_id')->constrained('marriage_applications');
            $table->string('side', 10)->nullable();
            $table->string('document_type', 40);
            $table->foreignId('file_id')->unique()->constrained('files');
            $table->string('verification_status', 20)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->string('remarks', 255)->nullable();
            $this->userStamps($table);
        });

        // ----------------------------------------------------------------- Welfare
        Schema::create('welfare_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 20)->unique();
            $table->foreignId('applicant_resident_id')->constrained('residents');
            $table->foreignId('household_id')->constrained('households');
            $table->string('category', 20)->index();
            $table->decimal('requested_amount', 14, 2);
            $table->decimal('approved_amount', 14, 2)->nullable();
            $table->text('description');
            $table->text('verification_notes')->nullable();
            $table->string('status', 20)->default('submitted')->index();
            $table->boolean('is_confidential')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $this->userStamps($table);
        });

        Schema::create('welfare_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('welfare_request_id')->constrained('welfare_requests');
            $table->foreignId('transaction_id')->unique()->constrained('transactions');
            $table->decimal('amount', 14, 2);
            $table->date('paid_on');
            $this->userStamps($table);
        });

        // ------------------------------------------------------- Birth and death
        Schema::create('birth_records', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 20)->unique();
            $table->foreignId('child_resident_id')->unique()->constrained('residents');
            $table->foreignId('household_id')->constrained('households');
            $table->foreignId('father_id')->nullable()->constrained('residents');
            $table->foreignId('mother_id')->nullable()->constrained('residents');
            $table->string('place_of_birth', 150)->nullable();
            $table->time('time_of_birth')->nullable();
            $table->string('informant_name', 150)->nullable();
            $table->date('registered_on');
            $table->text('notes')->nullable();
            $this->userStamps($table);
        });

        Schema::create('death_records', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 20)->unique();
            $table->foreignId('resident_id')->unique()->constrained('residents');
            $table->date('date_of_death')->index();
            $table->time('time_of_death')->nullable();
            $table->string('place_of_death', 150)->nullable();
            $table->string('cause_of_death', 255)->nullable();
            $table->date('burial_date')->nullable();
            $table->string('burial_place', 150)->nullable();
            $table->string('grave_reference', 50)->nullable();
            $table->string('informant_name', 150)->nullable();
            $table->string('informant_relation', 40)->nullable();
            $table->date('registered_on');
            $table->text('notes')->nullable();
            $this->userStamps($table);
        });

        // ------------------------------------------------- Events and announcements
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('category', 20);
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_all_day')->default(false);
            $table->string('venue', 200)->nullable();
            $table->string('status', 20)->default('scheduled');
            $this->userStamps($table);
            $table->softDeletes();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('body');
            $table->string('audience', 20)->default('all');
            $table->boolean('is_pinned')->default(false);
            $table->dateTime('published_at')->nullable()->index();
            $table->dateTime('expires_at')->nullable();
            $this->userStamps($table);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('events');
        Schema::dropIfExists('death_records');
        Schema::dropIfExists('birth_records');
        Schema::dropIfExists('welfare_payments');
        Schema::dropIfExists('welfare_requests');
        Schema::dropIfExists('marriage_documents');
        Schema::dropIfExists('marriage_witnesses');
        Schema::dropIfExists('marriage_parties');
        Schema::dropIfExists('marriage_applications');
    }

    private function userStamps(Blueprint $table): void
    {
        $table->foreignId('created_by')->nullable()->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
        $table->timestamps();
    }
};
