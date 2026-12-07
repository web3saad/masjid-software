<?php

use App\Modules\Madrasa\Http\IdCardController;
use App\Modules\Madrasa\Livewire\Academics\AcademicYears;
use App\Modules\Madrasa\Livewire\Academics\Classes;
use App\Modules\Madrasa\Livewire\Academics\DivisionShow;
use App\Modules\Madrasa\Livewire\Academics\GradeScales;
use App\Modules\Madrasa\Livewire\Academics\Subjects;
use App\Modules\Madrasa\Livewire\Dashboard as MadrasaDashboard;
use App\Modules\Madrasa\Livewire\Students;
use App\Modules\Madrasa\Livewire\Teachers;
use App\Modules\Madrasa\Teaching\Livewire\Dashboard as TeacherDashboard;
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

        // Students: admins see all; teachers see students in their own divisions (checked in the component).
        Route::middleware('role:jamaat_admin|teacher')->group(function () {
            Route::livewire('/students', Students\Index::class)->name('students.index');
            Route::livewire('/students/{student}', Students\Show::class)->name('students.show');
        });
    });
