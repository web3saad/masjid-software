<?php

namespace App\Console\Commands;

use App\Core\Auth\UserAccountService;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Last-resort password reset from the server (e.g. the only admin forgot their password).
 */
class ResetUserPassword extends Command
{
    protected $signature = 'app:reset-password {username : Username of the account}';

    protected $description = 'Give an account a new temporary password (must be changed at next sign-in)';

    public function handle(UserAccountService $accounts): int
    {
        $user = User::query()->where('username', mb_strtolower($this->argument('username')))->first();

        if (! $user) {
            $this->components->error('No account with that username.');

            return self::FAILURE;
        }

        $temporary = $accounts->temporaryPassword();
        $user->forceFill(['password' => $temporary, 'must_change_password' => true, 'is_active' => true])->save();
        $accounts->endSessions($user);

        $this->components->info("Temporary password for {$user->username}: {$temporary}");
        $this->components->warn('It must be changed at the next sign-in. All existing sessions were ended.');

        return self::SUCCESS;
    }
}
