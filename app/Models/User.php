<?php

namespace App\Models;

use App\Core\Audit\Auditable;
use App\Core\Auth\LoginHistory;
use App\Core\Auth\Role;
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
    use Auditable, HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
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

    public function isTeacher(): bool
    {
        return $this->hasRole(Role::Teacher->value);
    }

    /**
     * Route name of the dashboard this user lands on after login.
     */
    public function homeRouteName(): ?string
    {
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
