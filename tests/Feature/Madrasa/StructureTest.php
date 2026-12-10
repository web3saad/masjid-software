<?php

use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\Subject;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use App\Modules\Madrasa\Livewire\Academics\Subjects as SubjectsPage;
use App\Modules\Madrasa\Livewire\Students\Form as StudentForm;
use App\Modules\Madrasa\Livewire\Students\Promotions;
use App\Modules\Madrasa\Livewire\Teachers\Form as TeacherForm;
use App\Modules\Madrasa\Livewire\Teachers\Index as TeacherIndex;
use App\Modules\Admin\Livewire\Users\Form as UserForm;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Students\Enums\StudentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Services\StudentService;
use App\Modules\Madrasa\Teachers\Enums\TeacherStatus;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    $this->m = madrasaSetup();
});

function admitStudent(string $name = 'Student', ?Division $division = null): Student
{
    return app(StudentService::class)->admit(['full_name' => $name, 'gender' => 'male'], ['admission_date' => now()->toDateString()], $division);
}

it('keeps exactly one current academic year', function () {
    $service = app(AcademicService::class);
    $service->setCurrent($this->m['next']);

    expect(AcademicYear::current()->id)->toBe($this->m['next']->id)
        ->and($this->m['year']->fresh()->is_current)->toBeFalsy();
});

it('will not close a year with active students', function () {
    admitStudent('A', $this->m['division']);

    expect(fn () => app(AcademicService::class)->closeYear($this->m['year']))->toThrow(BusinessRuleException::class);
});

it('copies divisions and class subjects to a new year', function () {
    $subject = Subject::create(['code' => 'QRN', 'name' => ['en' => 'Quran'], 'is_default' => true, 'is_active' => true, 'sort_order' => 1]);
    $service = app(AcademicService::class);
    $service->setClassSubject($this->m['year']->id, $this->m['class']->id, $subject->id, '100', '35');

    $counts = $service->rollOver($this->m['year'], $this->m['next']);

    expect($counts)->toBe(['divisions' => 1, 'subjects' => 1])
        ->and(Division::where('academic_year_id', $this->m['next']->id)->where('class_id', $this->m['class']->id)->exists())->toBeTrue();
});

it('rejects pass marks above max marks', function () {
    $subject = Subject::create(['code' => 'FQH', 'name' => ['en' => 'Fiqh'], 'is_default' => false, 'is_active' => true, 'sort_order' => 2]);

    expect(fn () => app(AcademicService::class)->setClassSubject($this->m['year']->id, $this->m['class']->id, $subject->id, '50', '60'))
        ->toThrow(BusinessRuleException::class);
});

it('shows a teacher added from user management in the teachers list, without touching the person register', function () {
    Livewire::test(UserForm::class)
        ->set('name', 'Ustad Ahmed')->set('username', 'ustad.ahmed')->set('role', 'teacher')
        ->set('password', 'secret')->set('password_confirmation', 'secret')
        ->call('save')->assertHasNoErrors();

    $teacher = Teacher::with('user')->sole();

    expect($teacher->code)->toBe('TCH-0001')
        ->and($teacher->full_name)->toBe('Ustad Ahmed')
        ->and($teacher->resident_id)->toBeNull()
        ->and(Resident::count())->toBe(0)
        ->and($teacher->user->username)->toBe('ustad.ahmed');

    Livewire::test(TeacherIndex::class)->assertSee('Ustad Ahmed')->assertSee('TCH-0001');
    $this->get('/madrasa/teachers/create')->assertNotFound();

    Livewire::test(TeacherForm::class, ['teacher' => $teacher])
        ->set('qualification', 'Mufti')->set('person.mobile', '9876543210')
        ->call('save')->assertHasNoErrors();
    expect($teacher->fresh()->qualification)->toBe('Mufti')->and($teacher->fresh()->mobile)->toBe('9876543210');
});

