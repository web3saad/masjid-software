<?php

namespace App\Core\Livewire\Concerns;

/**
 * Sensitive Livewire actions require the password to have been re-entered recently
 * (docs/architecture/03 §4, layer 6). If not, the user is sent to the Fortify
 * confirm-password screen and returned to this page afterwards.
 */
trait ConfirmsPasswords
{
    protected function passwordRecentlyConfirmed(): bool
    {
        $confirmedAt = (int) session('auth.password_confirmed_at', 0);

        return (time() - $confirmedAt) < (int) config('auth.password_timeout', 900);
    }

    /**
     * @return bool true when the action may continue
     */
    protected function ensurePasswordConfirmed(): bool
    {
        if ($this->passwordRecentlyConfirmed()) {
            return true;
        }

        session()->put('url.intended', request()->header('Referer') ?: url()->previous());
        $this->redirectRoute('password.confirm');

        return false;
    }
}
