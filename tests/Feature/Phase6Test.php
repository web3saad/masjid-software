<?php

use App\Core\Audit\AuditLog;
use App\Core\Notifications\AppNotification;
use App\Core\Notifications\Notifier;
use App\Core\Reports\ReportRegistry;
use App\Core\Settings\Settings;
use App\Models\User;
use App\Modules\Account\Livewire\Notifications;
use App\Modules\Accounting\Models\ContributionDue;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\Fund;
use App\Modules\Accounting\Models\IncomeCategory;
use App\Modules\Accounting\Services\TransactionService;
use App\Modules\Admin\Livewire\Settings as SettingsPage;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Services\StudentService;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use App\Modules\Reports\Livewire\Viewer;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('registers every report under a unique key with a known permission', function () {
    $reports = app(ReportRegistry::class)->all();

    expect($reports)->toHaveCount(15);

    foreach ($reports as $key => $report) {
        expect($report->key())->toBe($key)
            ->and($report->group())->toBeIn(['jamaat', 'madrasa'])
            ->and(__('reports.items.'.$key.'.title'))->not->toStartWith('reports.')
            ->and($this->admin->can($report->permission()))->toBeTrue();
    }
});

it('shows a report on screen and downloads it as CSV and print', function () {
    Resident::factory()->count(3)->create();

    Livewire::test(Viewer::class, ['report' => 'residents'])->assertOk()->assertSee(__('reports.items.residents.title'));

    $csv = $this->get(route('reports.download', ['report' => 'residents', 'format' => 'csv']));
    $csv->assertOk();
    expect(substr_count($csv->streamedContent(), "\n"))->toBeGreaterThanOrEqual(4);

    $this->get(route('reports.download', ['report' => 'residents', 'format' => 'print']))->assertOk();
    expect(AuditLog::where('event', 'exported')->exists())->toBeTrue();
});

it('previews only the first rows of a large residents report but counts and downloads all of them', function () {
    $limit = Viewer::PREVIEW_LIMIT;
    Resident::factory()->count($limit + 15)->create();

    $report = app(ReportRegistry::class)->find('residents');
    $filters = $report->resolveFilters([]);
    $preview = $report->preview($filters, $this->admin, $limit);

    expect($preview['rows'])->toHaveCount($limit)
        ->and($preview['total'])->toBe($limit + 15)
        ->and($preview['totals'])->toBeNull()
        ->and($preview['rows'])->toBe(array_slice($report->rows($filters, $this->admin), 0, $limit));

    Livewire::test(Viewer::class, ['report' => 'residents'])->assertOk()->assertSee((string) ($limit + 15));
    expect(substr_count($this->get(route('reports.download', ['report' => 'residents', 'format' => 'csv']))->streamedContent(), "\n"))
        ->toBeGreaterThanOrEqual($limit + 15);
});

it('reads a masjid\'s settings once per request and sees a change straight away', function () {
    $settings = app(Settings::class);
    $settings->get('org.jamaat_name');

    $queries = 0;
    DB::listen(function () use (&$queries) { $queries++; });
    foreach (range(1, 50) as $i) {
        $settings->localized('org.jamaat_name');
    }
    expect($queries)->toBe(0);

    $settings->set('org.jamaat_name', ['en' => 'Noor Jamaat']);
    expect($settings->localized('org.jamaat_name', 'en'))->toBe('Noor Jamaat');
});

it('returns 404 for an unknown report', function () {
    $this->get('/reports/nope')->assertNotFound();
    $this->get('/reports/nope/download/csv')->assertNotFound();
});

it('keeps teachers out of Jamaat reports and limits Madrasa reports to their divisions', function () {
    $m = madrasaSetup();
    $other = Division::create(['academic_year_id' => $m['year']->id, 'class_id' => $m['class']->id, 'name' => 'B', 'capacity' => 30]);
    $students = app(StudentService::class);
    $students->admit(['full_name' => 'Mine Student', 'gender' => 'male'], ['admission_date' => now()->toDateString()], $m['division']);
    $students->admit(['full_name' => 'Other Student', 'gender' => 'male'], ['admission_date' => now()->toDateString()], $other);

    $service = app(TeacherService::class);
    $teacher = $service->create(['full_name' => 'Teacher One', 'gender' => 'male'], ['joining_date' => now()->toDateString()]);
    $service->createLogin($teacher, 'teacher.one');
    $service->assignClass($teacher, $m['division'], true);
    $user = $teacher->fresh()->user;
    $user->forceFill(['must_change_password' => false])->save();

    $this->actingAs($user)->get('/reports/residents')->assertForbidden();
    $this->actingAs($user)->get('/reports/residents/download/csv')->assertForbidden();

    $rows = app(ReportRegistry::class)->find('student-register')->rows(['division' => ''], $user);
    expect(collect($rows)->pluck(4)->all())->toBe(['Mine Student']);

    $adminRows = app(ReportRegistry::class)->find('student-register')->rows(['division' => ''], $this->admin);
    expect($adminRows)->toHaveCount(2);
});

