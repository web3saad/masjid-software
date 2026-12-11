<?php

namespace App\Console\Commands;

use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Services\MasjidDataEraser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Erases the records of every masjid whose trial or paid period ended more than the
 * retention period ago (config platform.data_retention_days) and that has not renewed.
 * Suspended and cancelled masjids are never erased automatically. Runs daily.
 */
class PurgeExpiredMasjids extends Command
{
    protected $signature = 'app:purge-expired-masjids {--dry-run : List what would be erased, erase nothing}';

    protected $description = 'Erase the records of masjids whose plan ended more than the retention period ago';

    public function handle(MasjidDataEraser $eraser): int
    {
        $due = Masjid::dueForDeletion();

        if ($due->isEmpty()) {
            $this->info('No masjid is due for deletion.');

            return self::SUCCESS;
        }

        foreach ($due as $masjid) {
            $line = "#{$masjid->id} {$masjid->name} — plan ended {$masjid->endsOn()->toDateString()}, due {$masjid->deletesOn()->toDateString()}";

            if ($this->option('dry-run')) {
                $this->line('Would erase '.$line);

                continue;
            }

            $counts = $eraser->erase($masjid);
            Log::warning('Erased an expired masjid\'s records', ['masjid' => $masjid->id, 'name' => $masjid->name, 'rows' => $counts]);
            $this->info('Erased '.$line.' ('.array_sum($counts).' rows and files)');
        }

        return self::SUCCESS;
    }
}
