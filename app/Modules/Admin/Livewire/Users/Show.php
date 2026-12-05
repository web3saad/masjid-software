<?php

namespace App\Modules\Admin\Livewire\Users;

use App\Core\Auth\LoginHistory;
use App\Core\Auth\PermissionAssignmentService;
use App\Core\Auth\PermissionCatalogue;
use App\Core\Auth\Role;
use App\Core\Auth\UserAccountService;
use App\Core\Livewire\Concerns\ConfirmsPasswords;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Core\Support\UserAgent;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Account detail: role and extra permissions, password reset, (de)activation,
 * active sessions and login history.
 */
class Show extends Component
{
    use ConfirmsPasswords, HasToasts;

    #[Locked]
    public int $userId;

    /** @var list<string> */
    public array $extraPermissions = [];

    #[Locked]
    public ?string $temporaryPassword = null;

    public function mount(User $user): void
    {
        Gate::authorize('users.manage');

        $this->userId = $user->id;
        $this->extraPermissions = $user->getDirectPermissions()->pluck('name')->values()->all();
    }

    #[Computed]
    public function user(): User
    {
        return User::with(['roles', 'permissions', 'deactivatedBy:id,name'])->findOrFail($this->userId);
    }

    /** @return Collection<int, LoginHistory> */
    #[Computed]
    public function loginHistory(): Collection
    {
        return LoginHistory::query()->where('user_id', $this->userId)->latest('id')->limit(15)->get();
    }

    #[Computed]
    public function sessions(): array
    {
        return DB::table(config('session.table'))
            ->where('user_id', $this->userId)
            ->orderByDesc('last_activity')
            ->get(['ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($row) => [
                'agent' => UserAgent::describe($row->user_agent),
                'ip' => $row->ip_address,
                'last_active' => Carbon::createFromTimestamp($row->last_activity)->timezone(config('app.timezone')),
            ])->all();
    }

    /** Permissions an admin may grant to this user on top of the role. */
    #[Computed]
    public function grantablePermissions(): array
    {
        return $this->user->primaryRole() === Role::Teacher ? PermissionCatalogue::TEACHER_GRANTABLE : [];
    }

    /** Permissions the role already gives (read-only list). */
    #[Computed]
    public function rolePermissions(): array
    {
        return $this->user->getPermissionsViaRoles()->pluck('name')->sort()->values()->all();
    }

    public function savePermissions(PermissionAssignmentService $permissions): void
    {
        Gate::authorize('users.manage');

        if (! $this->ensurePasswordConfirmed()) {
            return;
        }

        try {
            $permissions->syncExtraPermissions($this->user, $this->extraPermissions, auth()->user());
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return;
        }

        unset($this->user, $this->rolePermissions);
        $this->toast(__('users.messages.permissions_saved'));
    }

    public function resetPassword(UserAccountService $accounts): void
    {
        Gate::authorize('users.manage');

        if (! $this->ensurePasswordConfirmed()) {
            return;
        }

        if ($this->user->is(auth()->user())) {
            $this->toast(__('users.errors.reset_own_password'), 'danger');

            return;
        }

        $this->temporaryPassword = $accounts->resetPassword($this->user, auth()->user());
        unset($this->sessions);
        $this->toast(__('users.messages.password_reset'));
    }

    public function deactivate(UserAccountService $accounts): void
    {
        Gate::authorize('users.manage');

        try {
            $accounts->deactivate($this->user, auth()->user());
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return;
        }

        unset($this->user, $this->sessions);
        $this->toast(__('users.messages.deactivated'));
    }

    public function activate(UserAccountService $accounts): void
    {
        Gate::authorize('users.manage');

        $accounts->activate($this->user);
        unset($this->user);
        $this->toast(__('users.messages.activated'));
    }

    public function endSessions(UserAccountService $accounts): void
    {
        Gate::authorize('users.manage');

        if ($this->user->is(auth()->user())) {
            $this->toast(__('users.errors.end_own_sessions'), 'danger');

            return;
        }

        $count = $accounts->endSessions($this->user);
        unset($this->sessions);
        $this->toast(trans_choice('profile.messages.sessions_ended', $count, ['count' => $count]));
    }

    public function render()
    {
        return view('admin.users.show')->title($this->user->name);
    }
}
