<?php

namespace App\Models;

use App\Core\Audit\Auditable;
use App\Core\Auth\LoginHistory;
use App\Core\Auth\Notifications\ResetPasswordNotification;
use App\Core\Auth\Role;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'password', 'locale', 'is_active', 'must_change_password', 'password_changed_at'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, BelongsToMasjid, HasFactory, HasRoles, Notifiable;

    /** Defaults matching the columns, so a freshly created user has them loaded. */
    protected $attributes = [
        'is_platform_admin' => false,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_platform_admin' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected function auditExcluded(): array
    {
        return ['last_login_at', 'last_login_ip', 'remember_token'];
    }

    /** Password reset e-mail, in the user's own language. Deactivated accounts get nothing. */
    public function sendPasswordResetNotification($token): void
    {
        if (! $this->is_active || ! $this->email) {
            return;
        }

        $this->notify((new ResetPasswordNotification($token))->locale($this->locale));
    }

    // ----------------------------------------------------------------- Mutators

    protected function username(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : Str::lower(trim($value)));
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => blank($value) ? null : Str::lower(trim($value)));
    }

    // ------------------------------------------------------------ Relationships

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function loginHistory(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    // ------------------------------------------------------------------ Scopes

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    // ----------------------------------------------------------------- Helpers

    public function primaryRole(): ?Role
    {
        $name = $this->getRoleNames()->first();

        return $name ? Role::tryFrom($name) : null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::JamaatAdmin->value);
    }

    /** Runs the SaaS itself (all masjids, plans, payments); belongs to no masjid. */
    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin && $this->masjid_id === null;
    }

    public function isTeacher(): bool
    {
        return $this->hasRole(Role::Teacher->value);
    }

    /**
     * Route name of the dashboard this user lands on after login.
     */
    public function homeRouteName(): ?string
    {
        if ($this->isPlatformAdmin()) {
            return 'platform.dashboard';
        }

        return match ($this->primaryRole()) {
            Role::JamaatAdmin => 'jamaat.dashboard',
            Role::Teacher => 'madrasa.my.dashboard',
            default => null,
        };
    }

    public function initials(): string
    {
        return Str::of($this->name)->explode(' ')->filter()->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    }
}
