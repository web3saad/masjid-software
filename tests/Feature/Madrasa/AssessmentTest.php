<?php

use App\Core\Audit\AuditLog;
use App\Core\Settings\Settings;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Attendance\Models\Attendance;
use App\Modules\Madrasa\Attendance\Services\AttendanceService;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Enums\ResultStatus;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Examinations\Models\ReportCard;
use App\Modules\Madrasa\Examinations\Services\ExaminationService;
use App\Modules\Madrasa\Examinations\Services\MarksService;
use App\Modules\Madrasa\Examinations\Services\ResultService;
use App\Modules\Madrasa\Livewire\Attendance\Sheet;
use App\Modules\Madrasa\Livewire\Exams\Form as ExamForm;
use App\Modules\Madrasa\Livewire\Exams\Show;
use App\Modules\Madrasa\Livewire\Marks\EntryGrid;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Services\StudentService;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    $this->m = madrasaSetup();
});

function enrolled(array $m, int $count): array
{
    return collect(range(1, $count))->map(fn ($i) => app(StudentService::class)
        ->admit(['full_name' => "Student $i", 'gender' => 'male'], ['admission_date' => now()->toDateString()], $m['division']))
        ->map(fn (Student $s) => $s->enrollments()->value('id'))->all();
}

/** A teacher login assigned as class teacher (and optionally subject teacher) of the division. */
function teacherFor(Division $division, ?int $subjectId = null): User
{
    $service = app(TeacherService::class);
    $teacher = $service->create(['full_name' => 'Teacher '.uniqid(), 'gender' => 'male'], ['joining_date' => now()->toDateString()]);
    $service->createLogin($teacher, 't'.substr(uniqid(), -8));
    $service->assignClass($teacher, $division, true);

    if ($subjectId) {
        $service->assignSubject($teacher, $division, $subjectId);
    }

    $user = $teacher->fresh()->user;
    $user->update(['must_change_password' => false]);

    return $user;
}

// ---------------------------------------------------------------- attendance

it('lets a teacher mark attendance for their own division today', function () {
    $ids = enrolled($this->m, 2);
    $teacher = teacherFor($this->m['division']);

    $this->actingAs($teacher);
    Livewire::test(Sheet::class, ['division' => $this->m['division'], 'date' => now()->toDateString()])
        ->call('markAll', 'present')
        ->set("statuses.{$ids[1]}", 'absent')
        ->call('save');

    expect(Attendance::count())->toBe(2)
        ->and(Attendance::where('student_enrollment_id', $ids[1])->value('status')->value)->toBe('absent');
});

it('keeps teachers out of other divisions and future dates', function () {
    enrolled($this->m, 1);
    $other = Division::create(['academic_year_id' => $this->m['year']->id, 'class_id' => $this->m['class']->id, 'name' => 'B']);
    $teacher = teacherFor($this->m['division']);
    $service = app(AttendanceService::class);

    expect($service->access($teacher, $other, CarbonImmutable::today()))->toBe('not_assigned')
        ->and($service->access($teacher, $this->m['division'], CarbonImmutable::tomorrow()))->toBe('future');

    $this->actingAs($teacher)->get(route('madrasa.attendance.sheet', ['division' => $other, 'date' => now()->toDateString()]))->assertForbidden();
});

it('lets teachers correct past attendance in their own divisions only, and requires a reason for corrections', function () {
    [$id] = enrolled($this->m, 1);
    $teacher = teacherFor($this->m['division']);
    $service = app(AttendanceService::class);
    $yesterday = CarbonImmutable::yesterday();
    $other = Division::create(['academic_year_id' => $this->m['year']->id, 'class_id' => $this->m['class']->id, 'name' => 'Z']);

    expect($service->access($teacher, $this->m['division'], $yesterday))->toBe('ok')
        ->and($service->access($teacher, $other, $yesterday))->toBe('not_assigned');

    $service->save($this->admin, $this->m['division'], CarbonImmutable::today()->subDays(3), 1, [$id => 'present']);

    expect(fn () => $service->save($this->admin, $this->m['division'], CarbonImmutable::today()->subDays(3), 1, [$id => 'absent']))
        ->toThrow(BusinessRuleException::class);

    $service->save($this->admin, $this->m['division'], CarbonImmutable::today()->subDays(3), 1, [$id => 'absent'], [], 'Register error');

    expect(Attendance::sole()->status->value)->toBe('absent')
        ->and(AuditLog::query()->where('reason', 'Register error')->exists())->toBeTrue();
});

it('requires a status for every student', function () {
    enrolled($this->m, 2);

    expect(fn () => app(AttendanceService::class)->save($this->admin, $this->m['division'], CarbonImmutable::today(), 1, []))
        ->toThrow(BusinessRuleException::class);
});

// ---------------------------------------------------------------- exams and marks

it('copies class subjects into a new exam and follows the status flow', function () {
    enrolled($this->m, 1);
    $x = madrasaExamWithResults($this->admin, $this->m, compute: false)['exam'];

    expect($x->status)->toBe(ExamStatus::MarksEntry)
        ->and($x->examinationSubjects()->count())->toBe(2)
        ->and(fn () => app(ExaminationService::class)->transition($x, ExamStatus::Published))->toThrow(BusinessRuleException::class);
});

