<?php

use App\Models\User;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Students\Services\StudentService;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Illuminate\Support\Facades\Auth;

return function (User $admin, Household $household, Resident $resident): array {
    Auth::login($admin);

    $m = madrasaSetup();
    $teacher = app(TeacherService::class)->create(['full_name' => 'Ustad Fixture', 'gender' => 'male'], ['joining_date' => now()->toDateString()]);
    app(TeacherService::class)->assignClass($teacher, $m['division'], true);
    $student = app(StudentService::class)->admit(['full_name' => 'Student Fixture', 'gender' => 'male'], ['admission_date' => now()->toDateString()], $m['division']);

    $exam = madrasaExamWithResults($admin, $m);

    return [
        'division' => $m['division']->id,
        'teacher' => $teacher->id,
        'student' => $student->id,
        'exam' => $exam['exam']->id,
        'subject' => $exam['subject']->id,
        'reportCard' => $exam['exam']->reportCards()->value('id'),
        'date' => now()->toDateString(),
    ];
};
