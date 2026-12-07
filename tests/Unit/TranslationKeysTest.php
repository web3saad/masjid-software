<?php

use Illuminate\Support\Facades\Lang;
use Symfony\Component\Finder\Finder;

/**
 * Every literal translation key used in code or views must exist in English
 * (the lang:check test then makes sure kn and ml have it too).
 */
it('defines every literal translation key used in app and views', function () {
    $groups = collect(glob(lang_path('en/*.php')))->map(fn ($f) => basename($f, '.php'))->all();
    $pattern = '/(?:__|trans|trans_choice|@lang)\(\s*[\'"]([a-z_]+(?:\.[a-z0-9_]+)+)[\'"]\s*[,)]/';

    $missing = [];

    foreach ((new Finder)->files()->in([app_path(), resource_path('views')])->name(['*.php']) as $file) {
        preg_match_all($pattern, $file->getContents(), $matches);

        foreach ($matches[1] as $key) {
            if (in_array(strtok($key, '.'), $groups, true) && ! Lang::has($key, 'en', false)) {
                $missing[] = $key.'  ('.$file->getRelativePathname().')';
            }
        }
    }

    expect(array_unique($missing))->toBe([]);
});
