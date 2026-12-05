<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions');
            $table->date('attendance_date')->index();
            $table->unsignedTinyInteger('session')->default(1);
            $table->foreignId('marked_by')->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $this->userStamps($table);

            $table->unique(['division_id', 'attendance_date', 'session']);
        });

        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_sheet_id')->constrained('attendance_sheets');
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments');
            $table->date('attendance_date');
            $table->unsignedTinyInteger('session')->default(1);
            $table->string('status', 10);
            $table->string('remarks', 255)->nullable();
            $this->userStamps($table);

            $table->unique(['attendance_sheet_id', 'student_enrollment_id']);
            $table->unique(['student_enrollment_id', 'attendance_date', 'session']);
            $table->index(['attendance_date', 'status']);
        });

        Schema::create('grade_scales', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_locked')->default(false);
            $this->userStamps($table);
        });

        Schema::create('grade_scale_bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_scale_id')->constrained('grade_scales')->cascadeOnDelete();
            $table->string('grade', 5);
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->json('label')->nullable();
            $table->boolean('is_passing')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
        });

        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years');
            $table->string('name', 150);
            $table->string('type', 20);
            $table->foreignId('grade_scale_id')->constrained('grade_scales');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('published_by')->nullable()->constrained('users');
            $table->timestamp('published_at')->nullable();
            $this->userStamps($table);
        });

        Schema::create('examination_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations');
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('subject_id')->constrained('subjects');
            $table->date('exam_date')->nullable();
            $table->decimal('max_marks', 5, 2);
            $table->decimal('pass_marks', 5, 2);
            $this->userStamps($table);

            $table->unique(['examination_id', 'class_id', 'subject_id']);
        });

        DB::statement('ALTER TABLE examination_subjects ADD CONSTRAINT chk_exam_subjects_marks CHECK (pass_marks >= 0 AND pass_marks <= max_marks)');

        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_subject_id')->constrained('examination_subjects');
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments');
            $table->decimal('marks_obtained', 5, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->string('grade', 5)->nullable();
            $table->string('remarks', 255)->nullable();
            $table->string('status', 10)->default('draft');
            $table->foreignId('entered_by')->constrained('users');
            $this->userStamps($table);

            $table->unique(['examination_subject_id', 'student_enrollment_id']);
        });

        DB::statement('ALTER TABLE marks ADD CONSTRAINT chk_marks_non_negative CHECK (marks_obtained IS NULL OR marks_obtained >= 0)');

        // Result snapshot — frozen once published.
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations');
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments');
            $table->decimal('total_max', 7, 2);
            $table->decimal('total_obtained', 7, 2);
            $table->decimal('percentage', 5, 2);
            $table->string('grade', 5)->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->string('result', 10);
            $table->string('teacher_remarks', 500)->nullable();
            $table->string('principal_remarks', 500)->nullable();
            $table->timestamp('computed_at');
            $table->timestamp('published_at')->nullable();
            $this->userStamps($table);

            $table->unique(['examination_id', 'student_enrollment_id']);
            $table->index(['examination_id', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('marks');
        Schema::dropIfExists('examination_subjects');
        Schema::dropIfExists('examinations');
        Schema::dropIfExists('grade_scale_bands');
        Schema::dropIfExists('grade_scales');
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('attendance_sheets');
    }

    private function userStamps(Blueprint $table): void
    {
        $table->foreignId('created_by')->nullable()->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
        $table->timestamps();
    }
};
