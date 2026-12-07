<?php

namespace App\Console\Commands;

use App\Core\Auth\Role;
use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Community\Models\Household;
use App\Modules\Platform\Models\Masjid;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Console\Command;

/** Fills a masjid with realistic sample data so it can be tried out (families, accounts, madrasa, records). */
class SeedSampleData extends Command
{
    protected $signature = 'app:sample-data
        {masjid : Id of the masjid to fill}
        {--force : Add the sample data even if the masjid already has households}
        {--collections : Only add monthly dues and a special collection (for a masjid that already has sample data)}';

    protected $description = 'Add sample families, accounts, madrasa and records to one masjid, for testing';

    public function handle(Tenancy $tenancy): int
    {
        $masjid = Masjid::query()->find($this->argument('masjid'));

        if ($masjid === null) {
            $this->error('No masjid with that id.');

            return self::FAILURE;
        }

        $admin = $tenancy->run($masjid, fn () => User::query()->role(Role::JamaatAdmin->value)->orderBy('id')->first());

        if ($admin === null) {
            $this->error('This masjid has no administrator yet.');

            return self::FAILURE;
        }

        if ($this->option('collections')) {
            (new DevelopmentSeeder)->seedCollections($masjid, $admin);
            $this->info("Monthly dues and a special collection added to \"{$masjid->name}\".");

            return self::SUCCESS;
        }

        if (! $this->option('force') && $tenancy->run($masjid, fn () => Household::query()->exists())) {
            $this->error('This masjid already has data. Use --force to add the sample data anyway.');

            return self::FAILURE;
        }

        // Teacher logins are unique across all masjids, so they carry the masjid id.
        $teacher = 'teacher'.$masjid->id;
        $second = 'ustad'.$masjid->id;

        (new DevelopmentSeeder)->seedMasjid($masjid, $admin, $teacher, $second);

        $this->info("Sample data added to \"{$masjid->name}\".");
        $this->line("  Administrator: {$admin->username} (your own password)");
        $this->line("  Teachers:      {$teacher} and {$second} — password Teacher@12345");

        return self::SUCCESS;
    }
}
