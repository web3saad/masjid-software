<?php

namespace App\Core\Auth\Responses;

use Illuminate\Contracts\Support\Responsable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * The same answer whether or not the address belongs to an account (or was throttled),
 * so the page cannot be used to find out who has an account.
 */
class NeutralResetLinkResponse implements FailedPasswordResetLinkRequestResponse, Responsable, SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(string $status = '') {}

    public function toResponse($request)
    {
        return back()->with('status', __('auth.forgot.sent'));
    }
}
