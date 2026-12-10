<?php

use App\Core\Auth\PermissionCatalogue;
use App\Core\Auth\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Correcting attendance, reopening marks, publishing results and principal remarks
     * now come with the teacher role instead of being granted one teacher at a time.
     */
    public function up(): void
    {
        $role = RoleModel::query()->where('name', Role::Teacher->value)->where('guard_name', 'web')->first();

        if ($role) {
            $role->syncPermissions(PermissionCatalogue::TEACHER_DEFAULTS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = RoleModel::query()->where('name', Role::Teacher->value)->where('guard_name', 'web')->first();

        $role?->syncPermissions(['madrasa.teach', 'attendance.mark', 'marks.enter', 'madrasa.reports']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