it('allows one class teacher per division and clears assignments on deactivation', function () {
    $service = app(TeacherService::class);
    $a = $service->create(['full_name' => 'Teacher A', 'gender' => 'male'], ['joining_date' => now()->toDateString()]);
    $b = $service->create(['full_name' => 'Teacher B', 'gender' => 'male'], ['joining_date' => now()->toDateString()]);
    $service->createLogin($a, 'teacher.a');

    $service->assignClass($a, $this->m['division'], true);
    $service->assignClass($b, $this->m['division'], true);

    expect($this->m['division']->classAssignments()->where('is_class_teacher', true)->pluck('teacher_id')->all())->toBe([$b->id]);

    $service->deactivate($a->fresh(), now()->toDateString(), $this->admin);
    $a->refresh();

    expect($a->status)->toBe(TeacherStatus::Inactive)
        ->and($a->classAssignments()->count())->toBe(0)
        ->and($a->user->is_active)->toBeFalse()
        ->and(fn () => $service->assignClass($a, $this->m['division'], false))->toThrow(BusinessRuleException::class);
});

it('admits a student with codes and enrols them with a roll number', function () {
    $first = admitStudent('First', $this->m['division']);
    $second = admitStudent('Second', $this->m['division']);

    expect($first->code)->toBe('STU-00001')
        ->and($first->admission_no)->toBe('ADM/'.now()->year.'/0001')
        ->and($second->enrollments()->value('roll_number'))->toBe(2);
});

it('admits a student straight from the admission form without touching the person register', function () {
    Livewire::test(StudentForm::class)
        ->set('person.full_name', 'Yusuf Ali')
        ->set('person.gender', 'male')
        ->set('person.father_name', 'Ali')
        ->set('person.mobile', '9876543210')
        ->set('division_id', $this->m['division']->id)
        ->call('save')
        ->assertHasNoErrors();

    $student = Student::sole();
    expect($student->full_name)->toBe('Yusuf Ali')
        ->and($student->guardian_name)->toBe('Ali')
        ->and($student->guardian_mobile)->toBe('9876543210')
        ->and($student->resident_id)->toBeNull()
        ->and(Resident::count())->toBe(0)
        ->and($student->enrollments()->value('division_id'))->toBe($this->m['division']->id);
});

