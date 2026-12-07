<?php

use App\Modules\Madrasa\Http\IdCardController;
use App\Modules\Madrasa\Http\ReportCardController;
use App\Modules\Madrasa\Livewire\Academics\AcademicYears;
use App\Modules\Madrasa\Livewire\Academics\Classes;
use App\Modules\Madrasa\Livewire\Academics\DivisionShow;
use App\Modules\Madrasa\Livewire\Academics\GradeScales;
use App\Modules\Madrasa\Livewire\Academics\Subjects;
use App\Modules\Madrasa\Livewire\Attendance;
use App\Modules\Madrasa\Livewire\Dashboard as MadrasaDashboard;
use App\Modules\Madrasa\Livewire\Exams;
use App\Modules\Madrasa\Livewire\Marks;
use App\Modules\Madrasa\Livewire\Results;
use App\Modules\Madrasa\Livewire\Students;
use App\Modules\Madrasa\Livewire\Teachers;
use App\Modules\Madrasa\Teaching\Livewire\Dashboard as TeacherDashboard;
use App\Modules\Madrasa\Teaching\Livewire\MyClasses;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'password.changed'])
    ->prefix('madrasa')
    ->name('madrasa.')
    ->group(function () {
        // Admin-only overview of the whole Madrasa.
        Route::livewire('/', MadrasaDashboard::class)
            ->middleware(['role:jamaat_admin', 'can:madrasa.dashboard'])
            ->name('dashboard');

        // Teacher workspace. Records shown here are scoped to the teacher's assignments.
        Route::livewire('/my', TeacherDashboard::class)
            ->middleware(['role:jamaat_admin|teacher', 'can:madrasa.teach'])
            ->name('my.dashboard');

        // Structure: years, classes, divisions, subjects, grading (admin).
        Route::middleware('role:jamaat_admin')->group(function () {
            Route::livewire('/academic-years', AcademicYears::class)->middleware('can:academics.manage')->name('academic-years');
            Route::livewire('/classes', Classes::class)->middleware('can:academics.manage')->name('classes.index');
            Route::livewire('/classes/{division}', DivisionShow::class)->middleware('can:academics.manage')->name('classes.show');
            Route::livewire('/subjects', Subjects::class)->middleware('can:academics.manage')->name('subjects');
            Route::livewire('/grade-scales', GradeScales::class)->middleware('can:academics.manage')->name('grade-scales');

            Route::livewire('/teachers', Teachers\Index::class)->middleware('can:teachers.manage')->name('teachers.index');
            Route::livewire('/teachers/create', Teachers\Form::class)->middleware('can:teachers.manage')->name('teachers.create');
            Route::livewire('/teachers/{teacher}/edit', Teachers\Form::class)->middleware('can:teachers.manage')->name('teachers.edit');
            Route::livewire('/teachers/{teacher}', Teachers\Show::class)->middleware('can:teachers.manage')->name('teachers.show');

            Route::livewire('/students/create', Students\Form::class)->middleware('can:students.manage')->name('students.create');
            Route::livewire('/students/promotions', Students\Promotions::class)->middleware('can:students.manage')->name('students.promotions');
            Route::get('/students/id-cards', IdCardController::class)->middleware(['can:students.view', 'doc.locale'])->name('students.id-cards');
            Route::livewire('/students/{student}/edit', Students\Form::class)->middleware('can:students.manage')->name('students.edit');
        });

        // Exam set-up (admin).
        Route::middleware('role:jamaat_admin')->group(function () {
            Route::livewire('/examinations/create', Exams\Form::class)->middleware('can:exams.manage')->name('exams.create');
            Route::livewire('/examinations/{exam}/edit', Exams\Form::class)->middleware('can:exams.manage')->name('exams.edit');
        });

        // Shared by admins and teachers; records are scoped to the teacher's assignments in each component.
        Route::middleware('role:jamaat_admin|teacher')->group(function () {
            Route::livewire('/my/classes', MyClasses::class)->middleware('can:madrasa.teach')->name('my.classes');

            Route::livewire('/students', Students\Index::class)->name('students.index');
            Route::livewire('/students/{student}', Students\Show::class)->name('students.show');

            Route::livewire('/attendance', Attendance\Picker::class)->middleware('can:attendance.mark')->name('attendance.index');
            Route::livewire('/attendance/{division}/{date}', Attendance\Sheet::class)->middleware('can:attendance.mark')
                ->where('date', '\d{4}-\d{2}-\d{2}')->name('attendance.sheet');

            Route::livewire('/examinations', Exams\Index::class)->name('exams.index');
            Route::livewire('/examinations/{exam}', Exams\Show::class)->name('exams.show');
            Route::livewire('/examinations/{exam}/marks/{division}/{subject}', Marks\EntryGrid::class)
                ->whereNumber('subject')->name('marks.entry');

            Route::livewire('/results', Results\Index::class)->middleware('can:madrasa.reports')->name('results.index');
            Route::livewire('/examinations/{exam}/results/{division}', Results\DivisionResults::class)->middleware('can:madrasa.reports')->name('results.division');
            Route::get('/report-cards/{reportCard}', ReportCardController::class)->middleware(['can:madrasa.reports', 'doc.locale'])->name('report-cards.pdf');
        });
    });
