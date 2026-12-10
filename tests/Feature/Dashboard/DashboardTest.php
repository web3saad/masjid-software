<?php

use App\Models\User;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\FinancialYear;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Models\LedgerEntry;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Attendance\Models\Attendance;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Models\TeacherClassAssignment;
use App\Modules\Madrasa\Teaching\Queries\TeacherDashboardQuery;
use Carbon\CarbonImmutable;

it('shows honest empty states on a fresh system', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('jamaat.dashboard'))
        ->assertOk()
        ->assertSee(__('dashboard.jamaat.no_financial_data'))
        ->assertSee(__('dashboard.jamaat.no_residents'));
});

it('computes Jamaat figures from real records', function () {
    $household = Household::factory()->create();
    Resident::factory()->count(2)->create(['household_id' => $household->id, 'gender' => 'male', 'registration_date' => now()]);
    Resident::factory()->create(['household_id' => $household->id, 'gender' => 'female', 'registration_date' => now()]);
    Resident::factory()->create(['household_id' => $household->id, 'status' => 'deceased']);

    $fund = Fund::create(['code' => 'GENERAL', 'name' => ['en' => 'General Fund'], 'type' => 'general']);
    $account = FinancialAccount::create(['name' => 'Cash', 'type' => 'cash']);
    $year = FinancialYear::create(['label' => 'FY', 'starts_on' => now()->subYear(), 'ends_on' => now()->addYear()]);
    $category = IncomeCategory::create(['code' => 'don', 'name' => ['en' => 'Donation'], 'default_fund_id' => $fund->id]);
    $txn = Transaction::create([
        'financial_year_id' => $year->id, 'type' => 'income', 'status' => 'posted', 'transaction_date' => now(),
        'amount' => 12500, 'financial_account_id' => $account->id, 'fund_id' => $fund->id,
        'income_category_id' => $category->id, 'payment_method' => 'cash', 'description' => 'Test donation',
    ]);
    LedgerEntry::create(['transaction_id' => $txn->id, 'financial_account_id' => $account->id, 'fund_id' => $fund->id, 'entry_date' => now(), 'amount' => 12500]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('jamaat.dashboard'))
        ->assertOk()
        ->assertSeeInOrder([__('dashboard.jamaat.households'), '1'])
        ->assertSee('₹12,500.00')
        ->assertSee('General Fund')
        ->assertDontSee(__('dashboard.jamaat.recent_transactions'));
});

it('shows the Madrasa overview with a warning when no academic year exists', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('madrasa.dashboard'))
        ->assertOk()
        ->assertSee(__('dashboard.madrasa.no_year_title'));
});

it('tells a teacher whose login is not linked to a teacher record', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('madrasa.my.dashboard'))
        ->assertOk()
        ->assertSee(__('dashboard.teacher.not_linked_title'));
});

it('shows a teacher only their own assigned classes', function () {
    $year = AcademicYear::create(['name' => '2026-2027', 'starts_on' => now()->subMonths(5), 'ends_on' => now()->addMonths(7), 'is_current' => true, 'status' => 'active']);
    $class1 = MadrasaClass::create(['name' => ['en' => 'Class One'], 'level' => 1]);
    $class2 = MadrasaClass::create(['name' => ['en' => 'Class Two'], 'level' => 2]);
    $mine = Division::create(['academic_year_id' => $year->id, 'class_id' => $class1->id, 'name' => 'A']);
    $notMine = Division::create(['academic_year_id' => $year->id, 'class_id' => $class2->id, 'name' => 'B']);

    $user = User::factory()->teacher()->create();
    $teacher = Teacher::create(['code' => 'T1', 'full_name' => 'Teacher One', 'gender' => 'male', 'user_id' => $user->id, 'joining_date' => now()]);
    TeacherClassAssignment::create(['teacher_id' => $teacher->id, 'division_id' => $mine->id, 'is_class_teacher' => true]);

    $student = Student::create(['code' => 'S1', 'admission_no' => 'A1', 'full_name' => 'Student One', 'gender' => 'male', 'admission_date' => now()]);
    StudentEnrollment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'division_id' => $mine->id, 'enrolled_on' => now()]);

    $this->actingAs($user)->get(route('madrasa.my.dashboard'))
        ->assertOk()
        ->assertSee('Class One – A')
        ->assertDontSee('Class Two – B')
        ->assertSee(__('dashboard.teacher.class_teacher'))
        ->assertSee(__('dashboard.teacher.attendance_pending'));
});

it('lists low-attendance students on the teacher dashboard by their own name', function () {
    $year = AcademicYear::create(['name' => '2026-2027', 'starts_on' => now()->subMonths(5), 'ends_on' => now()->addMonths(7), 'is_current' => true, 'status' => 'active']);
    $class = MadrasaClass::create(['name' => ['en' => 'Class One'], 'level' => 1]);
    $division = Division::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'name' => 'A']);

    $user = User::factory()->teacher()->create();
    $teacher = Teacher::create(['code' => 'T1', 'full_name' => 'Teacher One', 'gender' => 'male', 'user_id' => $user->id, 'joining_date' => now()]);
    TeacherClassAssignment::create(['teacher_id' => $teacher->id, 'division_id' => $division->id, 'is_class_teacher' => true]);

    $student = Student::create(['code' => 'S1', 'admission_no' => 'A1', 'full_name' => 'Often Absent', 'gender' => 'male', 'admission_date' => now()]);
    $enrollment = StudentEnrollment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'division_id' => $division->id, 'enrolled_on' => now()]);

    foreach (range(1, 4) as $day) {
        $date = now()->subDays($day)->toDateString();
        $sheet = AttendanceSheet::create(['division_id' => $division->id, 'attendance_date' => $date, 'session' => 1, 'marked_by' => $user->id]);
        Attendance::create(['attendance_sheet_id' => $sheet->id, 'student_enrollment_id' => $enrollment->id, 'attendance_date' => $date, 'status' => 'absent']);
    }

    $rows = (new TeacherDashboardQuery($teacher, $year, CarbonImmutable::today()))->lowAttendance();

    expect($rows)->toHaveCount(1)->and($rows[0]['name'])->toBe('Often Absent');
});
