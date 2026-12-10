<?php

namespace App\Core\Auth;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Account lifecycle: create, update, reset password, (de)activate, end sessions.
 */
class UserAccountService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PermissionAssignmentService $permissions,
    ) {}

    /**
     * Create an account. With a password chosen by the admin, the user signs in with it directly;
     * without one, a one-time temporary password is generated and must be changed at first sign-in.
     *
     * @param  array{name: string, username: string, email?: ?string, locale?: string, password?: ?string}  $data
     * @return array{0: User, 1: string} the user and the password
     */
    public function create(array $data, Role $role): array
    {
        $chosen = filled($data['password'] ?? null);
        $password = $chosen ? $data['password'] : $this->temporaryPassword();

        $user = DB::transaction(function () use ($data, $role, $password, $chosen): User {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'locale' => $data['locale'] ?? config('app.locale'),
                'password' => $password,
                'must_change_password' => ! $chosen,
                'password_changed_at' => $chosen ? now() : null,
                'is_active' => true,
            ]);

            $user->assignRole($role->value);
            $this->audit->record('role_assigned', $user, null, ['role' => $role->value]);

            return $user;
        });

        return [$user, $password];
    }

    /**
     * An email is only changed when one is passed; the admin user form no longer asks for it.
     *
     * @param  array{name: string, username: string, email?: ?string, locale: string}  $data
     */
    public function update(User $user, array $data): User
    {
        $user->fill([
            'name' => $data['name'],
            'username' => $data['username'],
            'locale' => $data['locale'],
        ] + (array_key_exists('email', $data) ? ['email' => $data['email']] : []))->save();

        return $user;
    }

    /**
     * Admin reset: new temporary password, forced change at next login, all sessions ended.
     */
    public function resetPassword(User $user, User $actor): string
    {
        $temporary = $this->temporaryPassword();

        DB::transaction(function () use ($user, $temporary, $actor): void {
            $user->forceFill([
                'password' => $temporary,
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            $this->endSessions($user);
            $this->audit->record('password_reset_by_admin', $user, null, null, "by user #{$actor->id}");
        });

        return $temporary;
    }

    public function deactivate(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw BusinessRuleException::because('users.errors.cannot_deactivate_self');
        }

        if ($this->permissions->isLastActiveAdmin($user)) {
            throw BusinessRuleException::because('users.errors.last_admin');
        }

        DB::transaction(function () use ($user, $actor): void {
            $user->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
                'deactivated_by' => $actor->id,
                'remember_token' => Str::random(60),
            ])->save();

            $this->endSessions($user);
        });
    }

    public function activate(User $user): void
    {
        $user->forceFill([
            'is_active' => true,
            'deactivated_at' => null,
            'deactivated_by' => null,
        ])->save();
    }

    /**
     * The user changes their own password (forced change or from the profile).
     * Every other session of this user is ended.
     */
    public function changeOwnPassword(User $user, string $newPassword, ?string $keepSessionId): void
    {
        DB::transaction(function () use ($user, $newPassword, $keepSessionId): void {
            $user->forceFill([
                'password' => $newPassword,
                'must_change_password' => false,
                'password_changed_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            $this->endSessions($user, $keepSessionId);

            LoginHistory::create([
                'user_id' => $user->id,
                'username_attempted' => $user->username,
                'event' => LoginEvent::PasswordChanged,
                'ip_address' => request()->ip(),
                'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
            ]);
        });
    }

    /**
     * Delete the user's database sessions (immediate logout everywhere, optionally keeping one).
     */
    public function endSessions(User $user, ?string $exceptSessionId = null): int
    {
        return DB::table(config('session.table'))
            ->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($q) => $q->where('id', '!=', $exceptSessionId))
            ->delete();
    }

    /**
     * 12 characters, no look-alike characters (0/O, 1/l/I), always letters and digits.
     */
    public function temporaryPassword(): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $all = $letters.$digits;

        $chars = [$letters[random_int(0, strlen($letters) - 1)], $digits[random_int(0, strlen($digits) - 1)]];
        while (count($chars) < 12) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        shuffle($chars);

        return implode('', $chars);
    }
}
