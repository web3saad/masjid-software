<?php

use App\Core\Audit\AuditLog;
use App\Models\User;
use App\Modules\Admin\Livewire\Users\Form;
use App\Modules\Admin\Livewire\Users\Index;
use App\Modules\Admin\Livewire\Users\Show;
use App\Modules\Madrasa\Academics\Models\Subject;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use App\Modules\Madrasa\Teachers\Models\TeacherClassAssignment;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Main Admin']);
    $this->actingAs($this->admin);
});

it('creates a teacher account with the password the admin chose, no forced change', function () {
    Livewire::test(Form::class)
        ->set('name', 'Ustad Ahmed')
        ->set('username', '  Ahmed.Ustad ')
        ->set('role', 'teacher')
        ->set('password', 'Madrasa2026x')
        ->set('password_confirmation', 'Madrasa2026x')
        ->set('locale', 'ml')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $user = User::where('username', 'ahmed.ustad')->firstOrFail();

    expect(Hash::check('Madrasa2026x', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->isTeacher())->toBeTrue()
        ->and($user->teacher)->not->toBeNull()
        ->and($user->teacher->resident->full_name)->toBe('Ustad Ahmed')
        ->and($user->locale)->toBe('ml')
        ->and($user->email)->toBeNull();

    expect(AuditLog::where('event', 'created')->where('auditable_type', 'user')->where('auditable_id', $user->id)->value('new_values'))
        ->not->toHaveKey('password', 'Madrasa2026x');
});

it('assigns the chosen classes to a new teacher, keeping other teachers\' assignments', function () {
    $m = madrasaSetup();
    (new ReferenceDataSeeder)->run();
    $subjects = Subject::query()->orderBy('sort_order')->limit(2)->get();
    foreach ($subjects as $i => $s) {
        app(AcademicService::class)->setClassSubject($m['year']->id, $m['class']->id, $s->id, '100', '35', $i);
    }
    $service = app(TeacherService::class);
    $existing = $service->create(['full_name' => 'Old Teacher', 'gender' => 'male'], ['joining_date' => now()->toDateString()]);
    $service->assignClass($existing, $m['division'], true);
    $service->assignSubject($existing, $m['division'], $subjects[0]->id);

    Livewire::test(Form::class)
        ->set('name', 'Ustad Bilal')->set('username', 'bilal')->set('role', 'teacher')
        ->set('password', 'Madrasa2026x')->set('password_confirmation', 'Madrasa2026x')
        ->set('divisionIds', [(string) $m['division']->id])
        ->call('save')->assertHasNoErrors();

    $teacher = User::where('username', 'bilal')->sole()->teacher;

    expect($teacher->assignedDivisionIds($m['year']))->toBe([$m['division']->id])
        ->and(TeacherClassAssignment::where('teacher_id', $teacher->id)->value('is_class_teacher'))->toBeFalse()
        ->and(TeacherSubjectAssignment::where('division_id', $m['division']->id)->where('subject_id', $subjects[0]->id)->value('teacher_id'))->toBe($existing->id)
        ->and(TeacherSubjectAssignment::where('division_id', $m['division']->id)->where('subject_id', $subjects[1]->id)->value('teacher_id'))->toBe($teacher->id);
});

it('validates new accounts', function () {
    User::factory()->create(['username' => 'taken']);

    Livewire::test(Form::class)
        ->set('name', '')
        ->set('username', 'taken')
        ->set('password', 'short')
        ->set('password_confirmation', 'different')
        ->call('save')
        ->assertHasErrors(['name' => 'required', 'username' => 'unique', 'password']);

    Livewire::test(Form::class)
        ->set('name', 'X')
        ->set('username', 'bad name!')
        ->call('save')
        ->assertHasErrors(['username' => 'regex', 'password' => 'required']);
});

it('keeps an existing email when an account is edited', function () {
    $teacher = User::factory()->teacher()->create(['email' => 'kept@example.com']);

    Livewire::test(Form::class, ['user' => $teacher])->set('name', 'Renamed')->call('save')->assertHasNoErrors();

    expect($teacher->fresh()->email)->toBe('kept@example.com')->and($teacher->fresh()->name)->toBe('Renamed');
});

it('lists, searches and filters users', function () {
    User::factory()->teacher()->create(['name' => 'Yusuf Faizy', 'username' => 'yusuf']);
    User::factory()->teacher()->inactive()->create(['name' => 'Old Teacher', 'username' => 'old']);

    Livewire::test(Index::class)
        ->assertSee('Yusuf Faizy')->assertSee('Old Teacher')
        ->set('search', 'yusuf')->assertSee('Yusuf Faizy')->assertDontSee('Old Teacher')
        ->set('search', '')->set('status', 'inactive')->assertSee('Old Teacher')->assertDontSee('Yusuf Faizy')
        ->set('status', '')->set('role', 'jamaat_admin')->assertSee('Main Admin')->assertDontSee('Yusuf Faizy');
});

it('ignores sorting by an unknown column', function () {
    Livewire::test(Index::class)->call('sort', 'password')->assertSet('sortBy', 'name');
});

it('resets a password: new temporary password, forced change, sessions ended', function () {
    $teacher = User::factory()->teacher()->create();
    DB::table('user_sessions')->insert(['id' => 'sess-1', 'user_id' => $teacher->id, 'payload' => '', 'last_activity' => time()]);

    $this->confirmPassword();
    $component = Livewire::test(Show::class, ['user' => $teacher])->call('resetPassword');

    $teacher->refresh();
    expect(Hash::check($component->get('temporaryPassword'), $teacher->password))->toBeTrue()
        ->and($teacher->must_change_password)->toBeTrue()
        ->and(DB::table('user_sessions')->where('user_id', $teacher->id)->count())->toBe(0);
});

it('requires a recent password confirmation before resetting a password', function () {
    $teacher = User::factory()->teacher()->create();
    $before = $teacher->password;

    Livewire::test(Show::class, ['user' => $teacher])
        ->call('resetPassword')
        ->assertRedirect(route('password.confirm'));

    expect($teacher->fresh()->password)->toBe($before);
});

it('deactivates and reactivates an account', function () {
    $teacher = User::factory()->teacher()->create();

    Livewire::test(Show::class, ['user' => $teacher])->call('deactivate');
    expect($teacher->fresh()->is_active)->toBeFalse()
        ->and($teacher->fresh()->deactivated_by)->toBe($this->admin->id);

    Livewire::test(Show::class, ['user' => $teacher])->call('activate');
    expect($teacher->fresh()->is_active)->toBeTrue();
});

it('refuses to deactivate the last admin (yourself)', function () {
    Livewire::test(Show::class, ['user' => $this->admin])
        ->call('deactivate')
        ->assertDispatched('toast', type: 'danger');

    expect($this->admin->fresh()->is_active)->toBeTrue();
});

it('gives teachers the head-teacher permissions through the role and refuses extra ones', function () {
    $teacher = User::factory()->teacher()->create();
    $this->confirmPassword();

    foreach (['attendance.correct', 'marks.unlock', 'results.publish', 'results.principal_remarks'] as $permission) {
        expect($teacher->can($permission))->toBeTrue();
    }

    // A forged request trying to slip in a Jamaat permission is refused.
    Livewire::test(Show::class, ['user' => $teacher])
        ->set('extraPermissions', ['accounts.approve'])
        ->call('savePermissions')
        ->assertDispatched('toast', type: 'danger');
    expect($teacher->fresh()->can('accounts.approve'))->toBeFalse();
});

it('changes a role only after password confirmation', function () {
    $teacher = User::factory()->teacher()->create();

    Livewire::test(Form::class, ['user' => $teacher])
        ->set('role', 'jamaat_admin')
        ->call('save')
        ->assertRedirect(route('password.confirm'));
    expect($teacher->fresh()->isAdmin())->toBeFalse();

    $this->confirmPassword();
    Livewire::test(Form::class, ['user' => $teacher])
        ->set('role', 'jamaat_admin')
        ->call('save')
        ->assertRedirect(route('admin.users.show', $teacher));
    expect($teacher->fresh()->isAdmin())->toBeTrue();
});

it('forbids teachers from using user-management components', function () {
    $this->actingAs(User::factory()->teacher()->create());

    Livewire::test(Index::class)->assertForbidden();
    Livewire::test(Form::class)->assertForbidden();
});
