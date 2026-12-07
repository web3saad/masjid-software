<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe seeding only: roles and permissions, shared by every masjid.
 * Each masjid's reference data (funds, categories, subjects…) is created when it
 * registers (MasjidRegistrationService). The platform administrator is created with
 * `php artisan app:create-admin --platform`.
 * Sample data for development: `php artisan db:seed --class=DevelopmentSeeder`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
        ]);
    }
}
