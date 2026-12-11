<?php

namespace App\Modules\Platform\Services;

use App\Core\Auth\Role;
use App\Models\User;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Mail\SubscriptionReminder;
use App\Modules\Platform\Models\Masjid;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * E-mail reminders about a masjid's trial or plan. At most one is due for a masjid on any day,
 * and each is sent once per end date (a renewal moves the end date, so the next cycle starts afresh).
 */
final class ReminderService
{
    public const TRIAL_ENDING = 'trial_ending';

    public const PLAN_ENDING = 'plan_ending';

    public const ENDED = 'ended';

    public const DELETION = 'deletion';

    /** Days before the end that the "ending" reminders start. */
    private const TRIAL_DAYS_BEFORE = 3;

    private const PLAN_DAYS_BEFORE = 7;

    /** Days before the records are erased that the final warning goes out. */
    private const DELETION_DAYS_BEFORE = 7;

    /** The reminder this masjid should get today, or null. */
    public function due(Masjid $masjid, ?CarbonImmutable $today = null): ?string
    {
        $today ??= CarbonImmutable::today();
        $end = $masjid->endsOn();

        if ($end === null || $masjid->data_deleted_at !== null
            || ! in_array($masjid->status, [MasjidStatus::Trial, MasjidStatus::Active], true)) {
            return null;
        }

        $left = (int) $today->diffInDays($end, false);

        if ($left >= 0) {
            return match (true) {
                $masjid->status === MasjidStatus::Trial && $left <= self::TRIAL_DAYS_BEFORE => self::TRIAL_ENDING,
                $masjid->status === MasjidStatus::Active && $left <= self::PLAN_DAYS_BEFORE => self::PLAN_ENDING,
                default => null,
            };
        }

        $untilDeletion = (int) $today->diffInDays($masjid->deletesOn(), false);

        return match (true) {
            $untilDeletion <= 0 => null, // erased by tonight's purge: too late to warn
            $untilDeletion <= self::DELETION_DAYS_BEFORE => self::DELETION,
            default => self::ENDED,
        };
    }

    public function alreadySent(Masjid $masjid, string $kind): bool
    {
        return DB::table('masjid_reminders')
            ->where(['masjid_id' => $masjid->id, 'kind' => $kind, 'ends_on' => $masjid->endsOn()->toDateString()])
            ->exists();
    }

    /**
     * Who is told: the masjid's contact address and every active administrator with an address.
     *
     * @return array<string, array{name: string, locale: string}> keyed by lower-case address
     */
    public function recipients(Masjid $masjid): array
    {
        $admins = User::query()->withoutGlobalScopes()
            ->where('masjid_id', $masjid->id)->where('is_active', true)->whereNotNull('email')
            ->role(Role::JamaatAdmin->value)->orderBy('id')->get();

        $locale = $admins->first()?->locale ?? config('app.locale');
        $found = [];

        if ($masjid->contact_email) {
            $found[mb_strtolower($masjid->contact_email)] = ['name' => $masjid->contact_name, 'locale' => $locale];
        }

        foreach ($admins as $admin) {
            $found[mb_strtolower($admin->email)] ??= ['name' => $admin->name, 'locale' => $admin->locale ?? $locale];
        }

        return $found;
    }

    /**
     * Sends today's reminder to a masjid, unless it was already sent for this end date.
     *
     * @return int how many addresses were mailed (0 = nothing due, already sent, or nobody to tell)
     */
    public function send(Masjid $masjid, ?CarbonImmutable $today = null): int
    {
        $kind = $this->due($masjid, $today);

        if ($kind === null || $this->alreadySent($masjid, $kind)) {
            return 0;
        }

        $sent = 0;

        foreach ($this->recipients($masjid) as $email => $who) {
            try {
                Mail::to($email)->locale($who['locale'])->send(new SubscriptionReminder($masjid, $kind, $who['name']));
                $sent++;
            } catch (Throwable $e) {
                Log::warning('Reminder e-mail failed', ['masjid' => $masjid->id, 'kind' => $kind, 'error' => $e->getMessage()]);
            }
        }

        // Recorded only when someone was reached, so a mail outage or a missing address is retried tomorrow.
        if ($sent > 0) {
            DB::table('masjid_reminders')->insert([
                'masjid_id' => $masjid->id, 'kind' => $kind, 'ends_on' => $masjid->endsOn()->toDateString(),
                'recipients' => $sent, 'sent_at' => now(),
            ]);
        }

        return $sent;
    }
}
