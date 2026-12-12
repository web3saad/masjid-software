<?php

namespace App\Core;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Listeners\RecordAuthenticationEvent;
use App\Core\Auth\Middleware\EnsurePasswordChanged;
use App\Core\Auth\Middleware\EnsureUserIsActive;
use App\Core\Navigation\NavigationRegistry;
use App\Core\Settings\Settings;
use App\Core\Support\MorphMap;
use App\Core\Tenancy\Tenancy;
use App\Core\Tenancy\TenantPresenceVerifier;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Tenancy::class);
        // Scoped: reset for every request and queue job, so a long-running worker never keeps stale settings.
        $this->app->scoped(Settings::class);

        // exists/unique validation rules only see the current masjid's rows.
        $this->app->extend('validation.presence', fn ($verifier, $app) => new TenantPresenceVerifier($app['db']));
        $this->app->singleton(AuditLogger::class);
        $this->app->singleton(NavigationRegistry::class, fn () => NavigationRegistry::defaults());
    }

    public function boot(): void
    {
        // Catch N+1 queries, silently discarded attributes and typos outside production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Store short names ("household") in polymorphic *_type columns, never class names.
        Relation::enforceMorphMap(MorphMap::MAP);

        Event::listen(Login::class, [RecordAuthenticationEvent::class, 'handleLogin']);
        Event::listen(Failed::class, [RecordAuthenticationEvent::class, 'handleFailed']);
        Event::listen(Lockout::class, [RecordAuthenticationEvent::class, 'handleLockout']);
        Event::listen(Logout::class, [RecordAuthenticationEvent::class, 'handleLogout']);

        // Re-apply these on every Livewire update request, not only on the first page load,
        // so a deactivated user or a missing role/permission blocks Livewire actions too.
        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
            EnsurePasswordChanged::class,
            RoleMiddleware::class,
            PermissionMiddleware::class,
        ]);
    }
}
