<?php

namespace App\Console\Commands;

use App\Core\Notifications\Notifier;
use App\Modules\Accounting\Services\ContributionDueService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** Creates this month's contribution dues. Scheduled for the 1st; safe to run again. */
class GenerateMonthlyDues extends Command
{
    protected $signature = 'app:generate-dues {month? : Month as YYYY-MM (default: this month)}';

    protected $description = 'Create the monthly contribution dues for every active household';

    public function handle(ContributionDueService $dues, Notifier $notifier): int
    {
        $arg = $this->argument('month');

        if ($arg !== null && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $arg)) {
            $this->components->error('Month must look like 2026-12.');

            return self::FAILURE;
        }

        $month = $arg ? CarbonImmutable::createFromFormat('!Y-m', $arg) : CarbonImmutable::now()->startOfMonth();
        $count = $dues->generate($month);

        if ($count > 0) {
            $notifier->toPermission('accounts.view', 'dues_generated',
                ['month' => $month->translatedFormat('F Y'), 'count' => $count], route('jamaat.accounts.dues'), icon: 'calendar');
        }

        $this->components->info("Created {$count} dues for {$month->format('Y-m')}.");

        return self::SUCCESS;
    }
}
