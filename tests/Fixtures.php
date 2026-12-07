<?php

use App\Models\User;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Academics\Models\Subject;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Services\ExaminationService;
use App\Modules\Madrasa\Examinations\Services\MarksService;
use App\Modules\Madrasa\Examinations\Services\ResultService;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Collection;

/**
 * One record of every routable model, keyed by route parameter name.
 * The route sweep uses it to open every show/edit page with a real record.
 *
 * @return array<string, int|string>
 */
function routeFixtures(User $admin): array
{
    $household = Household::factory()->create();
    $resident = Resident::factory()->create(['household_id' => $household->id, 'relation_to_head' => RelationToHead::Head]);
    $household->update(['head_resident_id' => $resident->id]);

    $ids = [
        'user' => $admin->id,
        'household' => $household->id,
        'resident' => $resident->id,
    ];

    foreach (glob(__DIR__.'/Fixtures/*.php') as $file) {
        $ids = array_merge($ids, (require $file)($admin, $household, $resident));
    }

    return $ids;
}

/**
 * A current academic year with one class ("Class 1", level 1) and division "A", plus a
 * planning year after it with class 2 / division "A" — enough for enrolment and promotion.
 *
 * @return array{year: AcademicYear, next: AcademicYear, class: MadrasaClass, division: Division, nextDivision: Division}
 */
function madrasaSetup(): array
{
    $service = app(AcademicService::class);
    $y = (int) now()->format('Y');
    $year = $service->createYear("$y-".($y + 1 - 2000), now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString());
    $service->setCurrent($year);
    $next = $service->createYear(($y + 1).'-'.($y + 2 - 2000), now()->addYear()->startOfYear()->toDateString(), now()->addYear()->endOfYear()->toDateString());

    $class1 = MadrasaClass::create(['name' => ['en' => 'Class 1'], 'level' => 1, 'is_active' => true]);
    $class2 = MadrasaClass::create(['name' => ['en' => 'Class 2'], 'level' => 2, 'is_active' => true]);

    return [
        'year' => $year->refresh(),
        'next' => $next,
        'class' => $class1,
        'division' => Division::create(['academic_year_id' => $year->id, 'class_id' => $class1->id, 'name' => 'A', 'capacity' => 30]),
        'nextDivision' => Division::create(['academic_year_id' => $next->id, 'class_id' => $class2->id, 'name' => 'A']),
    ];
}

/**
 * An exam for the setup's division with two subjects (max 100, pass 35), marks for every
 * active student (first student: 80 and 70), submitted, computed and left in review.
 *
 * @param  array<string, mixed>  $m  madrasaSetup() result
 * @return array{exam: Examination, subject: Subject, subjects: Collection}
 */
function madrasaExamWithResults(User $admin, array $m, bool $compute = true): array
{
    (new ReferenceDataSeeder)->run();
    $academics = app(AcademicService::class);
    $subjects = Subject::query()->orderBy('sort_order')->limit(2)->get();

    foreach ($subjects as $i => $s) {
        $academics->setClassSubject($m['year']->id, $m['class']->id, $s->id, '100', '35', $i);
    }

    $exams = app(ExaminationService::class);
    $exam = $exams->create([
        'academic_year_id' => $m['year']->id, 'name' => 'Quarterly Exam', 'type' => 'quarterly',
        'grade_scale_id' => GradeScale::query()->value('id'),
        'starts_on' => now()->toDateString(), 'ends_on' => now()->toDateString(),
    ], [$m['class']->id]);
    $exams->transition($exam, ExamStatus::Scheduled);
    $exams->transition($exam->fresh(), ExamStatus::MarksEntry);

    $enrollments = $m['division']->enrollments()->where('status', 'active')->orderBy('roll_number')->pluck('id');

    if ($compute && $enrollments->isNotEmpty()) {
        $marks = app(MarksService::class);

        foreach ($exam->examinationSubjects()->get() as $i => $es) {
            $rows = $enrollments->mapWithKeys(fn ($id, $n) => [$id => ['marks' => $n === 0 ? ($i === 0 ? '80' : '70') : '50']])->all();
            $marks->save($admin, $es, $m['division'], $rows, true);
        }

        $exams->transition($exam->fresh(), ExamStatus::Review);
        app(ResultService::class)->compute($exam->fresh(), $m['division']);
    }

    return ['exam' => $exam->fresh(), 'subject' => $subjects->first(), 'subjects' => $subjects];
}
