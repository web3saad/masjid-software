<?php

namespace Database\Seeders;

use App\Core\Auth\PermissionCatalogue;
use App\Core\Auth\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Production-safe and idempotent. Re-run after adding permissions to the catalogue.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalogue::PERMISSIONS as $name => $module) {
            Permission::query()->updateOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['module' => $module],
            );
        }

        RoleModel::findOrCreate(Role::JamaatAdmin->value, 'web')
            ->syncPermissions(PermissionCatalogue::adminPermissions());

        RoleModel::findOrCreate(Role::Teacher->value, 'web')
            ->syncPermissions(PermissionCatalogue::TEACHER_DEFAULTS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
