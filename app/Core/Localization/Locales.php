<?php

namespace App\Core\Localization;

final class Locales
{
    /**
     * @return array<string, string> code => native name
     */
    public static function supported(): array
    {
        return config('app.supported_locales');
    }

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && array_key_exists($locale, self::supported());
    }

    /**
     * First supported locale among the candidates, else the app default.
     */
    public static function resolve(?string ...$candidates): string
    {
        foreach ($candidates as $candidate) {
            if (self::isSupported($candidate)) {
                return $candidate;
            }
        }

        return config('app.locale');
    }
}
