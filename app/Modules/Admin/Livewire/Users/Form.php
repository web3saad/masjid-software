<?php

namespace App\Modules\Admin\Livewire\Users;

use App\Core\Auth\PermissionAssignmentService;
use App\Core\Auth\Role;
use App\Core\Auth\UserAccountService;
use App\Core\Livewire\Concerns\ConfirmsPasswords;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Localization\Locales;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Create a user (Jamaat Admin or Teacher) or edit an existing one.
 * New accounts get a one-time temporary password that must be changed at first login.
 */
class Form extends Component
{
    use ConfirmsPasswords, HasToasts;

    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $locale = 'en';

    public string $role = 'teacher';

    /** Shown once after creation, never stored in plain text. */
    #[Locked]
    public ?string $temporaryPassword = null;

    #[Locked]
    public ?int $createdUserId = null;

    public function mount(?User $user = null): void
    {
        Gate::authorize('users.manage');

        $this->locale = config('app.locale');

        if ($user?->exists) {
            $this->userId = $user->id;
            $this->name = $user->name;
            $this->username = $user->username;
            $this->email = (string) $user->email;
            $this->locale = $user->locale;
            $this->role = $user->primaryRole()?->value ?? Role::Teacher->value;
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($this->userId)],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($this->userId)],
            'locale' => ['required', Rule::in(array_keys(Locales::supported()))],
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    public function updatedUsername(): void
    {
        $this->username = mb_strtolower(trim($this->username));
    }

    public function save(UserAccountService $accounts, PermissionAssignmentService $permissions)
    {
        Gate::authorize('users.manage');

        $this->username = mb_strtolower(trim($this->username));
        $data = $this->validate();
        $role = Role::from($data['role']);

        if ($this->userId === null) {
            [$user, $temporary] = $accounts->create($data, $role);
            $this->temporaryPassword = $temporary;
            $this->createdUserId = $user->id;
            $this->toast(__('users.messages.created', ['name' => $user->name]));

            return;
        }

        $user = User::findOrFail($this->userId);
        $roleChanges = $user->primaryRole() !== $role;

        // Changing someone's role is sensitive: require a recent password confirmation.
        if ($roleChanges && ! $this->ensurePasswordConfirmed()) {
            return;
        }

        try {
            DB::transaction(function () use ($accounts, $permissions, $user, $data, $role, $roleChanges): void {
                $accounts->update($user, $data);

                if ($roleChanges) {
                    $permissions->changeRole($user, $role, auth()->user());
                }
            });
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');

            return;
        }

        $this->flashToast(__('users.messages.updated', ['name' => $user->name]));

        return $this->redirectRoute('admin.users.show', $user, navigate: true);
    }

    public function render()
    {
        $title = $this->userId ? __('users.edit_title') : __('users.create_title');

        return view('admin.users.form', ['title' => $title])->title($title);
    }
}
