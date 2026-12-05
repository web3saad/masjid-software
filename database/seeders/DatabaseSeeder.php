<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe seeding only. No users and no sample data are created here:
 * the first administrator is created with `php artisan app:create-admin`.
 * Sample data for development: `php artisan db:seed --class=DevelopmentSeeder`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ReferenceDataSeeder::class,
        ]);
    }
}
