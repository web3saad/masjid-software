<?php

namespace App\Core\Settings;

use Illuminate\Support\Facades\Cache;

/**
 * Application settings stored in application_settings and cached until changed.
 */
class Settings
{
    private const CACHE_KEY = 'app.settings';

    /** Settings already read in this request or job, per masjid. The cache is a database table, so each read is a query. */
    private array $loaded = [];

    /** Defaults used when a key has never been saved. */
    public const DEFAULTS = [
        'org.jamaat_name' => ['en' => 'Jamaat', 'kn' => 'ಜಮಾಅತ್', 'ml' => 'ജമാഅത്ത്'],
        'org.madrasa_name' => ['en' => 'Madrasa', 'kn' => 'ಮದ್ರಸ', 'ml' => 'മദ്റസ'],
        'org.address' => null,
        'org.phone' => null,
        'accounts.fy_start_month' => 4,
        'accounts.allow_self_approval' => false,
        'madrasa.attendance_edit_days' => 0,
        'madrasa.sessions_per_day' => 1,
        'madrasa.low_attendance_threshold' => 75,
        'security.require_admin_2fa' => false,
    ];

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all)) {
            return $all[$key];
        }

        return $default ?? (self::DEFAULTS[$key] ?? null);
    }

    /**
     * A translatable setting ({"en":…, "kn":…, "ml":…}) in the current locale, falling back to English.
     */
    public function localized(string $key, ?string $locale = null): ?string
    {
        $value = $this->get($key);

        if (! is_array($value)) {
            return $value;
        }

        $locale ??= app()->getLocale();

        return $value[$locale] ?? $value[config('app.fallback_locale')] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget($this->cacheKey());
        unset($this->loaded[$this->cacheKey()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->loaded[$this->cacheKey()] ??= Cache::rememberForever($this->cacheKey(), fn () => Setting::query()->pluck('value', 'key')->all());
    }

    /** Each masjid has its own settings, cached separately. */
    private function cacheKey(): string
    {
        return self::CACHE_KEY.'.'.(tenant_id() ?? 0);
    }
}