it('sets max and pass marks per exam from the exam form', function () {
    $x = madrasaExamWithResults($this->admin, $this->m, compute: false);
    $key = $this->m['class']->id.'_'.$x['subject']->id;

    $this->actingAs($this->admin);
    Livewire::test(ExamForm::class)
        ->set('academic_year_id', $this->m['year']->id)
        ->set('name', 'Half-yearly')->set('type', 'half_yearly')
        ->set('starts_on', now()->toDateString())->set('ends_on', now()->toDateString())
        ->set('classIds', [(string) $this->m['class']->id])
        ->assertSet("marks.{$key}.max_marks", 100.0)
        ->set("marks.{$key}.max_marks", 50)->set("marks.{$key}.pass_marks", 60)
        ->call('save')->assertHasErrors("marks.{$key}.pass_marks")
        ->set("marks.{$key}.pass_marks", 20)
        ->call('save')->assertHasNoErrors();

    $half = ExaminationSubject::where('subject_id', $x['subject']->id)->where('examination_id', '!=', $x['exam']->id)->sole();
    $quarterly = ExaminationSubject::where('subject_id', $x['subject']->id)->where('examination_id', $x['exam']->id)->sole();

    expect((float) $half->max_marks)->toBe(50.0)->and((float) $half->pass_marks)->toBe(20.0)
        ->and((float) $quarterly->max_marks)->toBe(100.0)->and((float) $quarterly->pass_marks)->toBe(35.0);
});

it('lets only the subject teacher enter marks, within range, and locks them on submit', function () {
    $ids = enrolled($this->m, 2);
    $x = madrasaExamWithResults($this->admin, $this->m, compute: false);
    $es = ExaminationSubject::where('examination_id', $x['exam']->id)->where('subject_id', $x['subject']->id)->sole();
    $otherEs = ExaminationSubject::where('examination_id', $x['exam']->id)->where('subject_id', '!=', $x['subject']->id)->first();
    $teacher = teacherFor($this->m['division'], $x['subject']->id);
    $marks = app(MarksService::class);

    expect($marks->mayEnter($teacher, $es, $this->m['division']))->toBeTrue()
        ->and($marks->mayEnter($teacher, $otherEs, $this->m['division']))->toBeFalse()
        ->and(fn () => $marks->save($teacher, $es, $this->m['division'], [$ids[0] => ['marks' => '101']]))->toThrow(BusinessRuleException::class)
        ->and(fn () => $marks->save($teacher, $es, $this->m['division'], [$ids[0] => ['marks' => '50']], true))->toThrow(BusinessRuleException::class);

    $this->actingAs($teacher);
    Livewire::test(EntryGrid::class, ['exam' => $x['exam'], 'division' => $this->m['division'], 'subject' => $x['subject']->id])
        ->set("rows.{$ids[0]}.marks", '45.5')
        ->set("rows.{$ids[1]}.absent", true)
        ->call('submit');

    expect($marks->status($es, $this->m['division']))->toBe('submitted')
        ->and(fn () => $marks->save($teacher, $es, $this->m['division'], [$ids[0] => ['marks' => '60'], $ids[1] => ['absent' => true]]))->toThrow(BusinessRuleException::class)
        ->and(fn () => $marks->unlock($teacher, $es, $this->m['division'], ''))->toThrow(BusinessRuleException::class)
        ->and(fn () => $marks->unlock($teacher, $otherEs, $this->m['division'], 'Not my subject'))->toThrow(BusinessRuleException::class);

    $marks->unlock($teacher, $es, $this->m['division'], 'Typo in roll 1');
    expect($marks->status($es, $this->m['division']))->toBe('draft');

    $this->get(route('madrasa.marks.entry', ['exam' => $x['exam'], 'division' => $this->m['division'], 'subject' => $otherEs->subject_id]))->assertForbidden();
});

// ---------------------------------------------------------------- results

