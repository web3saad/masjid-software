<?php

namespace App\Core\Localization;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Header / login-page language switcher. Saves the choice and returns to the same page.
 */
class LocaleController
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(Locales::supported()))],
        ]);

        $request->session()->put('locale', $validated['locale']);

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $validated['locale']])->saveQuietly();
        }

        return redirect()->back(fallback: route('home'));
    }
}
