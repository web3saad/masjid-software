<?php

namespace App\Console\Commands;

use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Services\ReminderService;
use Illuminate\Console\Command;

/** Daily: e-mails masjids whose trial or plan is about to end, has ended, or is about to be erased. */
class SendReminders extends Command
{
    protected $signature = 'app:send-reminders {--dry-run : List who would be mailed, send nothing}';

    protected $description = 'E-mail renewal and deletion reminders to masjids';

    public function handle(ReminderService $reminders): int
    {
        $count = 0;

        foreach (Masjid::query()->with('plan')->orderBy('id')->get() as $masjid) {
            $kind = $reminders->due($masjid);

            if ($kind === null || $reminders->alreadySent($masjid, $kind)) {
                continue;
            }

            $to = $reminders->recipients($masjid);

            if ($to === []) {
                $this->warn("#{$masjid->id} {$masjid->name}: {$kind} is due but there is no e-mail address to send it to");

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("Would send {$kind} to #{$masjid->id} {$masjid->name} → ".implode(', ', array_keys($to)));

                continue;
            }

            $sent = $reminders->send($masjid);
            $sent > 0
                ? $this->info("Sent {$kind} to #{$masjid->id} {$masjid->name} ({$sent} address".($sent > 1 ? 'es' : '').')')
                : $this->error("#{$masjid->id} {$masjid->name}: {$kind} could not be sent (see the log)");
            $count += $sent;
        }

        $this->line("{$count} e-mail(s) sent.");

        return self::SUCCESS;
    }
}