it('calculates totals, grades, pass/fail and shared ranks', function () {
    $ids = enrolled($this->m, 5);
    $x = madrasaExamWithResults($this->admin, $this->m, compute: false);
    $marks = app(MarksService::class);
    // Two subjects (max 100, pass 35): 90+90, 80+70, 80+70, 70+60, 90+30 (fails 2nd), absent both.
    $scores = [[90, 90], [80, 70], [80, 70], [70, 60], [90, 30]];

    foreach ($x['exam']->examinationSubjects()->orderBy('id')->get() as $i => $es) {
        $rows = [];

        foreach ($ids as $n => $id) {
            $rows[$id] = ['marks' => (string) $scores[$n][$i]];
        }

        $marks->save($this->admin, $es, $this->m['division'], $rows, true);
    }

    $absentStudent = app(StudentService::class)->admit(['full_name' => 'Late joiner', 'gender' => 'male'], ['admission_date' => now()->toDateString()], $this->m['division']);
    $absentId = $absentStudent->enrollments()->value('id');

    expect(fn () => app(ResultService::class)->compute($x['exam']->fresh(), $this->m['division']))->toThrow(BusinessRuleException::class); // not in review

    app(ExaminationService::class)->transition($x['exam']->fresh(), ExamStatus::Review);
    expect(fn () => app(ResultService::class)->compute($x['exam']->fresh(), $this->m['division']))->toThrow(BusinessRuleException::class); // late joiner has no marks

    app(ExaminationService::class)->transition($x['exam']->fresh(), ExamStatus::MarksEntry);
    foreach ($x['exam']->examinationSubjects()->get() as $es) {
        $marks->unlock($this->admin, $es, $this->m['division'], 'Add late joiner');
        $existing = Mark::where('examination_subject_id', $es->id)->get()
            ->mapWithKeys(fn ($mk) => [$mk->student_enrollment_id => ['marks' => (string) $mk->marks_obtained]])->all();
        $marks->save($this->admin, $es, $this->m['division'], $existing + [$absentId => ['absent' => true]], true);
    }
    app(ExaminationService::class)->transition($x['exam']->fresh(), ExamStatus::Review);

    expect(app(ResultService::class)->compute($x['exam']->fresh(), $this->m['division']))->toBe(6);

    $cards = ReportCard::all()->keyBy('student_enrollment_id');

    expect($cards[$ids[0]]->rank)->toBe(1)
        ->and($cards[$ids[0]]->percentage)->toBe('90.00')
        ->and($cards[$ids[0]]->grade)->toBe('A+')
        ->and($cards[$ids[1]]->rank)->toBe(2)
        ->and($cards[$ids[2]]->rank)->toBe(2)
        ->and($cards[$ids[3]]->rank)->toBe(4)
        ->and($cards[$ids[4]]->result)->toBe(ResultStatus::Fail)
        ->and($cards[$ids[4]]->rank)->toBeNull()
        ->and($cards[$absentId]->result)->toBe(ResultStatus::Absent)
        ->and($cards[$absentId]->grade)->toBeNull();
});

it('publishes results with a password, locks the scale, and can unpublish with a reason', function () {
    enrolled($this->m, 2);
    $x = madrasaExamWithResults($this->admin, $this->m)['exam'];

    Livewire::test(Show::class, ['exam' => $x])
        ->call('open', 'publish')
        ->set('password', 'wrong-password')
        ->call('publish')
        ->assertHasErrors('password')
        ->set('password', 'password123')
        ->call('publish')
        ->assertHasNoErrors();

    $x->refresh();
    expect($x->status)->toBe(ExamStatus::Published)
        ->and(ReportCard::whereNull('published_at')->count())->toBe(0)
        ->and(GradeScale::find($x->grade_scale_id)->is_locked)->toBeTrue()
        ->and(fn () => app(MarksService::class)->unlock($this->admin, $x->examinationSubjects()->first(), $this->m['division'], 'x'))->toThrow(BusinessRuleException::class);

    app(ResultService::class)->unpublish($x, 'Correction');
    expect($x->fresh()->status)->toBe(ExamStatus::Review)
        ->and(ReportCard::whereNotNull('published_at')->count())->toBe(0);
});

it('will not publish before every division is calculated', function () {
    enrolled($this->m, 1);
    $x = madrasaExamWithResults($this->admin, $this->m)['exam'];
    $b = Division::create(['academic_year_id' => $this->m['year']->id, 'class_id' => $this->m['class']->id, 'name' => 'B']);
    app(StudentService::class)->admit(['full_name' => 'In B', 'gender' => 'male'], ['admission_date' => now()->toDateString()], $b);

    expect(fn () => app(ResultService::class)->publish($x, $this->admin))->toThrow(BusinessRuleException::class);
});

it('shows report cards to teachers only once published', function () {
    enrolled($this->m, 1);
    $x = madrasaExamWithResults($this->admin, $this->m)['exam'];
    $card = $x->reportCards()->first();
    $teacher = teacherFor($this->m['division']);

    $this->get(route('madrasa.report-cards.pdf', ['reportCard' => $card, 'locale' => 'ml']))->assertOk()->assertSee('Student 1');
    $this->actingAs($teacher)->get(route('madrasa.report-cards.pdf', $card))->assertForbidden();

    app(ResultService::class)->publish($x, $this->admin);
    $this->actingAs($teacher)->get(route('madrasa.report-cards.pdf', $card))->assertOk();
    $this->actingAs($teacher)->get(route('madrasa.results.division', ['exam' => $x, 'division' => $this->m['division']]))->assertOk();
});

it('opens the teacher workspace pages', function () {
    enrolled($this->m, 1);
    $teacher = teacherFor($this->m['division']);

    foreach (['madrasa.my.classes', 'madrasa.attendance.index', 'madrasa.exams.index', 'madrasa.results.index', 'madrasa.students.index'] as $name) {
        $this->actingAs($teacher)->get(route($name))->assertOk();
    }

    $this->actingAs($teacher)->get(route('madrasa.my.classes'))->assertSee($this->m['division']->label());
});
