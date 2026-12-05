<?php

use App\Core\Audit\AuditLog;
use App\Models\User;
use App\Modules\Admin\Livewire\Users\Form;
use App\Modules\Admin\Livewire\Users\Index;
use App\Modules\Admin\Livewire\Users\Show;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Main Admin']);
    $this->actingAs($this->admin);
});

it('creates a teacher account with a one-time temporary password', function () {
    $component = Livewire::test(Form::class)
        ->set('name', 'Ustad Ahmed')
        ->set('username', '  Ahmed.Ustad ')
        ->set('email', '')
        ->set('role', 'teacher')
        ->set('locale', 'ml')
        ->call('save')
        ->assertHasNoErrors();

    $user = User::where('username', 'ahmed.ustad')->firstOrFail();
    $temporary = $component->get('temporaryPassword');

    expect($temporary)->toHaveLength(12)
        ->and(Hash::check($temporary, $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->isTeacher())->toBeTrue()
        ->and($user->locale)->toBe('ml')
        ->and($user->email)->toBeNull();

    $component->assertSee($temporary);
    expect(AuditLog::where('event', 'created')->where('auditable_type', 'user')->where('auditable_id', $user->id)->value('new_values'))
        ->not->toHaveKey('password', $temporary);
});

it('validates new accounts', function () {
    User::factory()->create(['username' => 'taken']);

    Livewire::test(Form::class)
        ->set('name', '')
        ->set('username', 'taken')
        ->set('email', 'not-an-email')
        ->call('save')
        ->assertHasErrors(['name' => 'required', 'username' => 'unique', 'email' => 'email']);

    Livewire::test(Form::class)
        ->set('name', 'X')
        ->set('username', 'bad name!')
        ->call('save')
        ->assertHasErrors(['username' => 'regex']);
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

it('saves grantable extra permissions and rejects tampered ones', function () {
    $teacher = User::factory()->teacher()->create();
    $this->confirmPassword();

    Livewire::test(Show::class, ['user' => $teacher])
        ->set('extraPermissions', ['results.publish', 'marks.unlock'])
        ->call('savePermissions');
    expect($teacher->fresh()->can('marks.unlock'))->toBeTrue();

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
