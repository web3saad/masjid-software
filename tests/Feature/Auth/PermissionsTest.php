<?php

use App\Core\Audit\AuditLog;
use App\Core\Auth\PermissionAssignmentService;
use App\Core\Auth\PermissionCatalogue;
use App\Core\Auth\Role;
use App\Core\Auth\UserAccountService;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;

it('gives teachers exactly the default Madrasa permissions', function () {
    $teacher = User::factory()->teacher()->create();

    expect($teacher->getAllPermissions()->pluck('name')->sort()->values()->all())
        ->toBe(collect(PermissionCatalogue::TEACHER_DEFAULTS)->sort()->values()->all());

    foreach (PermissionCatalogue::PERMISSIONS as $name => $module) {
        if ($module !== PermissionCatalogue::MODULE_MADRASA) {
            expect($teacher->can($name))->toBeFalse("teacher must not have {$name}");
        }
    }
});

it('gives admins every administrative permission but not the teacher workspace', function () {
    $admin = User::factory()->admin()->create();

    foreach (PermissionCatalogue::adminPermissions() as $name) {
        expect($admin->can($name))->toBeTrue();
    }
    expect($admin->can('madrasa.teach'))->toBeFalse();
});

it('never lets a teacher receive a Jamaat or system permission', function (string $permission) {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();

    expect(fn () => app(PermissionAssignmentService::class)->syncExtraPermissions($teacher, [$permission], $admin))
        ->toThrow(BusinessRuleException::class);

    expect($teacher->fresh()->can($permission))->toBeFalse();
})->with(['accounts.approve', 'households.view', 'welfare.confidential', 'users.manage', 'settings.manage']);

it('gives every teacher the Madrasa head-teacher permissions through the role', function () {
    $teacher = User::factory()->teacher()->create();

    foreach (['attendance.correct', 'marks.unlock', 'results.publish', 'results.principal_remarks'] as $permission) {
        expect($teacher->can($permission))->toBeTrue();
    }

    expect($teacher->getDirectPermissions())->toBeEmpty();
});

it('protects the last active administrator', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $accounts = app(UserAccountService::class);

    $accounts->deactivate($other, $admin); // allowed: another admin remains

    expect(fn () => app(PermissionAssignmentService::class)->changeRole($admin, Role::Teacher, $other))
        ->toThrow(BusinessRuleException::class);
});

it('does not let users deactivate themselves or change their own role', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    expect(fn () => app(UserAccountService::class)->deactivate($admin, $admin))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(PermissionAssignmentService::class)->changeRole($admin, Role::Teacher, $admin))->toThrow(BusinessRuleException::class);
});

it('clears extra permissions when a role changes', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $teacher->givePermissionTo('marks.unlock'); // a direct grant left over from before

    app(PermissionAssignmentService::class)->changeRole($teacher, Role::JamaatAdmin, $admin);

    expect($teacher->fresh()->getDirectPermissions())->toBeEmpty()
        ->and($teacher->fresh()->isAdmin())->toBeTrue();
});
