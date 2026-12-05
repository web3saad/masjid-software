<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            // TRUE or NULL — the unique index allows many NULLs, so only one year can be current.
            $table->boolean('is_current')->nullable()->unique();
            $table->string('status', 20)->default('planning');
            $this->userStamps($table);
        });

        // Permanent class levels (Class 1, Class 2…). Eloquent model: MadrasaClass.
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedSmallInteger('level')->unique();
            $table->boolean('is_active')->default(true);
            $this->userStamps($table);
            $table->softDeletes();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->foreignId('class_id')->constrained('classes');
            $table->string('name', 10);
            $table->unsignedSmallInteger('capacity')->nullable();
            $this->userStamps($table);

            $table->unique(['academic_year_id', 'class_id', 'name']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->json('name');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $this->userStamps($table);
            $table->softDeletes();
        });

        Schema::create('class_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('subject_id')->constrained('subjects');
            $table->decimal('max_marks', 5, 2);
            $table->decimal('pass_marks', 5, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $this->userStamps($table);

            $table->unique(['academic_year_id', 'class_id', 'subject_id']);
        });

        DB::statement('ALTER TABLE class_subjects ADD CONSTRAINT chk_class_subjects_marks CHECK (pass_marks >= 0 AND pass_marks <= max_marks)');

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('resident_id')->unique()->constrained('residents');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users');
            $table->string('qualification', 150)->nullable();
            $table->date('joining_date');
            $table->date('leaving_date')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $this->userStamps($table);
            $table->softDeletes();
        });

        Schema::create('teacher_class_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers');
            $table->foreignId('division_id')->constrained('divisions');
            $table->boolean('is_class_teacher')->default(false);
            // At most one class teacher per division, enforced by the database.
            $table->unsignedBigInteger('class_teacher_division_id')->nullable()
                ->storedAs('IF(is_class_teacher, division_id, NULL)')->unique();
            $this->userStamps($table);

            $table->unique(['teacher_id', 'division_id']);
        });

        Schema::create('teacher_subject_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers');
            $table->foreignId('division_id')->constrained('divisions');
            $table->foreignId('subject_id')->constrained('subjects');
            $this->userStamps($table);

            $table->unique(['division_id', 'subject_id']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('admission_no', 30)->unique();
            $table->foreignId('resident_id')->unique()->constrained('residents');
            $table->date('admission_date');
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_relation', 40)->nullable();
            $table->string('guardian_mobile', 15)->nullable();
            $table->foreignId('guardian_resident_id')->nullable()->constrained('residents');
            $table->string('previous_institution', 150)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->date('left_on')->nullable();
            $table->string('leaving_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $this->userStamps($table);
            $table->softDeletes();
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students');
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->foreignId('division_id')->constrained('divisions');
            $table->unsignedSmallInteger('roll_number')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->date('enrolled_on');
            $table->date('ended_on')->nullable();
            $this->userStamps($table);

            $table->unique(['student_id', 'academic_year_id']);
            $table->unique(['division_id', 'roll_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('teacher_subject_assignments');
        Schema::dropIfExists('teacher_class_assignments');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('academic_years');
    }

    private function userStamps(Blueprint $table): void
    {
        $table->foreignId('created_by')->nullable()->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
        $table->timestamps();
    }
};
