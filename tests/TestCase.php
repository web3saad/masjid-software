<?php

namespace Tests;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Roles and permissions exist in every feature test (seeded once per run by RefreshDatabase). */
    protected $seed = true;

    protected $seeder = RolesAndPermissionsSeeder::class;

    /** Pretend the user re-entered their password just now (sensitive actions). */
    protected function confirmPassword(): static
    {
        session()->put('auth.password_confirmed_at', time());

        return $this;
    }
}
