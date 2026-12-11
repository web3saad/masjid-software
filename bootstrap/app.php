<?php

use App\Core\Auth\Middleware\EnsurePasswordChanged;
use App\Core\Auth\Middleware\EnsureUserIsActive;
use App\Core\Http\Middleware\SecurityHeaders;
use App\Core\Http\Middleware\ThrottlePasswordReset;
use App\Core\Localization\DocumentLocale;
use App\Core\Localization\SetLocale;
use App\Core\Tenancy\IdentifyMasjid;
use App\Modules\Platform\Http\EnsurePlatformAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            IdentifyMasjid::class,
            SetLocale::class,
            SecurityHeaders::class,
            ThrottlePasswordReset::class,
            ThrottleRequests::using('signed-in'),
        ]);

        // The current masjid must be known before route-model binding, so a URL can
        // never load another masjid's record.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: IdentifyMasjid::class,
        );

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'password.changed' => EnsurePasswordChanged::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'doc.locale' => DocumentLocale::class,
            'platform' => EnsurePlatformAdmin::class,
        ]);

        // Check the role BEFORE route-model binding, so a teacher gets 403 on every Jamaat URL
        // and cannot probe which record ids exist (a missing id would otherwise answer 404).
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: RoleMiddleware::class,
        );

        $middleware->preventRequestForgery(except: ['razorpay/webhook']);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
