<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

require_once __DIR__.'/Fixtures.php';

/*
| Feature tests run against the MySQL/MariaDB test database (masjid_testing),
| because the schema relies on CHECK constraints and generated columns.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');
