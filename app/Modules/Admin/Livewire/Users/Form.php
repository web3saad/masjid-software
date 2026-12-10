<?php

namespace App\Modules\Admin\Livewire\Users;

use App\Core\Auth\PasswordRules;
use App\Core\Auth\PermissionAssignmentService;
use App\Core\Auth\Role;
use App\Core\Auth\UserAccountService;
use App\Core\Livewire\Concerns\ConfirmsPasswords;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Localization\Locales;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Community\Enums\Gender;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Create a user (Jamaat Admin or Teacher) or edit an existing one.
 * The admin sets the password and shares it; the user signs in with it directly.
 * A new teacher also gets a teacher record and the classes chosen here.
 */
class Form extends Component
{
    use ConfirmsPasswords, HasToasts;

    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $locale = 'en';

    public string $role = 'teacher';

    /** New teachers only: needed to add them to the person register. */
    public string $gender = 'male';

    /** New teachers only: current-year divisions to assign. @var list<int|string> */
    public array $divisionIds = [];

    public function mount(?User $user = null): void
    {
        Gate::authorize('users.manage');

        $this->locale = config('app.locale');

        if ($user?->exists) {
            $this->userId = $user->id;
            $this->name = $user->name;
            $this->username = $user->username;
            $this->locale = $user->locale;
            $this->role = $user->primaryRole()?->value ?? Role::Teacher->value;
        }
    }

    /** Divisions of the current academic year, e.g. "Class 1 – A". */
    #[Computed]
    public function divisions(): array
    {
        $year = AcademicYear::current();

        if (! $year) {
            return [];
        }

        return Division::query()->with('madrasaClass')->where('academic_year_id', $year->id)->get()
            ->sortBy(fn (Division $d) => [$d->madrasaClass?->level, $d->name])
            ->mapWithKeys(fn (Division $d) => [$d->id => $d->label()])
            ->all();
    }

    private function creatingTeacher(): bool
    {
        return $this->userId === null && $this->role === Role::Teacher->value;
    }

    protected function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($this->userId)],
            'locale' => ['required', Rule::in(array_keys(Locales::supported()))],
            'role' => ['required', Rule::enum(Role::class)],
        ];

        if ($this->userId === null) {
            $rules['password'] = PasswordRules::rules($this->username);
        }

        if ($this->creatingTeacher()) {
            $rules['gender'] = ['required', Rule::enum(Gender::class)];
            $rules['divisionIds'] = ['array'];
            $rules['divisionIds.*'] = ['integer', Rule::in(array_keys($this->divisions))];
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        return [
            'password' => __('users.fields.password'),
            'divisionIds' => __('users.fields.classes'),
        ];
    }

    public function updatedUsername(): void
    {
        $this->username = mb_strtolower(trim($this->username));
    }

    public function save(UserAccountService $accounts, PermissionAssignmentService $permissions, TeacherService $teachers)
    {
        Gate::authorize('users.manage');

        $this->username = mb_strtolower(trim($this->username));
        $data = $this->validate();
        $role = Role::from($data['role']);

        if ($this->userId === null) {
            try {
                $user = DB::transaction(function () use ($accounts, $teachers, $data, $role): User {
                    [$user] = $accounts->create($data, $role);

                    if ($role === Role::Teacher) {
                        $teachers->createForUser($user, $data['gender'], array_map('intval', $data['divisionIds'] ?? []));
                    }

                    return $user;
                });
            } catch (BusinessRuleException $e) {
                $this->toast($e->getMessage(), 'danger');

                return null;
            }

            $this->flashToast(__('users.messages.created', ['name' => $user->name]));

            return $this->redirectRoute('admin.users.show', $user, navigate: true);
        }

        $user = User::findOrFail($this->userId);
        $roleChanges = $user->primaryRole() !== $role;

        // Changing someone's role is sensitive: require a recent password confirmation.
        if ($roleChanges && ! $this->ensurePasswordConfirmed()) {
            return null;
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

            return null;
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
