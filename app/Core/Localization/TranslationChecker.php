<?php

namespace App\Core\Localization;

use Illuminate\Support\Arr;

/**
 * Compares translation keys across languages (docs/architecture/06 §6).
 * validation.php is checked only for its app-specific "custom" and "attributes"
 * sections; other framework validation rules fall back to English by design.
 */
class TranslationChecker
{
    private const PARTIAL_FILES = ['validation' => ['custom', 'attributes']];

    /** Used only by the people who run the service; not translated. */
    private const ENGLISH_ONLY = ['console'];

    /**
     * @return array<string, list<string>> locale => missing keys
     */
    public function missing(): array
    {
        $result = [];
        $source = lang_path('en');

        foreach (array_keys(Locales::supported()) as $locale) {
            if ($locale === 'en') {
                continue;
            }

            foreach (glob($source.'/*.php') as $file) {
                $group = basename($file, '.php');

                if (in_array($group, self::ENGLISH_ONLY, true)) {
                    continue;
                }
                $english = Arr::dot(require $file);
                $targetFile = lang_path("{$locale}/{$group}.php");
                $target = is_file($targetFile) ? Arr::dot(require $targetFile) : [];

                foreach (array_keys($english) as $key) {
                    if (isset(self::PARTIAL_FILES[$group]) && ! in_array(explode('.', $key)[0], self::PARTIAL_FILES[$group], true)) {
                        continue;
                    }

                    if (! array_key_exists($key, $target)) {
                        $result[$locale][] = "{$group}.{$key}";
                    }
                }
            }
        }

        return $result;
    }
}
