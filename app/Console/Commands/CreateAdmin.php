<?php

namespace App\Console\Commands;

use App\Core\Auth\PasswordRules;
use App\Core\Auth\Role;
use App\Core\Auth\UserAccountService;
use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Platform\Models\Masjid;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates the first Jamaat administrator. No default credentials exist anywhere.
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Full name}
        {--username= : Username used to sign in}
        {--email= : Optional email}
        {--password= : Password (prompted securely when omitted)}
        {--masjid= : Id of the masjid this administrator belongs to (needed when there is more than one)}
        {--platform : Create a platform administrator instead: runs the service, belongs to no masjid}';

    protected $description = 'Create a Jamaat administrator account, or a platform administrator with --platform';

    public function handle(UserAccountService $accounts, Tenancy $tenancy): int
    {
        $masjid = null;

        if (! $this->option('platform')) {
            $masjid = $this->option('masjid')
                ? Masjid::query()->find($this->option('masjid'))
                : (Masjid::query()->count() === 1 ? Masjid::query()->first() : null);

            if (! $masjid) {
                $this->components->error('Pass --masjid=<id> (see the platform console), or --platform for a platform administrator.');

                return self::FAILURE;
            }
        }

        // Prompt only for what was not passed as an option, and only in an interactive terminal.
        $interactive = $this->input->isInteractive();
        $ask = fn (string $option, callable $prompt) => $this->option($option) ?? ($interactive ? $prompt() : null);

        $data = [
            'name' => $ask('name', fn () => text('Full name', required: true)),
            'username' => mb_strtolower(trim((string) $ask('username', fn () => text('Username', required: true)))),
            'email' => $ask('email', fn () => text('Email (optional)')) ?: null,
            'locale' => config('app.locale'),
        ];

        $password = (string) $ask('password', fn () => password('Password (min. 10 characters, letters and numbers)', required: true));
        $confirmation = $this->option('password') ?? ($interactive ? password('Confirm password', required: true) : '');

        $validator = Validator::make($data + ['password' => $password, 'password_confirmation' => $confirmation], [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'password' => PasswordRules::rules($data['username']),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        if ($masjid === null) {
            $user = User::query()->forceCreate([
                'name' => $data['name'], 'username' => $data['username'], 'email' => $data['email'], 'locale' => $data['locale'],
                'password' => $password, 'is_active' => true, 'is_platform_admin' => true, 'must_change_password' => false, 'password_changed_at' => now(),
            ]);
            $this->components->info("Platform administrator \"{$user->username}\" created. Sign in at ".url('/login'));

            return self::SUCCESS;
        }

        $user = $tenancy->run($masjid, function () use ($accounts, $data, $password) {
            [$user] = $accounts->create($data, Role::JamaatAdmin);
            $user->forceFill(['password' => $password, 'must_change_password' => false, 'password_changed_at' => now()])->save();

            return $user;
        });

        $this->components->info("Administrator \"{$user->username}\" created for {$masjid->name}. Sign in at ".url('/login'));

        return self::SUCCESS;
    }
}
