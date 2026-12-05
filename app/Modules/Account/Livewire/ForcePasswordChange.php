<?php

namespace App\Modules\Account\Livewire;

use App\Core\Auth\PasswordRules;
use App\Core\Auth\UserAccountService;
use App\Core\Livewire\Concerns\HasToasts;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/**
 * First login (or after an admin reset): the temporary password must be replaced
 * before anything else in the system is reachable.
 */
class ForcePasswordChange extends Component
{
    use HasToasts;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount()
    {
        if (! auth()->user()->must_change_password) {
            return $this->redirectRoute('home');
        }
    }

    public function save(UserAccountService $accounts)
    {
        $user = auth()->user();

        $this->validate(['password' => PasswordRules::rules($user->username)]);

        if (Hash::check($this->password, $user->password)) {
            $this->addError('password', __('validation.custom.password.same_as_current'));

            return;
        }

        $accounts->changeOwnPassword($user, $this->password, session()->getId());
        $this->reset('password', 'password_confirmation');

        $this->flashToast(__('auth.password_change.success'));

        return $this->redirectRoute('home');
    }

    public function render()
    {
        return view('account.force-password-change')
            ->layout('components.layouts.guest')
            ->title(__('auth.password_change.title'));
    }
}
