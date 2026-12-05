<?php

namespace App\Core\Auth;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/**
 * Changes roles and per-user permissions, enforcing the module lock:
 * a teacher can never hold a "system" or "jamaat" permission.
 */
class PermissionAssignmentService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Replace the user's extra (direct) permissions.
     *
     * @param  list<string>  $permissions
     */
    public function syncExtraPermissions(User $user, array $permissions, User $actor): void
    {
        $permissions = array_values(array_unique($permissions));
        $role = $user->primaryRole();

        $grantable = $role === Role::Teacher ? PermissionCatalogue::TEACHER_GRANTABLE : [];

        foreach ($permissions as $name) {
            if (! in_array($name, $grantable, true)) {
                throw BusinessRuleException::because('users.errors.permission_not_grantable', ['permission' => $name]);
            }

            // Second, independent check against the database module column.
            $module = Permission::query()->where('name', $name)->value('module');
            if ($role === Role::Teacher && $module !== PermissionCatalogue::MODULE_MADRASA) {
                throw BusinessRuleException::because('users.errors.permission_not_grantable', ['permission' => $name]);
            }
        }

        DB::transaction(function () use ($user, $permissions, $actor): void {
            $before = $user->getDirectPermissions()->pluck('name')->sort()->values()->all();
            $user->syncPermissions($permissions);
            $after = collect($permissions)->sort()->values()->all();

            if ($before !== $after) {
                $this->audit->record('permissions_changed', $user, ['permissions' => $before], ['permissions' => $after], "by user #{$actor->id}");
            }
        });
    }

    public function changeRole(User $user, Role $role, User $actor): void
    {
        if ($user->is($actor)) {
            throw BusinessRuleException::because('users.errors.cannot_change_own_role');
        }

        $current = $user->primaryRole();

        if ($current === $role) {
            return;
        }

        if ($current === Role::JamaatAdmin && $this->isLastActiveAdmin($user)) {
            throw BusinessRuleException::because('users.errors.last_admin');
        }

        DB::transaction(function () use ($user, $role, $current): void {
            $user->syncRoles([$role->value]);
            $user->syncPermissions([]); // extra grants never carry over between roles
            $this->audit->record('role_changed', $user, ['role' => $current?->value], ['role' => $role->value]);
        });
    }

    public function isLastActiveAdmin(User $user): bool
    {
        if (! $user->isAdmin() || ! $user->is_active) {
            return false;
        }

        return User::role(Role::JamaatAdmin->value)->active()->whereKeyNot($user->id)->doesntExist();
    }
}
