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

        return redirect()->to($this->sameSiteUrl($request->headers->get('referer')) ?? route('home'));
    }

    /** The page the user came from, but only if it is on this site (never an open redirect). */
    private function sameSiteUrl(?string $referer): ?string
    {
        if ($referer === null || $referer === '') {
            return null;
        }

        $parts = parse_url($referer);

        if ($parts === false || (isset($parts['host']) && $parts['host'] !== request()->getHost())) {
            return null;
        }

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
