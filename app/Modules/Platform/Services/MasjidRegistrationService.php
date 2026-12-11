<?php

namespace App\Modules\Platform\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Role;
use App\Core\Notifications\Notifier;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use Carbon\CarbonImmutable;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Facades\DB;

/** A new masjid signs up: its record, starter data and first administrator, on a free trial. */
class MasjidRegistrationService
{
    public function __construct(
        private readonly Tenancy $tenancy,
        private readonly Settings $settings,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{masjid_name: string, city: string, district?: ?string, state?: ?string, address?: ?string,
     *     contact_name: string, phone: string, email?: ?string, username: string, password: string, locale: string, plan_id?: ?int, terms?: bool}  $data
     * @return array{0: Masjid, 1: User}
     */
    public function register(array $data): array
    {
        [$masjid, $user] = DB::transaction(function () use ($data): array {
            $plan = Plan::query()->active()->find($data['plan_id'] ?? null) ?? Plan::query()->active()->first();

            $masjid = Masjid::create([
                'name' => $data['masjid_name'],
                'city' => $data['city'],
                'district' => $data['district'] ?? null,
                'state' => $data['state'] ?? null,
                'address' => $data['address'] ?? null,
                'contact_name' => $data['contact_name'],
                'contact_phone' => $data['phone'],
                'contact_email' => $data['email'] ?? null,
                'plan_id' => $plan?->id,
                'status' => MasjidStatus::Trial,
                'trial_ends_at' => CarbonImmutable::today()->addDays((int) config('platform.trial_days')),
                'terms_accepted_at' => empty($data['terms']) ? null : now(),
            ]);

            $user = $this->tenancy->run($masjid, function () use ($masjid, $data): User {
                (new ReferenceDataSeeder)->run();

                $name = ['en' => $masjid->name, 'kn' => $masjid->name, 'ml' => $masjid->name];
                $this->settings->set('org.jamaat_name', $name);
                $this->settings->set('org.address', collect([$data['address'] ?? null, $masjid->city])->filter()->implode(', '));
                $this->settings->set('org.phone', $masjid->contact_phone);

                $user = User::create([
                    'name' => $data['contact_name'],
                    'username' => $data['username'],
                    'email' => $data['email'] ?? null,
                    'password' => $data['password'],
                    'locale' => $data['locale'],
                    'is_active' => true,
                    'must_change_password' => false,
                ]);
                $user->forceFill(['password_changed_at' => now()])->save();
                $user->assignRole(Role::JamaatAdmin->value);

                $this->audit->record('masjid_registered', $masjid, null, ['name' => $masjid->name, 'username' => $user->username]);

                return $user;
            });

            return [$masjid, $user];
        });

        $this->notifier->send(
            User::query()->withoutGlobalScopes()->where('is_platform_admin', true)->whereNull('masjid_id')->where('is_active', true)->get(),
            'masjid_registered', ['name' => $masjid->name, 'city' => $masjid->city],
            route('platform.masjids.show', $masjid), 'landmark',
        );

        return [$masjid, $user];
    }
}
