<?php

namespace App\Modules\Account\Livewire;

use App\Core\Auth\PasswordRules;
use App\Core\Auth\UserAccountService;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Localization\Locales;
use App\Core\Support\UserAgent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Profile extends Component
{
    use HasToasts;

    public string $name = '';

    public string $email = '';

    public string $locale = 'en';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $sessions_password = '';

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->email = (string) $user->email;
        $this->locale = $user->locale;
    }

    public function saveProfile(UserAccountService $accounts)
    {
        $user = auth()->user();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'locale' => ['required', Rule::in(array_keys(Locales::supported()))],
        ]);

        $localeChanged = $data['locale'] !== $user->locale;

        $accounts->update($user, $data + ['username' => $user->username]);
        session()->put('locale', $data['locale']);

        if ($localeChanged) {
            // Reload so the whole interface switches language.
            app()->setLocale($data['locale']);
            $this->flashToast(__('profile.messages.saved'));

            return $this->redirectRoute('profile');
        }

        $this->toast(__('profile.messages.saved'));
    }

    public function changePassword(UserAccountService $accounts): void
    {
        $user = auth()->user();

        $this->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => PasswordRules::rules($user->username),
        ]);

        $accounts->changeOwnPassword($user, $this->password, session()->getId());
        $this->reset('current_password', 'password', 'password_confirmation');
        unset($this->sessions);

        $this->toast(__('profile.messages.password_changed'));
    }

    public function logoutOtherSessions(UserAccountService $accounts): void
    {
        $this->validate(['sessions_password' => ['required', 'current_password:web']]);

        $ended = $accounts->endSessions(auth()->user(), session()->getId());
        $this->reset('sessions_password');
        unset($this->sessions);

        $this->toast(trans_choice('profile.messages.sessions_ended', $ended, ['count' => $ended]));
    }

    /**
     * @return list<array{agent: string, ip: ?string, last_active: Carbon, current: bool}>
     */
    #[Computed]
    public function sessions(): array
    {
        return DB::table(config('session.table'))
            ->where('user_id', auth()->id())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($row) => [
                'agent' => UserAgent::describe($row->user_agent),
                'ip' => $row->ip_address,
                'last_active' => Carbon::createFromTimestamp($row->last_activity)->timezone(config('app.timezone')),
                'current' => $row->id === session()->getId(),
            ])
            ->all();
    }

    public function render()
    {
        return view('account.profile')->title(__('profile.title'));
    }
}