it('enforces division capacity and one enrolment per year', function () {
    $this->m['division']->update(['capacity' => 1]);
    $student = admitStudent('One', $this->m['division']);
    $other = admitStudent('Two');
    $service = app(StudentService::class);

    expect(fn () => $service->enroll($other, $this->m['division']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $service->enroll($student, Division::create(['academic_year_id' => $this->m['year']->id, 'class_id' => $this->m['class']->id, 'name' => 'B'])))
        ->toThrow(BusinessRuleException::class);
});

it('promotes, retains and graduates students through the wizard', function () {
    $a = admitStudent('Promote me', $this->m['division']);
    $b = admitStudent('Graduate me', $this->m['division']);
    $ea = $a->enrollments()->first();
    $eb = $b->enrollments()->first();

    Livewire::test(Promotions::class)
        ->set('toYear', (string) $this->m['next']->id)
        ->set('fromDivision', (string) $this->m['division']->id)
        ->assertSet("rows.{$ea->id}.action", 'promote')
        ->assertSet("rows.{$ea->id}.target", (string) $this->m['nextDivision']->id)
        ->set("rows.{$eb->id}.action", 'graduate')
        ->call('apply');

    expect($ea->fresh()->status)->toBe(EnrollmentStatus::Promoted)
        ->and($a->enrollments()->where('academic_year_id', $this->m['next']->id)->value('division_id'))->toBe($this->m['nextDivision']->id)
        ->and($eb->fresh()->status)->toBe(EnrollmentStatus::Graduated)
        ->and($b->fresh()->status)->toBe(StudentStatus::Graduated);
});

it('records a student leaving and closes the enrolment', function () {
    $student = admitStudent('Leaver', $this->m['division']);
    app(StudentService::class)->leave($student, StudentStatus::Transferred, now()->toDateString(), 'Moved away');

    expect($student->fresh()->status)->toBe(StudentStatus::Transferred)
        ->and($student->enrollments()->value('status'))->toBe(EnrollmentStatus::TransferredOut);
});

it('shows teachers only the students in their own divisions', function () {
    $mine = admitStudent('My Student', $this->m['division']);
    $other = Division::create(['academic_year_id' => $this->m['year']->id, 'class_id' => $this->m['class']->id, 'name' => 'B']);
    $notMine = admitStudent('Other Student', $other);

    $service = app(TeacherService::class);
    $teacher = $service->create(['full_name' => 'Class Teacher', 'gender' => 'male'], ['joining_date' => now()->toDateString()]);
    $service->createLogin($teacher, 'class.teacher');
    $service->assignClass($teacher, $this->m['division'], true);
    $user = $teacher->fresh()->user;
    $user->update(['must_change_password' => false]);

    $this->actingAs($user)->get(route('madrasa.students.index'))
        ->assertOk()->assertSee('My Student')->assertDontSee('Other Student');
    $this->actingAs($user)->get(route('madrasa.students.show', $mine))->assertOk();
    $this->actingAs($user)->get(route('madrasa.students.show', $notMine))->assertForbidden();
    $this->actingAs($user)->get(route('madrasa.students.edit', $mine))->assertForbidden();
});

it('prints ID cards for a division', function () {
    admitStudent('Card Holder', $this->m['division']);

    $this->get(route('madrasa.students.id-cards', ['division' => $this->m['division']->id]))
        ->assertOk()->assertSee('Card Holder')->assertSee('STU-00001');
});

it('adds subjects to a class by name, reusing an existing subject and creating a new one', function () {
    $this->actingAs($this->admin);
    $class = $this->m['class'];
    $other = $this->m['nextDivision']->madrasaClass;
    $page = fn () => Livewire::test(SubjectsPage::class)
        ->set('yearId', $this->m['year']->id);

    $page()->set('classId', $class->id)->set('newName', 'Quran Recitation')->call('add')->assertHasNoErrors();
    $subject = Subject::where('code', 'like', 'QURAN%')->sole();

    // The same name, in any case, in another class reuses the subject rather than creating a duplicate.
    $page()->set('classId', $other->id)->set('newName', '  quran   recitation ')->call('add')->assertHasNoErrors();
    expect(Subject::where('code', 'like', 'QURAN%')->count())->toBe(1)
        ->and(ClassSubject::where('subject_id', $subject->id)->count())->toBe(2)
        ->and((float) ClassSubject::where('class_id', $class->id)->value('max_marks'))->toBe(100.0);

    // Adding it twice to the same class does nothing.
    $page()->set('classId', $class->id)->set('newName', 'Quran Recitation')->call('add')->assertDispatched('toast', type: 'danger');
    expect(ClassSubject::where('class_id', $class->id)->count())->toBe(1);

    $page()->set('classId', $class->id)->set('newName', '')->call('add')->assertHasErrors('newName');
});

it('shows every teacher-role user in the teachers list, even accounts that had no teacher record', function () {
    $user = User::factory()->teacher()->create(['name' => 'Older Teacher Account']);
    $inactive = User::factory()->teacher()->inactive()->create(['name' => 'Switched Off']);
    expect(Teacher::count())->toBe(0);

    Livewire::test(TeacherIndex::class)->assertSee('Older Teacher Account')->assertDontSee('Switched Off');

    $teacher = Teacher::sole();
    expect($teacher->user_id)->toBe($user->id)->and($teacher->full_name)->toBe('Older Teacher Account');

    // Opening the list again does not add a second record.
    Livewire::test(TeacherIndex::class)->assertSee('Older Teacher Account');
    expect(Teacher::count())->toBe(1);

    // Changing an admin to teacher gives them a teacher record too.
    $admin = User::factory()->admin()->create(['name' => 'Now A Teacher']);
    $this->confirmPassword();
    Livewire::test(UserForm::class, ['user' => $admin])->set('role', 'teacher')->call('save')->assertHasNoErrors();
    expect(Teacher::where('user_id', $admin->id)->exists())->toBeTrue();
});