it('ranks the merit list from computed results', function () {
    $m = madrasaSetup();
    foreach (['Alpha', 'Beta'] as $name) {
        app(StudentService::class)->admit(['full_name' => $name, 'gender' => 'male'], ['admission_date' => now()->toDateString()], $m['division']);
    }
    $x = madrasaExamWithResults($this->admin, $m);

    $report = app(ReportRegistry::class)->find('merit-list');
    $rows = $report->rows($report->resolveFilters(['exam' => (string) $x['exam']->id]), $this->admin);

    expect($rows)->not->toBeEmpty()
        ->and($rows[0][1])->toBe(1)
        ->and($rows[0][2])->toBe('Alpha');
});

it('saves settings and records only the changes in the audit log', function () {
    Livewire::test(SettingsPage::class)
        ->set('jamaatName.en', 'Test Jamaat')
        ->set('attendanceEditDays', 3)
        ->call('save')
        ->assertHasNoErrors();

    $settings = app(Settings::class);
    expect($settings->get('madrasa.attendance_edit_days'))->toBe(3)
        ->and($settings->get('org.jamaat_name')['en'])->toBe('Test Jamaat');

    $log = AuditLog::where('event', 'settings_changed')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and(array_keys($log->new_values))->toContain('madrasa.attendance_edit_days')
        ->and(array_keys($log->new_values))->not->toContain('accounts.fy_start_month');

    Livewire::test(SettingsPage::class)->set('attendanceEditDays', 99)->call('save')->assertHasErrors('attendanceEditDays');
});

it('lets only administrators manage settings and read audit logs', function () {
    $this->get(route('admin.settings'))->assertOk();
    $this->get(route('admin.audit-logs'))->assertOk();
    $this->get(route('admin.login-history'))->assertOk();

    $teacher = User::factory()->teacher()->create();
    $this->actingAs($teacher)->get(route('admin.settings'))->assertForbidden();
    $this->actingAs($teacher)->get(route('admin.audit-logs'))->assertForbidden();
});

it('notifies other approvers when an expense waits for approval', function () {
    $this->seed(ReferenceDataSeeder::class);
    $approver = User::factory()->admin()->create();
    $svc = app(TransactionService::class);
    $cash = FinancialAccount::create(['name' => 'Cash', 'type' => 'cash']);
    $general = Fund::where('code', 'GENERAL')->first();

    $svc->recordIncome(['financial_account_id' => $cash->id, 'income_category_id' => IncomeCategory::where('code', 'general_donation')->value('id'),
        'amount' => '1000', 'transaction_date' => now()->toDateString()]);
    $svc->recordExpense(['financial_account_id' => $cash->id, 'fund_id' => $general->id,
        'expense_category_id' => ExpenseCategory::where('code', 'maintenance')->value('id'),
        'party_name' => 'Vendor', 'amount' => '300', 'transaction_date' => now()->toDateString()]);

    expect($this->admin->notifications()->count())->toBe(0)
        ->and($approver->notifications()->count())->toBe(1);

    $n = $approver->notifications()->first();
    expect($n->type)->toBe(AppNotification::class)
        ->and($n->data['key'])->toBe('approval_needed');

    $this->actingAs($approver);
    Livewire::test(Notifications::class)->assertSee('300')->call('open', $n->id);
    expect($n->fresh()->read_at)->not->toBeNull();
});

it('marks all notifications read', function () {
    app(Notifier::class)->send([$this->admin], 'generic');
    app(Notifier::class)->send([$this->admin], 'generic');

    expect($this->admin->unreadNotifications()->count())->toBe(2);
    $this->get(route('notifications'))->assertOk()->assertSee(__('notifications.messages.generic'));

    Livewire::test(Notifications::class)->call('markAllRead');
    expect($this->admin->unreadNotifications()->count())->toBe(0);
});

it('generates monthly dues from the console and tells the accounts team', function () {
    Household::factory()->create(['monthly_contribution' => 100, 'status' => 'active']);

    $this->artisan('app:generate-dues', ['month' => '2026-11'])->assertSuccessful();
    $this->artisan('app:generate-dues', ['month' => '2026-11'])->assertSuccessful();
    $this->artisan('app:generate-dues', ['month' => 'nope'])->assertFailed();

    expect(ContributionDue::count())->toBe(1)
        ->and($this->admin->notifications()->where('data->key', 'dues_generated')->count())->toBe(1);
});

it('schedules the monthly dues run', function () {
    $events = collect(app(Schedule::class)->events());

    expect($events->contains(fn ($e) => str_contains((string) $e->command, 'app:generate-dues') && $e->expression === '30 0 1 * *'))->toBeTrue();
});
